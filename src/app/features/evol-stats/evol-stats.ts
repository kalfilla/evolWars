import { Feedback } from '../../shared/feedback/feedback';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { DateField } from '../../shared/date-time/date-field/date-field';
import { PageHeading } from '../../shared/page-heading/page-heading';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { Component, DestroyRef, computed, effect, inject, signal } from '@angular/core';
import { DatePipe, DecimalPipe, NgTemplateOutlet } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { MatDialog } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { Subscription, forkJoin } from 'rxjs';
import { Api, Id, apiError } from '../../core/api';
import { CatalogEntry } from '../masters/catalog';
import { utcInstant } from '../../shared/date-time/date-utils';
import { MatchResult, MatchResultDialogData } from '../wars/match-result';
import { Icon } from '../../shared/icon/icon';
import { AllGrid } from '../../shared/all-grid/all-grid';
import { TrendChart } from '../../shared/trend-chart/trend-chart';
import { GroupSelector, GroupOption } from '../../shared/group-selector/group-selector';

/** Typed summary rows returned by the evolStats endpoints. */
interface Subject { id: Id; name?: string; displayName?: string; username?: string; teamId?: Id }
interface StatScope { key: string; id: Id; kind: 'team' | 'squad'; label: string; parentValue?: string }
interface Balance { played: number; wins: number; losses: number; draws: number; roundsWon: number; roundsLost: number; roundDifference: number; winRatio: number | null; roundWinRatio: number | null }
interface Leader { name: string; value: number | null; infinite: boolean; sample: number }
interface Group extends Balance { key: string; name: string; game?: string; king?: Leader }
interface Match { eventId: number; title: string; date: string; opponent: string; rivalKey: string; teamName: string; squadName: string | null; map: string; roundsWon: number; roundsLost: number; mvp?: string }
interface Player { userId: number; username: string; frags: number; deaths: number; difference: number; ratio: number | null; ratioInfinite: boolean; appearances: number; mvps: number; kpr: number | null; dpr: number | null }
interface Trend { date: string; ratio: number | null; ratioInfinite: boolean; frags: number; deaths: number }
interface Half extends Balance { frags: number; deaths: number; playerSamples: number; fragSamples: number; deathSamples: number }
interface Summary extends Balance {
  startingSides?: Record<string, Balance | undefined>;
  scope: Scope; confirmationRatio: number | null; participationRatio: number | null;
  frags: number; deaths: number; appearances: number; minimumMatches: number; playersWithStats: number;
  ranking: Player[]; matches: Match[]; evolution: Trend[]; comparisonEvolution: Trend[];
  teamEvolution: { date: string; winRatio: number; roundDifference: number }[];
  comparisonPlayers: { userId: Id; name: string }[];
  maps: Group[]; rivals: Group[]; synergies: (Balance & { key: string; size: number; names: string[] })[];
  awards: Record<string, Leader>; halves: Record<string, Half>; sides: Record<string, Half>;
}
type Scope = 'users' | 'squads' | 'teams' | 'overview';

