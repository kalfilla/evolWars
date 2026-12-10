import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActionButton } from '../../shared/action-button/action-button';
import { Dialog } from '../../shared/dialog/dialog';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatDialog, MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { Observable, finalize, forkJoin, of, switchMap } from 'rxjs';
import { Api, Id, Session, apiError } from '../../core/api';
import { DateLabel, parseInstant } from '../../shared/date-time/date-utils';
import { Attendance, Encounter, attendanceLabels, eventLabels, eventPath, externalLinks, scopeLabel } from './event';
import { EventEditor } from './event-editor';
import { CalendarSubscription } from './calendar-subscription';
import { MatchResult, MatchResultData } from '../wars/match-result';
import { downloadIcs } from './download-ics';

@Component({
  imports: [ActionButton, Dialog, MatTooltipModule, FormsModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatButtonModule, MatDialogModule, DateLabel, MatCheckboxModule],
  templateUrl: './event-detail.html',
  styleUrl: './event-detail.css',
})
export class EventDetail {
  private readonly ref = inject(MatDialogRef<EventDetail>);
  private readonly api = inject(Api);
  private readonly dialog = inject(MatDialog);
  private readonly session = inject(Session);
  readonly event = signal(inject<Encounter>(MAT_DIALOG_DATA));
  readonly past = computed(() => +parseInstant(this.event().endsAt) < Date.now());
  readonly organizer = computed(() => this.session.canOrganize(this.event().squadId, this.event().teamId));
  readonly editable = computed(() => this.session.canManageGlobal() || this.session.ownsScope(this.event().squadId, this.event().teamId) || (!this.past() && this.organizer()));
  readonly links = computed(() => externalLinks(this.event()));
  readonly statuses = attendanceLabels;
  readonly labels = eventLabels;
  readonly scopeLabel = scopeLabel;
  readonly busy = signal(false);
  readonly error = signal('');
  readonly management = signal<'delete' | null>(null);
  scope: 'series' | 'occurrence' = 'occurrence';
  readonly responses = signal<{ userId: Id; displayName: string; status: Attendance | null; selected: boolean }[]>([]);
  readonly result = signal<MatchResultData | null>(null);
  readonly canRespond = computed(() => this.event().status === 'published' && +parseInstant(this.event().startsAt) > Date.now());
  readonly canResult = computed(() => (this.event().type === 'war' || this.event().matchMode === 'pcw')
    && this.event().status === 'published' && +parseInstant(this.event().endsAt) <= Date.now());
  readonly lineup = signal<ReadonlySet<Id>>(new Set());
  readonly closedLineup = computed(() => this.responses().filter(row => row.selected));
  private changed = false;

  constructor() {
    this.refresh();
  }

  private refresh() {
    const path = eventPath(this.event());
    this.run(this.api.get<Encounter>(path).pipe(switchMap(event => forkJoin({
      event: of(event),
      responses: this.session.canOrganize(event.squadId, event.teamId)
        ? this.api.all<{ userId: Id; displayName: string; status: Attendance | null; selected: boolean }>(path + '/attendance') : of([]),
      result: event.roundsWon != null ? this.api.get<MatchResultData>(path + '/result') : of(null),
    }))), ({ event, responses, result }) => {
      this.event.set(event);
      this.responses.set(responses);
      this.result.set(result);
      this.lineup.set(new Set(responses.filter(row => row.selected).map(row => row.userId)));
    });
  }

  selectPlayer(id: Id, checked: boolean) {
    this.lineup.update(current => checked ? new Set([...current, id]) : new Set([...current].filter(item => item !== id)));
  }

  respond(status: Attendance) {
    this.change('attendance', 'PUT', { status });
  }

  publish(close = false) {
    this.change('publish', 'POST', { series: this.scope === 'series', ...(close ? { lineup: [...this.lineup()] } : {}) });
  }

  openResult(editable: boolean) {
    this.dialog.open(MatchResult, { width: '960px', disableClose: true, data: {
      eventId: this.event().id, title: this.event().title, editable, result: this.result(),
      lineup: this.closedLineup(),
    } }).afterClosed().subscribe(saved => {
      if (saved) { this.changed = true; this.refresh(); }
    });
  }

  private change(action: string, method: 'PUT' | 'POST', payload?: unknown) {
    const event = this.event();
    this.run(this.api.send(method, eventPath(event) + '/' + action, payload), () => {
      this.changed = true;
      this.management.set(null);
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
