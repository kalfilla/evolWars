import { Component, DestroyRef, computed, effect, inject, signal, viewChild } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { ActionButton } from '../../shared/action-button/action-button';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatSelectModule } from '@angular/material/select';
import { FullCalendarComponent, FullCalendarModule, CalendarOptions, EventInput, EventSourceFuncInfo } from '@fullcalendar/angular';
import dayGrid from 'fullcalendar/daygrid';
import list from 'fullcalendar/list';
import classic from 'fullcalendar/themes/classic';
import es from 'fullcalendar/locales/es';
import { firstValueFrom } from 'rxjs';
import { Api, Page, Session, apiError } from '../../core/api';
import { parseInstant, utcInstant } from '../../shared/date-time/date-utils';
import { Encounter, eventKey, externalLinks } from './event';
import { CalendarSubscription } from './calendar-subscription';
import { EventDetail } from './event-detail';
import { EventEditor } from './event-editor';
import { EventTable } from './event-table';
import { downloadIcs } from './download-ics';
import { Notices } from '../announcements/notices';
import { Invitations } from '../invitations/invitations';

@Component({
  imports: [ActionButton, MatTooltipModule, MatButtonModule, MatFormFieldModule, MatSelectModule, RouterLink, FullCalendarModule, EventTable, Notices, Invitations],
  templateUrl: './dashboard.html',
  styleUrl: './dashboard.css',
})
export class Dashboard {
  private readonly api = inject(Api);
  private readonly dialog = inject(MatDialog);
  private readonly destroy = inject(DestroyRef);
  private readonly calendar = viewChild(FullCalendarComponent);
  readonly session = inject(Session);
  readonly home = inject(ActivatedRoute).snapshot.data['home'] === true;
  readonly view = signal<'list' | 'calendar'>(this.session.user()?.settings?.eventsView ?? 'list');
  readonly upcoming = signal<Page<Encounter> | null>(null);
  readonly history = signal<Page<Encounter> | null>(null);
  readonly historyOpen = signal(false);
  readonly noticesExpanded = signal(true);
  readonly groupBy = signal<('day' | 'game' | 'team' | 'squad')[]>([]);
  readonly error = signal('');
  readonly historyError = signal('');
  readonly calendarError = signal('');
  readonly page = signal(1);
  readonly pastPage = signal(1);
  readonly limit = 20;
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
    initialView: 'dayGridMonth',
    headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth' },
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
    effect(onCleanup => {
      if (this.view() !== 'list') return;
      const page = this.page();
      this.reloadList();
      this.error.set('');
      this.upcoming.set(null);
      const request = this.api.list<Encounter>('events', {
        start: utcInstant(new Date()), sort: 'startsAt', page, limit: this.limit,
      }).subscribe({ next: data => this.upcoming.set({ ...data, items: data.items.filter(event => event.status !== 'cancelled') }), error: error => this.error.set(apiError(error)) });
      onCleanup(() => request.unsubscribe());
    });
    effect(onCleanup => {
      if (!this.historyOpen() || this.view() !== 'list') return;
      const page = this.pastPage();
      this.reloadList();
      this.historyError.set('');
      this.history.set(null);
      const request = this.api.list<Encounter>('events', {
        end: utcInstant(new Date()), sort: 'startsAt', order: 'desc', page, limit: this.limit,
      }).subscribe({ next: data => this.history.set(data), error: error => this.historyError.set(apiError(error)) });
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

  toggleHistory(event: Event) { this.historyOpen.set((event.target as HTMLDetailsElement).open); }

  detail(event: Encounter) {
    this.selected.set(event);
    this.dialog.open(EventDetail, { data: event, width: '760px', disableClose: true })
      .afterClosed().subscribe(changed => { if (changed) this.reload(); });
  }

  create() {
    this.dialog.open(EventEditor, { data: {}, width: '800px' })
      .afterClosed().subscribe(changed => { if (changed) this.reload(); });
  }

  subscribe() { this.dialog.open(CalendarSubscription, { width: '580px' }); }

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
