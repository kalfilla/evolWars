import { Feedback } from '../../../../shared/feedback/feedback';
import { Confirmation } from '../../../../shared/dialog/confirmation/confirmation';
import { Icon } from '../../../../shared/icon/icon';
import { Dialog } from '../../../../shared/dialog/dialog';
import { Component, inject, signal } from '@angular/core';
import { FormsModule, NgForm } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialog, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { Api, Session, apiError } from '../../../../core/api';

@Component({
  imports: [Feedback, Icon, Dialog, FormsModule, MatButtonModule, MatDialogModule, MatFormFieldModule, MatInputModule],
  templateUrl: './group-action.html',
  styleUrl: './group-action.css',
})
/** Confirms and submits Team or Squad conversion and deletion actions. */
export class GroupAction {
  private readonly confirmations = inject(MatDialog);
  private readonly api = inject(Api);
  private readonly session = inject(Session);
  private readonly ref = inject(MatDialogRef<GroupAction>);
  protected readonly data = inject<{ path: string; name: string; action: 'demote' | 'promote' | 'delete' }>(MAT_DIALOG_DATA);
  protected readonly busy = signal(false);
  protected readonly error = signal('');
  protected name = this.data.name;

  protected async close(form: NgForm) {
    if (form.dirty && !await Confirmation.discard(this.confirmations)) return;
    this.ref.close(false);
  }

  protected submit() {
    this.busy.set(true);
    this.error.set('');
    const action = this.data.action;
    const target = action === 'demote' ? '/convert-to-squad' : '/convert-to-team';
    const result = action === 'delete' ? this.api.send('DELETE', this.data.path)
      : this.api.send('POST', this.data.path + target, action === 'demote' ? {} : { name: this.name });
    result.subscribe({
      next: () => {
        this.session.loadUser().subscribe({ error: () => {} });
        this.ref.close(true);
      },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }
}
