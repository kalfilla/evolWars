import { delta } from '../../shared/data/delta';
import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule, NgForm } from '@angular/forms';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatRadioModule } from '@angular/material/radio';
import { MatTooltipModule } from '@angular/material/tooltip';
import { finalize, forkJoin } from 'rxjs';
import { Api, Id, Session, apiError } from '../../core/api';
import { CatalogEntry } from '../masters/catalog';
import { localInstant, parseInstant, utcInstant } from '../../shared/date-time/date-utils';
import { ActionButton } from '../../shared/action-button/action-button';
import { Dialog } from '../../shared/dialog/dialog';
import { Encounter, eventPath, mayUseSquad, scopeLabel, weekdays } from './event';
import { entityUrl } from '../../shared/routing/deep-link';
import { GroupOption, GroupSelector } from '../../shared/group-selector/group-selector';
import { Icon } from '../../shared/icon/icon';

/** Team and Squad choices used to validate an event's scheduling scope. */
interface TeamChoice { id: Id; name: string; standalone: boolean; gameIds: number[]; serverIds: number[] }
interface SquadChoice { id: Id; name: string; teamId: Id; serverIds: number[] }
interface ScopeChoice {
  key: string;
  id: Id;
  field: 'squadId' | 'teamId';
  label: string;
  parentValue?: string;
  gameIds: number[];
  serverIds: number[];
}

@Component({
  imports: [FormsModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatDialogModule, MatRadioModule,
    MatCheckboxModule, MatTooltipModule, ActionButton, Dialog, GroupSelector, Icon],
  templateUrl: './event-editor.html',
  styleUrl: './event-editor.css',
})
/** Edits an event while keeping team, squad, recurrence, and match data consistent. */
export class EventEditor {
  private readonly data = inject<{ event?: Encounter; clone?: boolean }>(MAT_DIALOG_DATA);
  private readonly api = inject(Api);
  private readonly ref = inject(MatDialogRef<EventEditor>);
  private readonly session = inject(Session);
  private readonly source = this.data.event;
  readonly event = this.data.clone ? undefined : this.source;
  readonly shareUrl = this.source && !this.data.clone ? entityUrl('events', this.source.id, this.source.title, 'edit') : null;
  readonly busy = signal(true);
  readonly error = signal('');
  protected readonly catalog = signal<CatalogEntry[]>([]);
  protected readonly scopes = signal<ScopeChoice[]>([]);
  protected readonly scopeOptions = computed<GroupOption[]>(() => this.scopes().map(scope => ({
    value: scope.key,
    label: scope.label,
    kind: scope.field === 'teamId' ? 'team' : 'squad',
    ...(scope.parentValue ? { parentValue: scope.parentValue } : {}),
  })));
  protected readonly weekdays = weekdays;
  protected readonly currentScope = this.source ? scopeLabel(this.source) : '';
  protected scopeKey = this.source ? (this.source.squadId == null ? 'teamId:' + this.source.teamId : 'squadId:' + this.source.squadId) : '';
  protected startingSide = this.source?.startingSide ?? null;
  protected matchMode = this.source?.matchMode ?? null;
  protected gameId = this.source?.gameId ?? null;
  protected eventTypeId = this.source?.eventTypeId ?? null;
  protected mapId = this.source?.mapId ?? null;
  protected serverId = this.source?.serverId ?? null;
  protected difficultyId = this.source?.difficultyId ?? null;
  protected title = this.source?.title ?? '';
  protected notes = [this.source?.description, this.source?.comments].filter(Boolean).join('\n\n');
  protected opponent = this.source?.opponent ?? '';
  protected durationMinutes = this.source ? Math.max(30, Math.round((+parseInstant(this.source.endsAt) - +parseInstant(this.source.startsAt)) / 60000 / 30) * 30) : 90;
  protected startDate = this.data.clone ? new Date(Date.now() + 3600000) : this.source ? parseInstant(this.source.startsAt) : new Date(Date.now() + 3600000);
  protected endDate = this.data.clone ? new Date(+this.startDate + this.durationMinutes * 60000) : this.source
    ? (+parseInstant(this.source.endsAt) > +this.startDate
      ? parseInstant(this.source.endsAt)
      : new Date(+this.startDate + this.durationMinutes * 60000))
    : new Date(+this.startDate + 90 * 60000);
  protected repeat = false;
  protected frequency: 'weekly' | 'monthly' | 'yearly' = 'weekly';
  protected interval = 1;
  protected days = new Set<number>([this.startDate.getDay() || 7]);
  protected monthlyPattern: 'date' | 'weekday' = 'date';
  protected monthPosition = Math.floor((this.startDate.getDate() - 1) / 7) + 1;
  protected patternWeekday = this.startDate.getDay() || 7;
  protected hasUntil = false;
  protected until: Date | null = null;

