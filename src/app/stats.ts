import { ActionButton } from './shared/action-button/action-button';
import { Component, effect, inject, signal } from '@angular/core';
import { DatePipe, DecimalPipe } from '@angular/common';
import { AllGrid } from './shared/all-grid/all-grid';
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
  scope: Scope;
  ranking: { userId: number; username: string; frags: number; deaths: number; difference: number; ratio: number; appearances: number }[];
  matches: { eventId: number; title: string; date: string; type: string; roundsWon: number; roundsLost: number }[];
  evolution: { eventId: number; date: string; title: string; roundsWon: number | null; roundsLost: number | null; frags: number; deaths: number }[];
}
type Scope = 'users' | 'squads' | 'teams';

@Component({
  imports: [ActionButton, AllGrid, DatePipe, DecimalPipe, FormsModule, MatButtonModule, MatFormFieldModule, MatInputModule, MatSelectModule],
  templateUrl: './stats.html',
})
export class Stats {
  readonly headers = ['Victorias', 'Derrotas', 'Empates', 'Confirmación', 'Participación', 'Ratio de victorias', 'Partidas', 'Bajas', 'Muertes'];
  readonly rankingHeaders = ['Pos.', 'Jugador', 'Bajas', 'Muertes', 'Diferencia', 'Ratio', 'Partidas'];
  readonly matchHeaders = ['Fecha', 'Encuentro', 'Tipo', 'Resultado'];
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

  chart(field: 'frags' | 'deaths') {
    const points = this.result()?.evolution ?? [];
    if (!points.length) return '';
    const max = Math.max(1, ...points.flatMap(point => [point.frags, point.deaths]));
    return points.map((point, index) => {
      const x = points.length === 1 ? 500 : index * 1000 / (points.length - 1);
      const y = 180 - point[field] * 160 / max;
      return `${x},${y}`;
    }).join(' ');
  }
}
