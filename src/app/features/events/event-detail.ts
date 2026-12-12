import type { GameFieldValues } from './game-fields/game-fields';
import { Feedback } from '../../shared/feedback/feedback';
import { Confirmation } from '../../shared/dialog/confirmation/confirmation';
import { Icon } from '../../shared/icon/icon';
import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Dialog } from '../../shared/dialog/dialog';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatDialog, MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { Observable, finalize, forkJoin, of, switchMap } from 'rxjs';
import { Api, Id, apiError } from '../../core/api';
import { DateLabel, parseInstant } from '../../shared/date-time/date-utils';
import { Attendance, Encounter, attendanceLabels, eventLabels, eventPath, externalLinks, scopeLabel } from './event';
import { EventEditor } from './event-editor';
import { CalendarSubscription } from './calendar-subscription';
import { MatchResult, MatchResultData } from '../wars/match-result';
import { downloadIcs } from './download-ics';
import { Router } from '@angular/router';
import { entityUrl } from '../../shared/routing/deep-link';

@Component({
  imports: [Feedback, Icon, Dialog, MatTooltipModule, FormsModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatButtonModule, MatDialogModule, DateLabel, MatCheckboxModule],
  templateUrl: './event-detail.html',
  styleUrl: './event-detail.css',
})
/** Presents an event and coordinates its attendance, result, edit, and export actions. */
export class EventDetail {
  private readonly ref = inject(MatDialogRef<EventDetail>);
  private readonly api = inject(Api);
  private readonly dialog = inject(MatDialog);
  private readonly router = inject(Router);
  private readonly data = inject<{ event: Encounter; deepLinked?: boolean }>(MAT_DIALOG_DATA);
  readonly event = signal(this.data.event);
  readonly shareUrl = computed(() => entityUrl('events', this.event().id, this.event().title));
  readonly past = computed(() => +parseInstant(this.event().endsAt) < Date.now());
  readonly organizer = computed(() => this.event().canOrganize === true);
  readonly editable = computed(() => this.event().canEdit === true);
  readonly links = computed(() => externalLinks(this.event()));
  readonly statuses = attendanceLabels;
  readonly labels = eventLabels;
  readonly scopeLabel = scopeLabel;
  readonly busy = signal(false);
  readonly error = signal('');
  scope: 'series' | 'occurrence' = 'occurrence';
  readonly responses = signal<{ userId: Id; displayName: string; status: Attendance | null; selected: boolean }[]>([]);
  readonly candidates = signal<{ userId: Id; username: string; displayName: string }[]>([]);
  readonly newAttendee = signal<Id | null>(null);
  readonly result = signal<MatchResultData | null>(null);
  readonly canRespond = computed(() => this.event().status === 'published' && +parseInstant(this.event().startsAt) > Date.now());
  readonly canResult = computed(() => this.event().canRecordResult === true);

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
      responses: event.canOrganize
        ? this.api.all<{ userId: Id; displayName: string; status: Attendance | null; selected: boolean }>(path + '/attendance') : of([]),
      result: event.roundsWon != null ? this.api.get<MatchResultData>(path + '/result') : of(null),
    }))), ({ event, responses, result }) => {
      this.event.set(event);
      this.responses.set(responses);
      this.result.set(result);
      this.lineup.set(new Set(responses.filter(row => row.selected).map(row => row.userId)));
      if (event.canOrganize) this.loadCandidates(event);
    });
  }

  private loadCandidates(event: Encounter) {
    const requests = event.scopes.map(scope => this.api.all<{ userId: Id; username: string; displayName: string }>(
      (scope.kind === 'squad' ? 'squads/' : 'teams/') + scope.id + '/memberships', { state: 'active' },
    ));
    forkJoin(requests).subscribe({
      next: groups => {
        const present = new Set(this.responses().map(row => String(row.userId)));
        const eligible = new Map(groups.flat().filter(row => !present.has(String(row.userId)))
          .map(row => [String(row.userId), row]));
        this.candidates.set([...eligible.values()]);
      },
      error: error => this.error.set(apiError(error)),
    });
  }

  protected fieldValue(value: GameFieldValues[string] | undefined) {
    return value === true ? 'Sí' : value === false ? 'No' : value ?? '—';
  }

  addAttendee() {
    const id = this.newAttendee();
    if (id == null) return;
    this.run(this.api.send('PUT', eventPath(this.event()) + '/attendance/' + encodeURIComponent(id), {}), () => {
      this.changed = true;
      this.newAttendee.set(null);
      this.refresh();
    });
  }

  removeAttendee(id: Id) {
    this.run(this.api.send('DELETE', eventPath(this.event()) + '/attendance/' + encodeURIComponent(id)), () => {
      this.changed = true;
      this.refresh();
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
    this.dialog.open(MatchResult, { width: 'var(--dialog-dense-width)', disableClose: true, data: {
      eventId: this.event().id, title: this.event().title, editable, result: this.result(),
      lineup: this.closedLineup(), scopes: this.event().scopes, fieldSchema: this.event().fieldSchema,
    } }).afterClosed().subscribe(saved => {
      if (saved) { this.changed = true; this.refresh(); }
    });
  }

  private change(action: string, method: 'PUT' | 'POST', payload?: unknown) {
    const event = this.event();
    this.run(this.api.send(method, eventPath(event) + '/' + action, payload), () => {
      this.changed = true;
      this.refresh();
    });
  }

  edit() {
    this.ref.close('edit');
    void this.router.navigateByUrl(entityUrl('events', this.event().id, this.event().title, 'edit'), { replaceUrl: true });
  }

  clone() {
    this.dialog.open(EventEditor, { data: { event: this.event(), clone: true }, width: 'var(--dialog-form-width)', disableClose: true })
      .afterClosed().subscribe(saved => { if (saved) this.ref.close(true); });
  }

  async remove() {
    const target = this.event().seriesId ? 'esta ocurrencia' : 'este evento';
    if (this.busy() || !await Confirmation.ask(this.dialog, {
      title: 'Eliminar evento', message: `¿Eliminar ${target}?`, action: 'Eliminar',
    })) return;
    this.run(this.api.send('DELETE', eventPath(this.event())), () => this.ref.close(true));
  }

  download() {
    this.run(downloadIcs(this.api, this.event()), () => {});
  }

  subscribe() { this.dialog.open(CalendarSubscription, { width: 'var(--dialog-form-width)' }); }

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