  private readonly originalSchedule = { start: +this.startDate, end: +this.endDate };
  private readonly originalNotes = this.notes;
  protected get isCounterStrike() {
    return ['CS2', 'CS:GO', 'CS:Source'].includes(this.catalog().find(item => item.id === this.gameId)?.code ?? '');
  }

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
              label: squad.name,
              parentValue: 'teamId:' + squad.teamId,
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
  protected get startValue() { return this.toLocalInput(this.startDate); }
  protected get untilValue() { return this.until ? this.toLocalInput(this.until) : ''; }
  protected get games() { return this.catalog().filter(item => item.kind === 'game' && this.scope?.gameIds.includes(item.id)); }
  protected get eventTypes() {
    const parentId = this.catalog().find(item => item.id === this.gameId)?.parentId;
    return this.catalog().filter(item => item.kind === 'event-type' && item.parentId === parentId);
  }
  protected get maps() { return this.catalog().filter(item => item.kind === 'map' && item.parentId === this.gameId); }
  protected get servers() { return this.catalog().filter(item => item.kind === 'server' && this.scope?.serverIds.includes(item.id)); }
  protected get difficulties() { return this.catalog().filter(item => item.kind === 'difficulty'); }

  protected chooseScope(key: string) {
    this.scopeKey = key;
    this.chooseGame(null);
    this.serverId = null;
  }

  protected updateStart(value: string) {
    const parsed = new Date(value);
    if (!Number.isNaN(+parsed)) {
      this.startDate = parsed;
      this.updateEndDate();
    }
  }

  protected updateUntil(value: string) {
    const parsed = value ? new Date(value) : null;
    this.until = parsed && !Number.isNaN(+parsed) ? parsed : null;
  }

  protected openDatePicker(input: HTMLInputElement): void {
    if (typeof input.showPicker === 'function') input.showPicker();
    else input.focus();
  }

  private toLocalInput(date: Date) {
    const pad = (part: number) => String(part).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
  }

  protected chooseGame(id: number | null) {
    this.gameId = id;
    this.eventTypeId = this.mapId = this.startingSide = this.matchMode = null;
  }

  protected setDay(day: number, checked: boolean) {
    if (checked) this.days.add(day);
    else this.days.delete(day);
  }

  protected updateEndDate() {
    this.endDate = new Date(+this.startDate + this.durationMinutes * 60000);
  }

  protected requestClose(form: NgForm) {
    if (form.dirty && !window.confirm('Hay cambios sin guardar. ¿Quieres descartarlos?')) return;
    this.ref.close(false);
  }

