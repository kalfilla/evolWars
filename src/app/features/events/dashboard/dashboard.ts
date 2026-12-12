import { MatchResult, MatchResultData } from '../../wars/match-result';
import { forkJoin, of } from 'rxjs';
import { Feedback } from '../../../shared/feedback/feedback';
import { PageHeading } from '../../../shared/page-heading/page-heading';
import { Icon, iconGlyphs } from '../../../shared/icon/icon';
import { Component, DestroyRef, computed, effect, inject, signal, viewChild } from '@angular/core';
import { NgTemplateOutlet } from '@angular/common';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatSelectModule } from '@angular/material/select';
import { FullCalendarComponent, FullCalendarModule, CalendarOptions, EventInput, EventSourceFuncInfo } from '@fullcalendar/angular';
import dayGrid from 'fullcalendar/daygrid';
import list from 'fullcalendar/list';
import classic from 'fullcalendar/themes/classic';
import es from 'fullcalendar/locales/es';
import { firstValueFrom } from 'rxjs';
import { Api, Page, Session, apiError } from '../../../core/api';
import { parseInstant, utcInstant } from '../../../shared/date-time/date-utils';
import { Encounter, eventKey, eventPath, externalLinks } from '../event';
import { CalendarSubscription } from '../calendar-subscription';
import { EventDetail } from '../event-detail';
import { EventEditor } from '../event-editor';
import { EventTable } from './event-table/event-table';
import { downloadIcs } from '../download-ics';
import { Notices } from '../../announcements/notices';
import { Announcement } from '../../announcements/notices';
import { RecordDetail } from '../../administration/record-detail';
import { RecordItem } from '../../administration/managed-record';
import { Invitations } from '../../invitations/invitations';
import { SectionHeading } from '../../../shared/section-heading/section-heading';
import { entityQuery, entityUrl } from '../../../shared/routing/deep-link';
import { combineLatest } from 'rxjs';

