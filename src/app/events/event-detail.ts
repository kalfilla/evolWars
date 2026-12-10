import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule, NgForm } from '@angular/forms';
import { ActionButton } from '../shared/action-button/action-button';
import { Dialog } from '../shared/dialog/dialog';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatDialog, MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { Observable, finalize, forkJoin, of, switchMap } from 'rxjs';
import { Api, Id, Session, apiError } from '../api';
import { DateLabel, parseInstant } from '../dates';
import { Attendance, Encounter, attendanceLabels, eventLabels, eventPath, externalLinks, scopeLabel } from './event';
import { EventEditor } from './event-editor';
import { CalendarSubscription } from './calendar-subscription';
import { downloadIcs } from './download-ics';

@Component({
  imports: [ActionButton, Dialog, MatTooltipModule, FormsModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatButtonModule, MatDialogModule, DateLabel, MatCheckboxModule],
  templateUrl: './event-detail.html',
})
export class EventDetail {
  private readonly ref = inject(MatDialogRef<EventDetail>);
  private readonly api = inject(Api);
  private readonly dialog = inject(MatDialog);
  private readonly session = inject(Session);
  readonly event = signal(inject<Encounter>(MAT_DIALOG_DATA));
  readonly past = computed(() => +parseInstant(this.event().endsAt) < Date.now());
  readonly organizer = computed(() => this.session.canOrganize(this.event().squadId, this.event().teamId));
  readonly editable = computed(() => this.session.canManageGlobal() || (!this.past() && this.organizer()));
  readonly links = computed(() => externalLinks(this.event()));
  readonly statuses = attendanceLabels;
  readonly labels = eventLabels;
  readonly scopeLabel = scopeLabel;
  readonly busy = signal(false);
  readonly error = signal('');
  readonly management = signal<'result' | 'delete' | null>(null);
  readonly resultDirty = signal(false);
  scope: 'series' | 'occurrence' = 'occurrence';
  home = this.event().roundsWon ?? 0;
  away = this.event().roundsLost ?? 0;
  readonly responses = signal<{ userId: Id; status: Attendance; selected: boolean }[]>([]);
  readonly players = signal<{ userId: Id; frags: number; deaths: number }[]>([]);
  readonly canRespond = computed(() => this.event().status === 'published' && +parseInstant(this.event().startsAt) > Date.now());
  readonly canResult = computed(() => this.event().type === 'war' && this.event().status === 'published' && +parseInstant(this.event().endsAt) <= Date.now());
  readonly lineup = signal<ReadonlySet<Id>>(new Set());
  private changed = false;

  constructor() {
    this.refresh();
  }

  private refresh() {
    const path = eventPath(this.event());
    this.run(this.api.get<Encounter>(path).pipe(switchMap(event => forkJoin({
      event: of(event),
      responses: this.session.canOrganize(event.squadId, event.teamId)
        ? this.api.all<{ userId: Id; status: Attendance; selected: boolean }>(path + '/attendance') : of([]),
      result: event.roundsWon != null ? this.api.get<{ players: { userId: Id; frags: number; deaths: number }[] }>(path + '/result') : of(null),
    }))), ({ event, responses, result }) => {
      this.event.set(event);
      this.home = event.roundsWon ?? 0;
      this.away = event.roundsLost ?? 0;
      this.responses.set(responses);
      this.players.set(result?.players.map(({ userId, frags, deaths, ...halves }) =>
        ({ userId, frags, deaths, ...Object.fromEntries(Object.entries(halves).filter(([key, value]) =>
          ['firstFrags', 'secondFrags', 'firstDeaths', 'secondDeaths'].includes(key) && value != null)) })) ?? []);
      this.lineup.set(new Set(responses.filter(row => row.selected).map(row => row.userId)));
    });
  }

  selectPlayer(id: Id, checked: boolean) {
    this.lineup.update(current => checked ? new Set([...current, id]) : new Set([...current].filter(item => item !== id)));
  }

  addPlayer(id: Id) {
    if (this.players().some(player => player.userId === id)) return;
    this.players.update(players => [...players, { userId: id, frags: 0, deaths: 0 }]);
  }

  removePlayer(id: Id) { this.players.update(players => players.filter(player => player.userId !== id)); }

  respond(status: Attendance) {
    this.change('attendance', 'PUT', { status });
  }

  publish(close = false) {
    this.change('publish', 'POST', { series: this.scope === 'series', ...(close ? { lineup: [...this.lineup()] } : {}) });
  }

  saveResult(form: NgForm) {
    if (form.invalid) return;
    this.change('result', 'PUT', { roundsWon: this.home, roundsLost: this.away, players: this.players() });
  }

  private change(action: string, method: 'PUT' | 'POST', payload?: unknown) {
    const event = this.event();
    this.run(this.api.send(method, eventPath(event) + '/' + action, payload), () => {
      this.changed = true;
      this.management.set(null);
      this.resultDirty.set(false);
      this.refresh();
    });
  }

  edit() {
    this.dialog.open(EventEditor, {
      data: { event: this.event() }, width: '800px',
    }).afterClosed().subscribe(saved => { if (saved) this.ref.close(true); });
  }

  clone() {
    this.dialog.open(EventEditor, { data: { event: this.event(), clone: true }, width: '800px' })
      .afterClosed().subscribe(saved => { if (saved) this.ref.close(true); });
  }

  remove() {
    this.run(this.api.send('DELETE', eventPath(this.event())), () => this.ref.close(true));
  }

  download() {
    this.run(downloadIcs(this.api, this.event()), () => {});
  }

  subscribe() { this.dialog.open(CalendarSubscription, { width: "580px" }); }

  dismiss() {
    if (this.resultDirty() && !window.confirm('Hay cambios sin guardar. ¿Quieres descartarlos?')) return;
    this.ref.close(this.changed);
  }

  private run<T>(request: Observable<T>, next: (value: T) => void) {
    this.error.set('');
    this.busy.set(true);
    request.pipe(finalize(() => this.busy.set(false))).subscribe({
      next: value => { this.busy.set(false); next(value); },
      error: error => this.error.set(apiError(error)),
    });
  }
}
