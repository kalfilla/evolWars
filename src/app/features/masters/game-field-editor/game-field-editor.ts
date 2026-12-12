import { Component, DestroyRef, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule, NgForm } from '@angular/forms';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { Api, apiError } from '../../../core/api';
import { GameField } from '../../events/game-fields/game-fields';
import { Dialog } from '../../../shared/dialog/dialog';
import { Confirmation } from '../../../shared/dialog/confirmation/confirmation';
import { Feedback } from '../../../shared/feedback/feedback';

interface DraftField extends Omit<GameField, 'options'> { optionsText: string }

@Component({
  imports: [Dialog, Feedback, FormsModule, MatButtonModule, MatCheckboxModule, MatFormFieldModule, MatInputModule, MatSelectModule],
  templateUrl: './game-field-editor.html',
  styleUrl: './game-field-editor.css',
})
export class GameFieldEditor {
  private readonly ref = inject(MatDialogRef<GameFieldEditor>);
  private readonly dialog = inject(MatDialog);
  private readonly api = inject(Api);
  private readonly destroy = inject(DestroyRef);
  protected readonly data = inject<{ id: number; name: string; fields: GameField[] }>(MAT_DIALOG_DATA);
  protected readonly rows = signal<DraftField[]>(this.data.fields.map(({ options, ...field }) => ({ ...field, optionsText: options.join('\n') })));
  protected readonly dirty = signal(false);
  protected readonly busy = signal(false);
  protected readonly error = signal('');

  protected add() {
    this.rows.update(rows => [...rows, {
      key: '', label: '', phase: 'event', type: 'text', required: false, optionsText: '', order: (rows.length + 1) * 10,
    }]);
    this.dirty.set(true);
  }

  protected remove(field: DraftField) {
    this.rows.update(rows => rows.filter(row => row !== field));
    this.dirty.set(true);
  }

  protected async close(form: NgForm) {
    if (this.busy() || (form.dirty || this.dirty()) && !await Confirmation.discard(this.dialog)) return;
    this.ref.close();
  }

  protected save(form: NgForm) {
    if (form.invalid || this.busy()) return;
    const fields = this.rows().map(({ optionsText, ...row }) => ({
      ...row, options: row.type === 'choice' ? optionsText.split('\n').map(option => option.trim()).filter(Boolean) : [],
    }));
    this.error.set('');
    this.busy.set(true);
    this.api.send('PATCH', 'games/' + this.data.id + '/event-fields', { fields }).pipe(takeUntilDestroyed(this.destroy)).subscribe({
      next: () => this.ref.close(true),
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }
}
