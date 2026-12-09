import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule, NgForm } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MatDatepickerModule } from '@angular/material/datepicker';
import { MatDialog, MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { Observable, finalize, forkJoin, of, switchMap, tap } from 'rxjs';
import { Api, Id, Session, apiError } from './api';
import { DateLabel, localInstant, parseInstant } from './dates';
import {
  Attendance, Encounter, EventType, Frequency, attendanceLabels, eventLabels, eventPath,
  externalLinks, frequencies, mayUseSquad, scopeLabel, weekdays,
} from './event';

const formImports = [FormsModule, MatFormFieldModule, MatInputModule, MatSelectModule,
  MatButtonModule, MatDialogModule];

@Component({
  imports: [...formImports, DateLabel, MatCheckboxModule],
  templateUrl: './event-detail.html',
})
export class EventDetail {
  private readonly ref = inject(MatDialogRef<EventDetail>);
  private readonly api = inject(Api);
  private readonly dialog = inject(MatDialog);
  private readonly session = inject(Session);
  readonly event = signal(inject<Encounter>(MAT_DIALOG_DATA));
  readonly editable = computed(() => this.session.canOrganize(this.event().squadId, this.event().teamId));
  readonly links = computed(() => externalLinks(this.event()));
  readonly statuses = attendanceLabels;
  readonly labels = eventLabels;
  readonly scopeLabel = scopeLabel;
  readonly busy = signal(false);
  readonly error = signal('');
  readonly management = signal<'result' | 'delete' | null>(null);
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
      this.refresh();
    });
  }

  edit() {
    this.dialog.open(EventEditor, {
      data: { event: this.event() }, width: '720px',
    }).afterClosed().subscribe(saved => { if (saved) this.ref.close(true); });
  }

  remove() {
    this.run(this.api.send('DELETE', eventPath(this.event())), () => this.ref.close(true));
  }

  download() {
    this.run(downloadIcs(this.api, this.event()), () => {});
  }

  subscribe() { this.dialog.open(CalendarSubscription, { width: "580px" }); }

  dismiss() { this.ref.close(this.changed); }

  private run<T>(request: Observable<T>, next: (value: T) => void) {
    this.error.set('');
    this.busy.set(true);
    request.pipe(finalize(() => this.busy.set(false))).subscribe({
      next: value => { this.busy.set(false); next(value); },
      error: error => this.error.set(apiError(error)),
    });
  }
}

interface SquadChoice { id: Id; name: string; teamId?: Id }

@Component({
  imports: [...formImports, MatDatepickerModule, MatCheckboxModule],
  templateUrl: './event-editor.html',
})
export class EventEditor {
  private readonly data = inject<{ event?: Encounter }>(MAT_DIALOG_DATA);
  private readonly api = inject(Api);
  private readonly ref = inject(MatDialogRef<EventEditor>);
  private readonly session = inject(Session);
  readonly busy = signal(true);
  readonly error = signal('');
  readonly squads = signal<SquadChoice[]>([]);
  readonly weekdays = weekdays;
  readonly labels = eventLabels;
  readonly types = Object.keys(eventLabels) as EventType[];
  readonly frequencies = frequencies;
  readonly hours = Array.from({ length: 24 }, (_, i) => i);
  readonly minutes = Array.from({ length: 60 }, (_, i) => i);
  readonly event = this.data.event;
  readonly canEditRecurrence = !this.event;
  private readonly defaultStart = new Date(Date.now() + 3600000);
  startDate = this.event ? parseInstant(this.event.startsAt) : this.defaultStart;
  endDate = this.event ? parseInstant(this.event.endsAt) : this.defaultStart;
  startHour = this.startDate.getHours();
  startMinute = this.startDate.getMinutes();
  endHour = this.event ? this.endDate.getHours() : 0;
  endMinute = this.event ? this.endDate.getMinutes() : 0;
  title = this.event?.title ?? '';
  type: EventType = this.event?.type ?? 'war';
  difficulty = this.event?.difficulty ?? '';
  opponent = this.event?.opponent ?? '';
  server = this.event?.server ?? '';
  map = this.event?.map ?? '';
  description = this.event?.description ?? '';
  comments = this.event?.comments ?? '';
  squadId = this.event?.squadId ?? null;
  frequency: Frequency | '' = this.event?.recurrence?.frequency ?? '';
  days = new Set(this.event?.recurrence?.days ?? []);
  until = this.event?.recurrence ? parseInstant(this.event.recurrence.until) : null;

