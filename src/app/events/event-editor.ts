import { Component, inject, signal } from '@angular/core';
import { FormsModule, NgForm } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatTooltipModule } from '@angular/material/tooltip';
import { OwlDateTimeModule } from '@danielmoncada/angular-datetime-picker';
import { finalize, forkJoin } from 'rxjs';
import { Api, Id, Session, apiError } from '../api';
import { CatalogEntry } from '../catalog';
import { localInstant, parseInstant, utcInstant } from '../dates';
import { Icon } from '../icon';
import { Encounter, eventPath, mayUseSquad, scopeLabel, weekdays } from './event';

interface TeamChoice { id: Id; name: string; standalone: boolean; gameIds: number[]; serverIds: number[] }
interface SquadChoice { id: Id; name: string; teamId: Id; serverIds: number[] }
interface ScopeChoice {
  key: string;
  id: Id;
  field: 'squadId' | 'teamId';
  label: string;
  gameIds: number[];
  serverIds: number[];
}

@Component({
  imports: [FormsModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatButtonModule, MatDialogModule,
    MatCheckboxModule, MatTooltipModule, OwlDateTimeModule, Icon],
  templateUrl: './event-editor.html',
})
export class EventEditor {
  private readonly data = inject<{ event?: Encounter }>(MAT_DIALOG_DATA);
  private readonly api = inject(Api);
  private readonly ref = inject(MatDialogRef<EventEditor>);
  private readonly session = inject(Session);
  readonly event = this.data.event;
  readonly busy = signal(true);
  readonly error = signal('');
  protected readonly catalog = signal<CatalogEntry[]>([]);
  protected readonly scopes = signal<ScopeChoice[]>([]);
  protected readonly weekdays = weekdays;
  protected readonly currentScope = this.event ? scopeLabel(this.event) : '';
  protected scopeKey = this.event ? (this.event.squadId == null ? 'teamId:' + this.event.teamId : 'squadId:' + this.event.squadId) : '';
  protected gameId = this.event?.gameId ?? null;
  protected eventTypeId = this.event?.eventTypeId ?? null;
  protected mapId = this.event?.mapId ?? null;
  protected serverId = this.event?.serverId ?? null;
  protected title = this.event?.title ?? '';
  protected opponent = this.event?.opponent ?? '';
  protected description = this.event?.description ?? '';
  protected comments = this.event?.comments ?? '';
  protected startDate = this.event ? parseInstant(this.event.startsAt) : new Date(Date.now() + 3600000);
  protected endDate = this.event ? parseInstant(this.event.endsAt) : new Date(+this.startDate + 90 * 60000);
  protected repeat = false;
  protected frequency: 'weekly' | 'monthly' = 'weekly';
  protected interval = 1;
  protected days = new Set<number>();
  protected until: Date | null = null;

  constructor() {
    forkJoin({ squads: this.api.all<SquadChoice>('squads'), teams: this.api.all<TeamChoice>('teams'),
      catalog: this.api.get<CatalogEntry[]>('catalog') }).subscribe({
      next: ({ squads, teams, catalog }) => {
        const memberships = this.session.user()?.memberships ?? [];
        const byId = new Map(teams.map(team => [String(team.id), team]));
        const teamScopes = teams.filter(team => team.standalone && this.session.canOrganize(null, team.id))
          .map(team => ({ key: 'teamId:' + team.id, id: team.id, field: 'teamId' as const, label: team.name,
            gameIds: team.gameIds, serverIds: team.serverIds }));
        const squadScopes = squads.filter(squad => this.session.canManageGlobal() || mayUseSquad(memberships, squad))
          .map(squad => {
            const team = byId.get(String(squad.teamId));
            return { key: 'squadId:' + squad.id, id: squad.id, field: 'squadId' as const,
              label: [team?.name, squad.name].filter(Boolean).join(' / '),
              gameIds: team?.gameIds ?? [], serverIds: [...(team?.serverIds ?? []), ...squad.serverIds] };
          });
        this.catalog.set(catalog);
        this.scopes.set([...teamScopes, ...squadScopes]);
        this.busy.set(false);
      },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }

  protected get scope() { return this.scopes().find(option => option.key === this.scopeKey); }
  protected get games() { return this.catalog().filter(item => item.kind === 'game' && this.scope?.gameIds.includes(item.id)); }
  protected get eventTypes() {
    const parentId = this.catalog().find(item => item.id === this.gameId)?.parentId;
    return this.catalog().filter(item => item.kind === 'event-type' && item.parentId === parentId);
  }
  protected get maps() { return this.catalog().filter(item => item.kind === 'map' && item.parentId === this.gameId); }
  protected get servers() { return this.catalog().filter(item => item.kind === 'server' && this.scope?.serverIds.includes(item.id)); }

  protected chooseScope(key: string) {
    this.scopeKey = key;
    this.chooseGame(null);
    this.serverId = null;
  }

  protected chooseGame(id: number | null) {
    this.gameId = id;
    this.eventTypeId = this.mapId = null;
  }

  protected setDay(day: number, checked: boolean) {
    if (checked) this.days.add(day);
    else this.days.delete(day);
  }

  protected save(form: NgForm) {
    if (form.invalid || !this.title.trim()) return;
    this.error.set('');
    if (!this.startDate || !this.endDate || +this.endDate <= +this.startDate) {
      this.error.set('El fin debe ser posterior al inicio.');
      return;
    }
    const until = this.until ? new Date(this.until) : null;
    until?.setHours(23, 59, 59);
    if (this.repeat && until && +until < +this.startDate) {
      this.error.set('La fecha final de la serie debe ser posterior al inicio.');
      return;
    }
    const scope = this.scope;
    if (!this.event && (!scope || !this.gameId || !this.eventTypeId)) return;
    const recurrence = this.repeat ? {
      frequency: this.frequency, interval: this.interval, weekdays: [...this.days].sort(),
      timeZone: Intl.DateTimeFormat().resolvedOptions().timeZone,
      ...(until ? { until: utcInstant(until) } : {}),
    } : undefined;
    const catalogChanged = !this.event || this.event.gameId !== this.gameId || this.event.eventTypeId !== this.eventTypeId
      || (this.event.mapId ?? null) !== this.mapId || (this.event.serverId ?? null) !== this.serverId;
    const payload = {
      title: this.title.trim(), opponent: this.opponent, description: this.description, comments: this.comments,
      startsAt: localInstant(this.startDate, this.startDate.getHours(), this.startDate.getMinutes()), endsAt: utcInstant(this.endDate),
      ...(!this.event && scope ? { [scope.field]: scope.id } : {}),
      ...(catalogChanged && this.gameId != null ? { gameId: this.gameId, eventTypeId: this.eventTypeId, mapId: this.mapId, serverId: this.serverId } : {}),
      ...(recurrence ? { recurrence } : {}),
    };
    this.busy.set(true);
    this.api.send(this.event ? 'PATCH' : 'POST', this.event ? eventPath(this.event) : 'events', payload)
      .pipe(finalize(() => this.busy.set(false))).subscribe({
        next: () => this.ref.close(true),
        error: error => this.error.set(apiError(error)),
      });
  }
}
