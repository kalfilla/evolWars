import { Component, DestroyRef, Input, computed, effect, inject, output, signal, viewChild } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog } from '@angular/material/dialog';
import { FullCalendarComponent, FullCalendarModule, CalendarOptions, EventInput, EventSourceFuncInfo } from '@fullcalendar/angular';
import dayGrid from 'fullcalendar/daygrid';
import list from 'fullcalendar/list';
import classic from 'fullcalendar/themes/classic';
import es from 'fullcalendar/locales/es';
import { firstValueFrom } from 'rxjs';
import { Api, Page, Session, apiError } from './api';
import { DateLabel, parseInstant, utcInstant } from './dates';
import { Encounter, eventKey, eventLabels, externalLinks, scopeLabel } from './event';
import { CalendarSubscription, EventDetail, EventEditor, downloadIcs } from './event-dialogs';
import { Notices } from './notices';
import { Invitations } from './invitations';

@Component({
  selector: 'ew-event-table',
  imports: [DateLabel, MatButtonModule],
  template: `
    <div class="table-scroll event-table" tabindex="0" role="region" [attr.aria-label]="upcoming ? 'Próximos encuentros' : 'Partidos jugados'">
      <table [class.upcoming]="upcoming">
        <thead><tr>
          <th>Tipo</th><th>Categoría</th><th>Fecha</th><th>Rival / descripción</th><th>Servidor</th>
          <th>Mapa</th><th>Equipo / escuadra</th><th>{{upcoming ? 'Comentarios' : 'Resultado'}}</th><th>Acciones</th>
        </tr></thead>
        <tbody>
          @for (event of items; track key(event)) {
            <tr>
              <td>{{labels[event.type]}}</td><td>{{event.difficulty || '—'}}</td><td>{{event.startsAt | ewDate}}</td>
              <td><strong>{{event.title}}</strong>@if (event.opponent || event.description) {<br>{{event.opponent || event.description}}}</td>
              <td>{{event.server || '—'}}</td><td>{{event.map || '—'}}</td><td>{{scope(event)}}</td>
              <td>{{upcoming ? (event.comments || '—') : (event.roundsWon != null ? event.roundsWon + ' – ' + event.roundsLost : 'Sin resultado')}}</td>
              <td><button matButton (click)="select.emit(event)" [attr.aria-label]="'Ver ' + event.title">Detalles</button></td>
            </tr>
          } @empty {
            <tr><td class="empty" colspan="9">
              <div class="empty-message">
                @if (upcoming) { <img class="chicken" src="/assets/pollo.gif" width="85" height="85" alt="Pollo bailando"> }
                <p>{{upcoming ? 'No hay próximos encuentros.' : 'No hay partidos jugados.'}}</p>
              </div>
            </td></tr>
          }
        </tbody>
      </table>
    </div>
  `,
})
export class EventTable {
  @Input({ required: true }) items!: Encounter[];
  @Input() upcoming = true;
  readonly select = output<Encounter>();
  readonly labels = eventLabels;
  readonly key = eventKey;
  readonly scope = scopeLabel;
}

@Component({
  imports: [MatButtonModule, RouterLink, FullCalendarModule, EventTable, Notices, Invitations],
  templateUrl: './dashboard.html',
})
export class Dashboard {
  private readonly api = inject(Api);
  private readonly dialog = inject(MatDialog);
  private readonly destroy = inject(DestroyRef);
  private readonly calendar = viewChild(FullCalendarComponent);
  readonly session = inject(Session);
  readonly home = inject(ActivatedRoute).snapshot.data['home'] === true;
  readonly view = signal<'list' | 'calendar'>(localStorage.getItem('ew.events.view') === 'calendar' ? 'calendar' : 'list');
  readonly upcoming = signal<Page<Encounter> | null>(null);
  readonly history = signal<Page<Encounter> | null>(null);
  readonly historyOpen = signal(false);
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
    initialView: matchMedia('(max-width: 600px)').matches ? 'listWeek' : 'dayGridMonth',
    headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,listWeek' },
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
            color: ({ war: '#a31616', training: '#35691b', other: '#041c72' })[event.type], extendedProps: { encounter: event },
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
    this.view.set(view);
    localStorage.setItem('ew.events.view', view);
  }

  toggleHistory(event: Event) { this.historyOpen.set((event.target as HTMLDetailsElement).open); }

  detail(event: Encounter) {
    this.selected.set(event);
    this.dialog.open(EventDetail, { data: event, width: '590px', disableClose: true })
      .afterClosed().subscribe(changed => { if (changed) this.reload(); });
  }

  create() {
    this.dialog.open(EventEditor, { data: {}, width: '720px' })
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
