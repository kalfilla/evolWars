import { forkJoin } from 'rxjs';
import { EventScope } from '../events/event';
import { GameField, GameFields, GameFieldValues, missingGameFields } from '../events/game-fields/game-fields';
import { Feedback } from '../../shared/feedback/feedback';
import { Confirmation } from '../../shared/dialog/confirmation/confirmation';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { Icon } from '../../shared/icon/icon';
import { Component, inject, signal, viewChild } from '@angular/core';
import { DecimalPipe } from '@angular/common';
import { FormsModule, NgForm } from '@angular/forms';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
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
  resultFields?: GameFieldValues; fieldSchema?: GameField[];
}
export interface MatchResultDialogData {
  eventId: Id; title: string; editable: boolean; result: MatchResultData | null;
  fieldSchema?: GameField[];
  scopes?: EventScope[];
  lineup?: { userId: Id; displayName?: string }[];
}

@Component({
  imports: [GameFields, Feedback, Dialog, AllGrid, Icon, MatButtonModule, MatTooltipModule, DecimalPipe, FormsModule, MatFormFieldModule, MatInputModule],
  templateUrl: './match-result.html',
  styleUrl: './match-result.css',
})
/** Displays or edits a match score and its player-level statistics. */
export class MatchResult {
  private readonly confirmations = inject(MatDialog);
  private readonly ref = inject(MatDialogRef<MatchResult>);
  private readonly api = inject(Api);
  protected readonly data = inject<MatchResultDialogData>(MAT_DIALOG_DATA);
  protected readonly result = signal(this.data.result);
  protected readonly loading = signal(false);
  protected readonly candidates = signal<{ userId: Id; displayName: string }[]>([]);
  protected readonly busy = signal(false);
  protected readonly error = signal('');
  protected readonly dirty = signal(false);
  protected readonly form = viewChild<NgForm>('form');
  protected get halfNames(): readonly { key: Half; label: string }[] {
    const side = this.data.editable ? this.customValues['starting-side'] : this.result()?.resultFields?.['starting-side'];
    if (side === 'CT') return [{ key: 'first', label: 'CT' }, { key: 'second', label: 'Terror' }];
    if (side === 'TT') return [{ key: 'first', label: 'Terror' }, { key: 'second', label: 'CT' }];
    return [{ key: 'first', label: '1.ª parte' }, { key: 'second', label: '2.ª parte' }];
  }
  protected get headers(): string[] {
    return ['Jugador', 'Bajas', 'Muertes', 'Diferencia', 'K/D', ...this.halfNames.map(half => half.label)];
  }
  protected readonly playerHeaders = ['Jugador', 'Bajas', 'Muertes', 'Bajas', 'Muertes', 'Bajas', 'Muertes', 'Acciones'];
  protected readonly fields = [
    { key: 'firstFrags', label: 'Bajas · primera parte', required: false }, { key: 'firstDeaths', label: 'Muertes · primera parte', required: false },
    { key: 'secondFrags', label: 'Bajas · segunda parte', required: false }, { key: 'secondDeaths', label: 'Muertes · segunda parte', required: false },
  ] as const;
  protected readonly playerKey = (player: Player) => player.userId;
  protected fieldLabel(field: typeof this.fields[number]): string {
    if (field.key.startsWith('first')) return field.label.replace('primera parte', this.halfNames[0].label);
    if (field.key.startsWith('second')) return field.label.replace('segunda parte', this.halfNames[1].label);
    return field.label;
  }
  protected won = this.data.result?.roundsWon ?? null;
  protected lost = this.data.result?.roundsLost ?? null;
  protected customValues: GameFieldValues = { ...this.data.result?.resultFields };
  protected readonly editableFields = (this.data.fieldSchema ?? []).filter(field => field.phase === 'result');

  protected get fieldsMissing() { return missingGameFields(this.editableFields, this.customValues) || this.incompletePlayerTotals || this.playerTotalsTooLarge; }

  protected get incompletePlayerTotals(): boolean {
    return this.players().some(player => (['Frags', 'Deaths'] as const).some(suffix => {
      const first = player[`first${suffix}`];
      const second = player[`second${suffix}`];
      const previous = this.data.result?.players.find(row => String(row.userId) === String(player.userId));
      const changed = !previous || first !== previous[`first${suffix}`] || second !== previous[`second${suffix}`];
      return changed && (first == null || second == null);
    }));
  }