@Component({
  imports: [Feedback, PageHeading, Icon, SectionHeading, MatTooltipModule, MatButtonModule, MatFormFieldModule, MatSelectModule, RouterLink, FullCalendarModule, EventTable, Notices, Invitations, NgTemplateOutlet],
  templateUrl: './dashboard.html',
  styleUrl: './dashboard.css',
})
/** Event list and calendar page; a selected event is represented by query parameters. */
export class Dashboard {
  private readonly api = inject(Api);
  private readonly dialog = inject(MatDialog);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);
  private readonly destroy = inject(DestroyRef);
  private readonly calendar = viewChild(FullCalendarComponent);
  private readonly notices = viewChild(Notices);
  private linkedDialog?: MatDialogRef<EventDetail> | MatDialogRef<EventEditor> | MatDialogRef<RecordDetail>;
  private linkedKey = '';
  readonly session = inject(Session);
  readonly home = inject(ActivatedRoute).snapshot.data['home'] === true;
  readonly view = signal<'list' | 'calendar'>(this.session.user()?.settings?.eventsView ?? 'list');
  readonly upcoming = signal<Page<Encounter> | null>(null);
  readonly history = signal<Page<Encounter> | null>(null);
  readonly upcomingLoading = signal(false);
  readonly historyLoading = signal(false);
  readonly noticesExpanded = signal(true);
  readonly upcomingExpanded = signal(true);
  readonly historyExpanded = signal(false);
  readonly groupBy = signal<('day' | 'game' | 'team' | 'squad')[]>([]);
  readonly error = signal('');
  readonly historyError = signal('');
  readonly calendarError = signal('');
  readonly page = signal(1);
  readonly pastPage = signal(1);
  readonly limit = signal(10);
  readonly previous = (page: number) => page - 1;
  readonly next = (page: number) => page + 1;
  readonly selected = signal<Encounter | null>(null);
  readonly selectedLinks = computed(() => {
    const event = this.selected();
    return event ? externalLinks(event) : null;
  });
  readonly options: CalendarOptions = {
    plugins: [dayGrid, list, classic],
    locale: es,
    firstDay: 1,
    eventInteractive: true,
    eventDidMount: ({ el, event }) => {
      // The month cell can truncate visually. Its accessible name and details retain the full title.
      el.classList.add('ew-calendar-event');
      el.setAttribute('aria-label', event.title);
      el.title = event.title;
    },
    initialView: 'dayGridMonth',
    headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth' },
    buttons: {
      prev: { iconClass: 'bi bi-' + iconGlyphs.left },
      next: { iconClass: 'bi bi-' + iconGlyphs.right },
    },
    toolbarClass: 'calendar-toolbar',
    toolbarTitleClass: 'calendar-title',
    height: 'auto',
    events: async (range: EventSourceFuncInfo): Promise<EventInput[]> => {
      this.calendarError.set('');
      try {
        const events = await firstValueFrom(this.api.all<Encounter>('events', {
          start: utcInstant(range.start), end: utcInstant(range.end),
        }).pipe(takeUntilDestroyed(this.destroy)));
        return events.filter(event => event.status !== 'cancelled' && Number.isFinite(+parseInstant(event.startsAt)) &&
          Number.isFinite(+parseInstant(event.endsAt))).map(event => ({
            id: eventKey(event), title: event.title, start: event.startsAt, end: event.endsAt,
            color: ({ war: '#a31616', training: '#35691b', other: '#edab00' })[event.type],
            textColor: event.type === 'other' ? '#111' : '#fff', extendedProps: { encounter: event },
          }));
      } catch {
        if (!this.destroy.destroyed) this.calendarError.set('No se han podido cargar los eventos del calendario.');
        return [];
      }
    },
    eventClick: info => this.detail(info.event.extendedProps['encounter']),
  };

  constructor() {
    combineLatest([this.route.paramMap, this.route.queryParamMap]).subscribe(([path, query]) => {
      const pathId = path.get('id');
      const id = query.get('registro') ?? pathId;
      if (!id) {
        this.linkedKey = '';
        this.linkedDialog?.close('url-change');
        return;
      }
      const mode = query.get('modo') ?? path.get('mode') ?? 'view';
      const resource = query.get('recurso') ?? 'events';
      if (pathId && !query.has('registro')) {
        void this.router.navigateByUrl(entityUrl('events', id, path.get('slug') ?? 'detalle', mode === 'edit' ? 'edit' : 'view'), { replaceUrl: true });
        return;
      }
      const key = `${resource}:${id}:${mode}`;
      if (this.linkedKey === key && this.linkedDialog) return;
      if (this.linkedDialog && this.linkedKey !== key) {
        this.linkedDialog.close('url-change');
      }
      this.linkedKey = key;
      if (resource === 'announcements') {
        this.api.get<RecordItem>('announcements/' + encodeURIComponent(id)).subscribe({
          next: item => this.openLinkedNotice(item, mode === 'edit'),
          error: error => this.calendarError.set(apiError(error)),
        });
        return;
      }
      this.api.get<Encounter>('events/' + encodeURIComponent(id)).subscribe({
        next: event => { if (this.linkedKey === key) this.openLinkedEvent(event, mode === 'edit' && event.canEdit === true); },
        error: error => this.calendarError.set(apiError(error)),
      });
    });
    effect(onCleanup => {
      if (this.view() !== 'list') return;
      const page = this.page();
      this.reloadList();
      this.error.set('');
      this.upcomingLoading.set(true);
      const request = this.api.list<Encounter>('events', {
        start: utcInstant(new Date()), sort: 'startsAt', page, limit: this.limit(),
      }).subscribe({
        next: data => { this.upcoming.set({ ...data, items: data.items.filter(event => event.status !== 'cancelled') }); this.upcomingLoading.set(false); },
        error: error => { this.error.set(apiError(error)); this.upcomingLoading.set(false); },
      });
      onCleanup(() => request.unsubscribe());
    });
    effect(onCleanup => {
      if (!this.historyExpanded() || this.view() !== 'list') return;
      const page = this.pastPage();
      this.reloadList();
      this.historyError.set('');
      this.historyLoading.set(true);
      const request = this.api.list<Encounter>('events', {
        end: utcInstant(new Date()), sort: 'startsAt', order: 'desc', page, limit: this.limit(),
      }).subscribe({
        next: data => { this.history.set(data); this.historyLoading.set(false); },
        error: error => { this.historyError.set(apiError(error)); this.historyLoading.set(false); },
      });
      onCleanup(() => request.unsubscribe());
    });
  }

  private readonly reloadList = signal(0);

  changeView(view: 'list' | 'calendar') {
    if (this.view() === view) return;
    this.view.set(view);
    const user = this.session.user();
    if (!user) return;
    this.api.send('PATCH', 'users/' + encodeURIComponent(user.id), { settings: { eventsView: view } }).subscribe({
      next: () => this.session.user.update(current => current ? { ...current, settings: { ...current.settings, eventsView: view } } : current),
      error: error => this.calendarError.set(apiError(error)),
    });
  }

  setUpcomingPage(page: number) { this.page.set(page); }
  setHistoryPage(page: number) { this.pastPage.set(page); }
  setLimit(limit: number) { this.limit.set(limit); this.page.set(1); this.pastPage.set(1); }

  detail(event: Encounter) {
    void this.router.navigateByUrl(entityUrl('events', event.id, event.title));
  }

  editEvent(event: Encounter) {
    void this.router.navigateByUrl(entityUrl('events', event.id, event.title, 'edit'));
  }

  recordResult(event: Encounter) {
    if (!event.canRecordResult) return;
    const path = eventPath(event);
    forkJoin({
      details: this.api.get<Encounter>(path),
      result: event.roundsWon == null ? of(null) : this.api.get<MatchResultData>(path + '/result'),
    }).pipe(takeUntilDestroyed(this.destroy)).subscribe({
      next: ({ details, result }) => {
        if (!details.canRecordResult) return;
        this.dialog.open(MatchResult, {
          width: 'var(--dialog-dense-width)', disableClose: true,
          data: { eventId: details.id, title: details.title, editable: true, result, lineup: details.lineup, scopes: details.scopes, fieldSchema: details.fieldSchema },
        }).afterClosed().subscribe(saved => { if (saved) this.reload(); });
      },
      error: error => this.historyError.set(apiError(error)),
    });
  }

  openNotice(notice: Announcement) {
    void this.router.navigate([], {
      relativeTo: this.route,
      queryParams: { ...entityQuery(notice.id, notice.title, 'view'), recurso: 'announcements' },
      queryParamsHandling: 'merge',
    });
  }

  private openLinkedNotice(item: RecordItem, edit: boolean) {
    const ref = this.dialog.open(RecordDetail, {
      data: { resource: 'announcements', item, readOnly: !edit },
      width: 'var(--dialog-form-width)',
      disableClose: true,
    });
    this.linkedDialog = ref;
    ref.afterClosed().subscribe(changed => {
      if (this.linkedDialog === ref) this.linkedDialog = undefined;
      if (changed === 'url-change' || changed === 'edit') return;
      if (changed) this.notices()?.load();
      this.clearLinkedUrl();
    });
  }

  private openLinkedEvent(event: Encounter, edit: boolean) {
    if (edit) {
      const ref = this.dialog.open(EventEditor, { data: { event }, width: 'var(--dialog-form-width)', disableClose: true });
      this.linkedDialog = ref;
      ref.afterClosed().subscribe(changed => {
        if (this.linkedDialog === ref) this.linkedDialog = undefined;
        if (changed === 'url-change') return;
        if (changed) this.reload();
        this.clearLinkedUrl();
      });
      return;
    }
    this.selected.set(event);
    const ref = this.dialog.open(EventDetail, { data: { event, deepLinked: true }, width: 'var(--dialog-form-width)', disableClose: true });
    this.linkedDialog = ref;
    ref.afterClosed().subscribe(changed => {
        if (this.linkedDialog === ref) this.linkedDialog = undefined;
        if (changed === 'url-change') return;
        if (changed === 'edit') return;
        if (changed) this.reload();
        if (this.route.snapshot.queryParamMap.has('registro')) this.clearLinkedUrl();
      });
  }

  private clearLinkedUrl() {
    if (!this.route.snapshot.queryParamMap.has('registro')) return;
    void this.router.navigate([], {
      relativeTo: this.route,
      queryParams: { registro: null, slug: null, modo: null, recurso: null },
      queryParamsHandling: 'merge',
      replaceUrl: true,
    });
  }

  create() {
    this.dialog.open(EventEditor, { data: {}, width: 'var(--dialog-form-width)', disableClose: true })
      .afterClosed().subscribe(changed => { if (changed) this.reload(); });
  }

  subscribe() { this.dialog.open(CalendarSubscription, { width: 'var(--dialog-form-width)' }); }

  downloadSelected() {
    const event = this.selected();
    if (event) downloadIcs(this.api, event).subscribe({ error: error => this.calendarError.set(apiError(error)) });
  }

  reload() {
    this.selected.set(null);
    this.reloadList.update(value => value + 1);
    this.calendar()?.getApi().refetchEvents();
  }
}