@Component({
  imports: [Feedback, DateField, PageHeading, MatButtonModule, MatTooltipModule, AllGrid, GroupSelector, DatePipe, DecimalPipe, NgTemplateOutlet, FormsModule, Icon, MatFormFieldModule, MatInputModule, MatSelectModule, TrendChart],
  templateUrl: './evol-stats.html',
  styleUrl: './evol-stats.css',
})
/** Loads and presents permission-scoped evolStats summaries, rankings, and match details. */
export class Stats {
  readonly totalHeaders = ['Totales', 'Valor'];
  readonly overviewRankingHeaders = ['Pos.', 'Jugador', 'Bajas', 'Muertes', 'Diferencia', 'Ratio'];
  readonly headers = ['Jugadores con datos', 'Partidos', 'Victorias', 'Derrotas', 'Empates', 'Rondas ganadas', 'Rondas perdidas', 'Diferencia', 'Rondas ganadas (%)', 'Rondas perdidas (%)', 'Victorias (%)', 'Confirmación', 'Participación'];
  readonly rankingHeaders = ['Pos.', 'Jugador', 'Bajas', 'Muertes', 'Diferencia', 'K/D', 'KPR', 'DPR', 'Partidas', 'MVPs'];
  readonly matchHeaders = ['Fecha', 'Team / Squad', 'Rival', 'Mapa', 'Resultado', 'MVP'];
  readonly mapHeaders = ['Mapa', 'Juego', 'Partidos', 'Victorias', 'Diferencia de rondas', 'Rey del mapa'];
  readonly synergyHeaders = ['Alineación', 'Jugados', 'Ganados', 'Empatados', 'Perdidos', 'Victorias'];
  readonly awardLabels = [
    { key: 'first', name: 'FIRST', icon: 'crosshair', image: '/assets/awards/first.jpg' }, { key: 'kenny', name: 'KENNY', icon: 'close', image: '/assets/awards/kenny.png' },
    { key: 'maxKd', name: 'Mejor K/D', icon: 'stats', image: '/assets/awards/max-kd.jpg' }, { key: 'minKd', name: 'Menor K/D', icon: 'stats', image: '/assets/awards/min-kd.jpg' },
    { key: 'comeback', name: 'Mr. Remontada', icon: 'reset', image: '/assets/awards/comeback.svg' }, { key: 'survivor', name: 'El Superviviente', icon: 'teams', image: '/assets/awards/survivor.svg' },
    { key: 'loyal', name: 'El Fiel', icon: 'check', image: '/assets/awards/loyal.svg' }, { key: 'streak', name: 'Racha Imparable', icon: 'flame', image: '/assets/awards/streak.svg' },
    { key: 'rollerCoaster', name: 'La Montaña Rusa', icon: 'pulse', image: '/assets/awards/roller-coaster.svg' },
  ] as const;
  readonly halfFragMax = computed(() => Math.max(1, ...Object.values(this.result()?.halves ?? {}).map(half => half.frags)));
  readonly sideFragMax = computed(() => Math.max(1, ...Object.values(this.result()?.sides ?? {}).map(half => half.frags)));
  readonly halves = [{ key: 'first', label: '1.ª parte' }, { key: 'second', label: '2.ª parte' }];
  readonly sides = [{ key: 'CT', label: 'CT' }, { key: 'TT', label: 'Terrorista' }];
  private readonly api = inject(Api);
  private readonly destroy = inject(DestroyRef);
  private readonly dialog = inject(MatDialog);
  private request?: Subscription;
  private overviewRequest?: Subscription;
  private loadedQuery: Record<string, string> | null = null;
  readonly result = signal<Summary | null>(null);
  readonly overview = signal<Summary | null>(null);
  readonly overviewBusy = signal(false);
  readonly scopes = signal<StatScope[]>([]);
  readonly selectedScopes = signal<string[]>([]);
  readonly scopeOptions = computed<GroupOption[]>(() => this.scopes().map(scope => ({
    value: scope.key, label: scope.label, kind: scope.kind, ...(scope.parentValue ? { parentValue: scope.parentValue } : {}),
  })));
  readonly totalRows = computed(() => {
    const result = this.overview();
    if (!result) return [];
    return [
      { label: 'Jugadores', value: result.playersWithStats }, { label: 'Partidos jugados', value: result.played },
      { label: 'Partidos ganados', value: result.wins }, { label: 'Partidos empatados', value: result.draws },
      { label: 'Partidos perdidos', value: result.losses },
      { label: 'Rondas jugadas', value: result.roundsWon + result.roundsLost },
      { label: 'Rondas ganadas', value: result.roundsWon },
      { label: 'Rondas ganadas (%)', value: this.percent(result.roundWinRatio) },
      { label: 'Rondas perdidas', value: result.roundsLost },
      { label: 'Rondas perdidas (%)', value: this.percent(result.roundWinRatio == null ? null : 1 - result.roundWinRatio) },
      { label: 'Diferencia de rondas', value: result.roundDifference },
    ];
  });
  readonly selectedRival = signal<string | null>(null);
  readonly rival = computed(() => this.result()?.rivals.find(row => row.key === this.selectedRival()));
  readonly maps = computed(() => [...(this.result()?.maps ?? [])].sort((a, b) =>
    (b.winRatio ?? -1) - (a.winRatio ?? -1) || b.roundDifference - a.roundDifference || a.name.localeCompare(b.name)));
  readonly subjects = signal<Subject[]>([]);
  readonly subjectOptions = computed<GroupOption[]>(() => {
    const scope = this.scope();
    const subjects = this.subjects();
    const parents = scope === 'squads' ? new Set(subjects.map(subject => String(subject.teamId))) : new Set<string>();
    const options = this.scopes().filter(entry => entry.kind === 'team' && parents.has(String(entry.id)))
      .map<GroupOption>(entry => ({ value: entry.key, label: entry.label, kind: 'team', disabled: true }));
    return [...options, ...subjects.map<GroupOption>(subject => ({
      value: String(subject.id), label: subject.displayName || subject.name || subject.username || String(subject.id),
      kind: scope === 'teams' ? 'team' : scope === 'squads' ? 'squad' : 'other',
      ...(scope === 'squads' && subject.teamId != null ? { parentValue: `team:${subject.teamId}` } : {}),
    }))];
  });
  protected get subjectSelection() { return this.subject == null ? null : String(this.subject); }
  private pendingSubject: Id | null = null;
  private subjectsLoading = false;
  readonly games = signal<CatalogEntry[]>([]);
  readonly scope = signal<Scope>('teams');
  readonly busy = signal(false);
  readonly error = signal('');
  subject: Id | null = null;
  compare: Id | null = null;
  gameId: number | null = null;
  start = '';
  end = '';
  mode = 'official';
  minimum = 30;
  private readonly formatter = new Intl.NumberFormat('es-ES', { style: 'percent', maximumFractionDigits: 1 });