  protected save(form: NgForm) {
    if (form.invalid) return;
    const eventType = this.eventTypes.find(type => type.id === this.eventTypeId);
    if (eventType?.code === 'war' && !this.opponent.trim()) { this.error.set('Indica el rival para un evento oficial.'); return; }
    this.error.set('');
    if (!this.startDate || !this.endDate || +this.endDate <= +this.startDate) {
      this.error.set('El fin debe ser posterior al inicio.');
      return;
    }
    const until = this.hasUntil && this.until ? new Date(this.until) : null;
    until?.setHours(23, 59, 59);
    if (this.repeat && until && +until < +this.startDate) {
      this.error.set('La fecha final de la serie debe ser posterior al inicio.');
      return;
    }
    const scope = this.scope;
    if (!this.event && (!scope || !this.gameId || !this.eventTypeId)) return;
    const recurrence = this.repeat ? {
      frequency: this.frequency, interval: this.interval,
      weekdays: this.frequency === 'weekly' ? [...this.days].sort()
        : this.monthlyPattern === 'weekday' ? [this.patternWeekday] : [],
      timeZone: Intl.DateTimeFormat().resolvedOptions().timeZone,
      ...(this.hasUntil && until ? { until: utcInstant(until) } : {}),
      ...(this.frequency === 'monthly' && this.monthlyPattern === 'date' ? { monthDays: [this.startDate.getDate()] } : {}),
      ...((this.frequency === 'monthly' || this.frequency === 'yearly') && this.monthlyPattern === 'weekday'
        ? { weekdays: [this.patternWeekday], monthPosition: this.monthPosition } : {}),
    } : undefined;
    const catalogChanged = !this.event || this.event.gameId !== this.gameId || this.event.eventTypeId !== this.eventTypeId
      || (this.event.mapId ?? null) !== this.mapId || (this.event.serverId ?? null) !== this.serverId
      || (this.event.difficultyId ?? null) !== this.difficultyId;
    const values = {
      title: this.title.trim() || eventType?.name || 'Evento', opponent: this.opponent,
      ...(this.event && this.notes === this.originalNotes ? {} : { description: this.notes, comments: '' }),
      ...(this.isCounterStrike || this.event?.startingSide || this.event?.matchMode
        ? { startingSide: this.isCounterStrike ? this.startingSide : null,
            matchMode: this.isCounterStrike && (this.matchMode === 'pcw' && eventType?.code === 'training' || this.matchMode === 'official' && eventType?.code === 'war') ? this.matchMode : null }
        : {}),
      startsAt: this.event && +this.startDate === this.originalSchedule.start ? this.event.startsAt : localInstant(this.startDate, this.startDate.getHours(), this.startDate.getMinutes()),
      endsAt: this.event && +this.endDate === this.originalSchedule.end ? this.event.endsAt : localInstant(this.endDate, this.endDate.getHours(), this.endDate.getMinutes()),
      ...(!this.event && scope ? { [scope.field]: scope.id } : {}),
      ...(catalogChanged && this.gameId != null ? { gameId: this.gameId, eventTypeId: this.eventTypeId, mapId: this.mapId, serverId: this.serverId, difficultyId: this.difficultyId } : {}),
      ...(recurrence ? { recurrence } : {}),
    };
    const payload = this.event ? delta({
      title: this.event.title, startsAt: this.event.startsAt, endsAt: this.event.endsAt,
      opponent: this.event.opponent ?? '', description: this.event.description ?? '', comments: this.event.comments ?? '', gameId: this.event.gameId ?? undefined,
      eventTypeId: this.event.eventTypeId ?? null, mapId: this.event.mapId ?? null, serverId: this.event.serverId ?? null,
      difficultyId: this.event.difficultyId ?? null, startingSide: this.event.startingSide ?? null, matchMode: this.event.matchMode ?? null,
    }, values) : values;
    if (!Object.keys(payload).length) { this.ref.close(false); return; }
    this.busy.set(true);
    this.api.send(this.event ? 'PATCH' : 'POST', this.event ? eventPath(this.event) : 'events', payload)
      .pipe(finalize(() => this.busy.set(false))).subscribe({
        next: () => this.ref.close(true),
        error: error => this.error.set(apiError(error)),
      });
  }
}