  constructor() {
    if (!this.event) {
      this.endDate = new Date(+this.startDate + 90 * 60000);
      this.endHour = this.endDate.getHours();
      this.endMinute = this.endDate.getMinutes();
    }
    this.api.all<SquadChoice>('squads').subscribe({
      next: squads => {
        this.squads.set(squads.filter(squad => this.session.canManageGlobal() ||
          mayUseSquad(this.session.user()?.memberships ?? [], squad)));
        this.busy.set(false);
      },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }

  setDay(day: number, checked: boolean) {
    if (checked) this.days.add(day);
    else this.days.delete(day);
  }

  save(form: NgForm) {
    if (form.invalid || !this.title.trim()) return;
    this.error.set('');
    let timing;
    try {
      const start = localInstant(this.startDate, this.startHour, this.startMinute);
      const end = localInstant(this.endDate, this.endHour, this.endMinute);
      if (+parseInstant(end) <= +parseInstant(start)) throw new Error('El fin debe ser posterior al inicio.');
      const recurrence = this.frequency && this.until ? {
        frequency: this.frequency,
        weekdays: [...this.days].sort(),
        timeZone: Intl.DateTimeFormat().resolvedOptions().timeZone,
        until: localInstant(this.until, 23, 59),
      } : null;
      if (this.canEditRecurrence && this.frequency &&
          (!recurrence || !recurrence.weekdays.length || +parseInstant(recurrence.until) < +parseInstant(start))) {
        throw new Error('Selecciona días de la semana y un fin de serie posterior al inicio.');
      }
      timing = { startsAt: start, endsAt: end, ...(this.canEditRecurrence && recurrence ? { recurrence } : {}) };
    } catch (error) {
      this.error.set(error instanceof Error ? error.message : 'Comprueba las fechas.');
      return;
    }

    const payload = {
      ...timing, title: this.title.trim(), type: this.type, difficulty: this.difficulty, opponent: this.opponent,
      server: this.server, map: this.map, description: this.description, comments: this.comments, ...(!this.event ? { squadId: this.squadId } : {}),
    };
    this.busy.set(true);
    this.api.send(this.event ? 'PATCH' : 'POST', this.event ? eventPath(this.event) : 'events', payload)
      .pipe(finalize(() => this.busy.set(false))).subscribe({
        next: () => this.ref.close(true),
        error: error => this.error.set(apiError(error)),
      });
  }
}

@Component({
  imports: [MatDialogModule, MatButtonModule, MatFormFieldModule, MatInputModule],
  template: `
    <h2 mat-dialog-title>Suscribir calendario</h2>
    <mat-dialog-content class="stack">
      @if (url()) {
        <mat-form-field class="feed-url">
          <mat-label>URL privada del calendario (.ics)</mat-label>
          <input matInput [value]="url()" readonly (focus)="$any($event.target).select()">
        </mat-form-field>
        <div class="row"><button matButton="outlined" (click)="copy()">Copiar URL</button>
          <a matButton [href]="webcal()">Abrir con una aplicación de calendario</a>
        </div>
        <p role="status">{{copied()}}</p>
        <ol>
          <li>Copia la URL. En Google Calendar, abre <strong>Otros calendarios → Desde URL</strong>.
            En Outlook, abre <strong>Agregar calendario → Suscribirse desde Internet</strong>.</li>
          <li>Pega la URL y confirma. Los cambios se importarán según la frecuencia de actualización de cada servicio.</li>
        </ol>
        <p>No compartas esta URL: permite consultar tu calendario.</p>
      }
      @else {
        <p>Genera una URL privada para suscribirte. Si ya tenías una, la nueva sustituirá a la anterior.</p>
        <button matButton="filled" [disabled]="generating()" (click)="generate()">Generar URL de suscripción</button>
      }
      @if (error()) { <p class="error" role="alert">{{error()}}</p> }
    </mat-dialog-content>
    <mat-dialog-actions align="end"><button matButton mat-dialog-close>Cerrar</button></mat-dialog-actions>
  `,
  styles: ['.feed-url { width: 100%; }'],
})
export class CalendarSubscription {
  readonly url = signal('');
  readonly error = signal('');
  readonly copied = signal('');
  readonly webcal = computed(() => this.url().replace(/^https?:/, 'webcal:'));

  constructor() {
    this.url.set(sessionStorage.getItem('ew.calendar-url') || '');
  }

  private readonly api = inject(Api);
  readonly generating = signal(false);

  generate() {
    this.generating.set(true);
    this.error.set('');
    this.api.send<{ url: string }>('POST', 'calendar/token', {})
      .pipe(finalize(() => this.generating.set(false))).subscribe({
      next: data => {
        try {
          const url = new URL(data.url, location.origin);
          if (!['http:', 'https:'].includes(url.protocol)) throw new Error();
          this.url.set(url.href);
          sessionStorage.setItem('ew.calendar-url', url.href);
        } catch { this.error.set('La API no ha devuelto una URL de suscripción válida.'); }
      },
      error: error => this.error.set(apiError(error)),
    });
  }

  async copy() {
    try {
      await navigator.clipboard.writeText(this.url());
      this.copied.set('URL copiada.');
    } catch { this.copied.set('Selecciona y copia la URL manualmente.'); }
  }
}


export function downloadIcs(api: Api, event: Encounter) {
  return api.download(eventPath(event) + '/ics').pipe(tap(blob => {
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = 'evolwars.ics';
    anchor.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }));
}