  readonly trend = computed(() => {
    const result = this.result();
    if (!result) return [];
    const points = (rows: Trend[]) => rows.map(row => ({ date: row.date, value: row.ratio, infinite: row.ratioInfinite }));
    const companion = result.comparisonPlayers.find(player => String(player.userId) === String(this.compare));
    const player = this.subjects().find(item => String(item.id) === String(this.subject));
    return [{ label: player?.displayName || player?.username || 'Jugador seleccionado', points: points(result.evolution) },
      ...(companion ? [{ label: companion.name, points: points(result.comparisonEvolution) }] : [])];
  });

  constructor() {
    this.api.get<CatalogEntry[]>('catalog').subscribe({ next: rows => this.games.set(rows.filter(row => row.kind === 'game')) });
    forkJoin({ teams: this.api.all<Subject>('teams'), squads: this.api.all<Subject>('squads') }).subscribe({
      next: ({ teams, squads }) => {
        const scopes: StatScope[] = [
          ...teams.map(team => ({ key: `team:${team.id}`, id: team.id, kind: 'team' as const, label: team.name || team.displayName || team.username || `Team ${team.id}` })),
          ...squads.map(squad => ({ key: `squad:${squad.id}`, id: squad.id, kind: 'squad' as const,
            parentValue: `team:${squad.teamId}`, label: squad.name || squad.displayName || squad.username || `Squad ${squad.id}` })),
        ];
        this.scopes.set(scopes);
        this.selectedScopes.set(scopes.map(scope => scope.key));
        this.loadOverview();
      },
      error: error => this.error.set(apiError(error)),
    });
    effect(onCleanup => {
      const scope = this.scope();
      this.request?.unsubscribe();
      this.result.set(null);
      this.subject = null;
      this.compare = null;
      this.loadedQuery = null;
      this.subjects.set([]);
      this.error.set('');
      this.busy.set(false);
      this.subjectsLoading = true;
      const request = this.api.all<Subject>(scope).subscribe({
        next: items => {
          this.subjectsLoading = false;
          this.subjects.set(items);
          const shouldLoad = this.pendingSubject != null;
          const selected = this.pendingSubject ?? (scope === 'teams' ? items[0]?.id ?? null : null);
          this.pendingSubject = null;
          this.subject = selected;
          if (shouldLoad) this.load();
        },
        error: error => { this.subjectsLoading = false; this.pendingSubject = null; this.error.set(apiError(error)); },
      });
      onCleanup(() => request.unsubscribe());
    });
  }