  protected get playerTotalsTooLarge(): boolean {
    return this.players().some(player => this.playerTotal(player, 'Frags') > 100000 || this.playerTotal(player, 'Deaths') > 100000);
  }

  protected playerTotal(player: Player, suffix: 'Frags' | 'Deaths'): number {
    const first = player[`first${suffix}`];
    const second = player[`second${suffix}`];
    return first == null || second == null ? player[suffix === 'Frags' ? 'frags' : 'deaths'] : first + second;
  }

  protected setGameFields(values: GameFieldValues) {
    this.customValues = values;
    this.dirty.set(true);
  }

  protected formatValue(value: GameFieldValues[string] | undefined) {
    return value === true ? 'Sí' : value === false ? 'No' : value ?? '—';
  }
  protected halves = {
    first: { ...(this.data.result?.roundHalves?.first ?? { won: null, lost: null }) },
    second: { ...(this.data.result?.roundHalves?.second ?? { won: null, lost: null }) },
  };
  protected readonly players = signal<Player[]>(this.data.result?.players.map(row => ({ ...row })) ?? []);
  private readonly path = 'events/' + encodeURIComponent(this.data.eventId) + '/result';

  constructor() {
    if (this.data.editable && this.data.scopes?.length) {
      forkJoin(this.data.scopes.map(scope => this.api.all<{ userId: Id; username: string; displayName: string }>(
        (scope.kind === 'squad' ? 'squads/' : 'teams/') + scope.id + '/memberships', { state: 'active' },
      ))).subscribe({
        next: groups => {
          const candidates = new Map(groups.flat().map(member => [String(member.userId),
            { userId: member.userId, displayName: member.displayName || member.username }]));
          for (const member of this.data.lineup ?? []) {
            candidates.set(String(member.userId), { userId: member.userId, displayName: member.displayName || 'Jugador' });
          }
          this.candidates.set([...candidates.values()].sort((a, b) => a.displayName.localeCompare(b.displayName, 'es')));
        },
        error: error => this.error.set(apiError(error)),
      });
    }
    if (!this.data.editable && !this.result()) {
      this.loading.set(true);
      this.api.get<MatchResultData>(this.path).subscribe({
        next: result => { this.result.set(result); this.loading.set(false); },
        error: error => { this.error.set(apiError(error)); this.loading.set(false); },
      });
    }
  }

  protected add({ userId, displayName }: { userId: Id; displayName?: string }) {
    this.players.update(rows => [...rows, { userId, displayName, frags: 0, deaths: 0, firstFrags: 0, firstDeaths: 0, secondFrags: 0, secondDeaths: 0 }]);
    this.dirty.set(true);
  }

  protected remove(id: Id) {
    this.players.update(rows => rows.filter(row => row.userId !== id));
    this.dirty.set(true);
  }

  protected hasPlayer(id: Id) { return this.players().some(row => String(row.userId) === String(id)); }
  protected async close() {
    if (this.busy() || this.dirty() && !await Confirmation.discard(this.confirmations)) return;
    this.ref.close(false);
  }

  protected save(form: NgForm) {
    if (form.invalid || this.busy() || this.fieldsMissing) return;
    const before = this.data.result;
    const changes: Record<string, unknown> = delta(before ?? {}, { roundsWon: this.won, roundsLost: this.lost });
    const customDelta = delta(before?.resultFields ?? {}, this.customValues);
    if (Object.keys(customDelta).length) changes['resultFields'] = customDelta;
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
      const previous = before?.players.find(row => String(row.userId) === String(userId));
      for (const suffix of ['Frags', 'Deaths'] as const) {
        if (!previous || values[`first${suffix}`] !== previous[`first${suffix}`] || values[`second${suffix}`] !== previous[`second${suffix}`]) {
          values[suffix === 'Frags' ? 'frags' : 'deaths'] = (values[`first${suffix}`] ?? 0) + (values[`second${suffix}`] ?? 0);
        }
      }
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
