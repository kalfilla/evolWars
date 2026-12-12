import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { Icon } from '../../shared/icon/icon';
import { Component, inject, signal, viewChild } from '@angular/core';
import { DecimalPipe } from '@angular/common';
import { FormsModule, NgForm } from '@angular/forms';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { Api, Id, apiError } from '../../core/api';
import { delta } from '../../shared/data/delta';
import { AllGrid } from '../../shared/all-grid/all-grid';
import { Dialog } from '../../shared/dialog/dialog';

/** Per-player score and participation values for a finished match. */
interface Player {
  userId: Id; displayName?: string; frags: number; deaths: number;
  firstFrags?: number | null; firstDeaths?: number | null; secondFrags?: number | null; secondDeaths?: number | null;
}
type Half = 'first' | 'second';
type HalfScore = { won: number | null; lost: number | null };
export interface MatchResultData {
  roundsWon: number; roundsLost: number; roundHalves: Partial<Record<Half, HalfScore>> | null; players: Player[];
}
export interface MatchResultDialogData {
  eventId: Id; title: string; editable: boolean; result: MatchResultData | null;
  lineup?: { userId: Id; displayName?: string }[];
}

@Component({
  imports: [Dialog, AllGrid, Icon, MatButtonModule, MatTooltipModule, DecimalPipe, FormsModule, MatFormFieldModule, MatInputModule],
  templateUrl: './match-result.html',
  styleUrl: './match-result.css',
})
/** Displays or edits a match score and its player-level statistics. */
export class MatchResult {
  private readonly ref = inject(MatDialogRef<MatchResult>);
  private readonly api = inject(Api);
  protected readonly data = inject<MatchResultDialogData>(MAT_DIALOG_DATA);
  protected readonly result = signal(this.data.result);
  protected readonly loading = signal(false);
  protected readonly busy = signal(false);
  protected readonly error = signal('');
  protected readonly dirty = signal(false);
  protected readonly form = viewChild<NgForm>('form');
  protected readonly headers = ['Jugador', 'Bajas', 'Muertes', 'Diferencia', 'K/D', '1.ª parte', '2.ª parte'];
  protected readonly fields = [
    { key: 'frags', label: 'Bajas', required: true }, { key: 'deaths', label: 'Muertes', required: true },
    { key: 'firstFrags', label: 'Bajas · 1.ª parte', required: false }, { key: 'firstDeaths', label: 'Muertes · 1.ª parte', required: false },
    { key: 'secondFrags', label: 'Bajas · 2.ª parte', required: false }, { key: 'secondDeaths', label: 'Muertes · 2.ª parte', required: false },
  ] as const;
  protected readonly halfNames = [{ key: 'first', label: '1.ª parte' }, { key: 'second', label: '2.ª parte' }] as const;
  protected won = this.data.result?.roundsWon ?? 0;
  protected lost = this.data.result?.roundsLost ?? 0;
  protected halves = {
    first: { ...(this.data.result?.roundHalves?.first ?? { won: null, lost: null }) },
    second: { ...(this.data.result?.roundHalves?.second ?? { won: null, lost: null }) },
  };
  protected readonly players = signal<Player[]>(this.data.result?.players.map(row => ({ ...row })) ?? []);
  private readonly path = 'events/' + encodeURIComponent(this.data.eventId) + '/result';

  constructor() {
    if (!this.data.editable && !this.result()) {
      this.loading.set(true);
      this.api.get<MatchResultData>(this.path).subscribe({
        next: result => { this.result.set(result); this.loading.set(false); },
        error: error => { this.error.set(apiError(error)); this.loading.set(false); },
      });
    }
  }

  protected add({ userId, displayName }: { userId: Id; displayName?: string }) {
    this.players.update(rows => [...rows, { userId, displayName, frags: 0, deaths: 0 }]);
    this.dirty.set(true);
  }

  protected remove(id: Id) {
    this.players.update(rows => rows.filter(row => row.userId !== id));
    this.dirty.set(true);
  }

  protected hasPlayer(id: Id) { return this.players().some(row => row.userId === id); }
  protected close() {
    if (this.busy() || this.dirty() && !window.confirm('Hay cambios sin guardar. ¿Quieres descartarlos?')) return;
    this.ref.close(false);
  }

  protected save(form: NgForm) {
    if (form.invalid || this.busy()) return;
    const before = this.data.result;
    const changes: Record<string, unknown> = delta(before ?? {}, { roundsWon: this.won, roundsLost: this.lost });
    const halfChanges: Partial<Record<Half, Partial<HalfScore> | null>> = {};
    for (const { key } of this.halfNames) {
      const current = this.halves[key];
      if ((current.won === null) !== (current.lost === null)) {
        this.error.set('Introduce las dos cifras de cada parcial o deja ambas vacías.');
        return;
      }
      const old = before?.roundHalves?.[key] ?? null;
      const next = current.won === null ? null : current;
      if (next === null) {
        if (old !== null) halfChanges[key] = null;
      } else {
        const halfDelta = delta(old ?? {}, next);
        if (Object.keys(halfDelta).length) halfChanges[key] = halfDelta;
      }
    }
    if (Object.keys(halfChanges).length) changes['roundHalves'] = halfChanges;
    const rows = this.players().flatMap(({ userId, displayName, ...values }) => {
      const previous = before?.players.find(row => row.userId === userId);
      const fields = delta(previous ?? {}, values);
      return Object.keys(fields).length ? [{ userId, ...fields }] : [];
    });
    const remove = before?.players.filter(row => !this.hasPlayer(row.userId)).map(row => row.userId) ?? [];
    if (rows.length) changes['players'] = rows;
    if (remove.length) changes['removePlayerIds'] = remove;
    if (!Object.keys(changes).length) { this.ref.close(false); return; }
    this.busy.set(true);
    this.error.set('');
    this.api.send('PATCH', this.path, changes).subscribe({
      next: () => this.ref.close(true),
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }
}