  selectScopes(values: string[]) {
    this.selectedScopes.set(values);
    this.loadOverview();
  }

  selectSubject(value: string | string[] | null) {
    this.subject = typeof value === 'string' ? Number(value) : null;
  }

  loadOverview() {
    const selected = this.selectedScopes();
    const query: Record<string, string> = { mode: this.mode, minimumPercent: String(this.minimum) };
    const teams = selected.filter(key => key.startsWith('team:')).map(key => key.slice(5));
    const squads = selected.filter(key => key.startsWith('squad:')).map(key => key.slice(6));
    query['teamIds'] = teams.join(',');
    query['squadIds'] = squads.join(',');
    if (this.gameId != null) query['gameId'] = String(this.gameId);
    if (this.start) query['start'] = utcInstant(new Date(this.start + 'T00:00:00'));
    if (this.end) {
      const end = new Date(this.end + 'T00:00:00'); end.setDate(end.getDate() + 1);
      query['end'] = utcInstant(end);
    }
    this.overviewBusy.set(true);
    this.overviewRequest?.unsubscribe();
    this.overviewRequest = this.api.get<Summary>('stats/overview', query).pipe(takeUntilDestroyed(this.destroy)).subscribe({
      next: result => { this.overview.set(result); this.overviewBusy.set(false); },
      error: error => { this.error.set(apiError(error)); this.overviewBusy.set(false); },
    });
  }

  openPlayer(player: Player) {
    if (this.scope() === 'users' && !this.subjectsLoading) {
      this.pendingSubject = null;
      this.subject = player.userId;
      this.load();
      return;
    }
    this.pendingSubject = player.userId;
    this.scope.set('users');
  }

  load() {
    if (this.subject == null) return;
    if (this.start && this.end && this.start > this.end) {
      this.error.set('La fecha final no puede ser anterior a la inicial.');
      return;
    }
    const query: Record<string, string> = { mode: this.mode, minimumPercent: String(this.minimum) };
    if (this.gameId != null) query['gameId'] = String(this.gameId);
    if (this.start) query['start'] = utcInstant(new Date(this.start + 'T00:00:00'));
    if (this.end) {
      const end = new Date(this.end + 'T00:00:00');
      end.setDate(end.getDate() + 1);
      query['end'] = utcInstant(end);
    }
    this.loadedQuery = query;
    this.compare = null;
    this.selectedRival.set(null);
    this.loadOverview();
    this.fetch(query);
  }

  compareWith(id: Id | null) {
    this.compare = id;
    if (this.loadedQuery) this.fetch(id == null ? this.loadedQuery : { ...this.loadedQuery, compareUserId: String(id) });
  }

  private fetch(query: Record<string, string>) {
    if (this.subject == null) return;
    this.request?.unsubscribe();
    this.busy.set(true);
    this.error.set('');
    this.request = this.api.get<Summary>('stats/' + this.scope() + '/' + encodeURIComponent(this.subject), query).subscribe({
      next: result => { this.result.set(result); this.busy.set(false); },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }

  openMatch(match: Match) {
    const data: MatchResultDialogData = { eventId: match.eventId, title: match.title, editable: false, result: null };
    this.dialog.open(MatchResult, { data, width: 'var(--dialog-dense-width)', disableClose: true });
  }

  percent(value?: number | null) { return value == null ? 'Sin datos' : this.formatter.format(value); }
  playerTrend() {
    const points = this.result()?.evolution ?? [];
    return [
      { label: 'Bajas', points: points.map(point => ({ date: point.date, value: point.frags })) },
      { label: 'Muertes', points: points.map(point => ({ date: point.date, value: point.deaths })) },
    ];
  }
  teamTrend(field: 'winRatio' | 'roundDifference') {
    return [{ label: field === 'winRatio' ? 'Victorias (%)' : 'Diferencia acumulada',
      points: (this.result()?.teamEvolution ?? []).map(point => ({ date: point.date, value: point[field] * (field === 'winRatio' ? 100 : 1) })) }];
  }
}
