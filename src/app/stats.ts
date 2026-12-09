import { Component, effect, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { Api, Id, apiError } from './api';
import { utcInstant } from './dates';

interface Subject { id: Id; name?: string; displayName?: string; username?: string }
interface Summary {
  wins: number; losses: number; draws: number; confirmationRatio: number | null;
  winRatio: number | null; participationRatio: number | null; frags: number; deaths: number; appearances: number;
}
type Scope = 'users' | 'squads' | 'teams';

@Component({
  imports: [FormsModule, MatButtonModule, MatFormFieldModule, MatInputModule, MatSelectModule],
  template: `
    <div class="stack">
      <h1>Estadísticas</h1>
      <section class="panel stack">
        <form class="row" (ngSubmit)="load()">
          <mat-form-field><mat-label>Ámbito</mat-label><mat-select name="group" [value]="scope()" (selectionChange)="scope.set($event.value)">
            <mat-option value="users">Jugador</mat-option><mat-option value="squads">Escuadra</mat-option><mat-option value="teams">Equipo</mat-option>
          </mat-select></mat-form-field>
          <mat-form-field><mat-label>Nombre</mat-label><mat-select name="subject" [(ngModel)]="subject" required>
            @for (item of subjects(); track item.id) { <mat-option [value]="item.id">{{item.name || item.displayName || item.username}}</mat-option> }
          </mat-select></mat-form-field>
          <mat-form-field><mat-label>Desde</mat-label><input matInput type="date" name="start" [(ngModel)]="start"></mat-form-field>
          <mat-form-field><mat-label>Hasta</mat-label><input matInput type="date" name="end" [(ngModel)]="end"></mat-form-field>
          <mat-form-field><mat-label>Tipo</mat-label><mat-select name="type" [(ngModel)]="type">
            <mat-option value="">Todos</mat-option><mat-option value="war">War</mat-option><mat-option value="training">Entrenamiento</mat-option><mat-option value="other">Otro</mat-option>
          </mat-select></mat-form-field>
          <button matButton="outlined" [disabled]="busy() || subject == null">Consultar</button>
        </form>
        @if (error()) { <p class="error" role="alert">{{error()}}</p> }
        @if (result(); as result) {
          <div class="table-scroll" tabindex="0" role="region" aria-label="Estadísticas">
            <table><thead><tr><th>Victorias</th><th>Derrotas</th><th>Empates</th><th>Confirmación</th><th>Participación</th><th>Ratio de victorias</th><th>Partidas</th><th>Bajas</th><th>Muertes</th></tr></thead>
              <tbody><tr><td>{{result.wins}}</td><td>{{result.losses}}</td><td>{{result.draws}}</td>
                <td>{{percent(result.confirmationRatio)}}</td><td>{{percent(result.participationRatio)}}</td><td>{{percent(result.winRatio)}}</td>
                <td>{{result.appearances}}</td><td>{{result.frags}}</td><td>{{result.deaths}}</td></tr></tbody>
            </table>
          </div>
        } @else if (busy()) { <p role="status">Cargando estadísticas…</p> }
      </section>
    </div>
  `,
})
export class Stats {
  private readonly api = inject(Api);
  readonly result = signal<Summary | null>(null);
  readonly subjects = signal<Subject[]>([]);
  readonly scope = signal<Scope>('users');
  readonly busy = signal(false);
  readonly error = signal('');
  private readonly formatter = new Intl.NumberFormat('es-ES', { style: 'percent', maximumFractionDigits: 1 });
  subject: Id | null = null;
  start = '';
  end = '';
  type = '';

  constructor() {
    effect(onCleanup => {
      this.result.set(null);
      this.subject = null;
      this.subjects.set([]);
      this.error.set('');
      const request = this.api.all<Subject>(this.scope()).subscribe({
        next: items => this.subjects.set(items),
        error: error => this.error.set(apiError(error)),
      });
      onCleanup(() => request.unsubscribe());
    });
  }

  load() {
    if (this.subject == null) return;
    if (this.start && this.end && this.start > this.end) {
      this.error.set('La fecha final no puede ser anterior a la inicial.');
      return;
    }
    const query: Record<string, string> = {};
    if (this.start) query['start'] = utcInstant(new Date(this.start + 'T00:00:00'));
    if (this.end) {
      const end = new Date(this.end + 'T00:00:00');
      end.setDate(end.getDate() + 1);
      query['end'] = utcInstant(end);
    }
    if (this.type) query['type'] = this.type;
    const scope = this.scope();
    this.busy.set(true);
    this.error.set('');
    this.result.set(null);
    this.api.get<Summary>('stats/' + scope + '/' + encodeURIComponent(this.subject), query).subscribe({
      next: result => { if (scope === this.scope()) this.result.set(result); this.busy.set(false); },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }

  percent(value?: number | null) { return value == null ? '—' : this.formatter.format(value); }
}
