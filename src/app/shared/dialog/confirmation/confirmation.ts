import { Component, inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { firstValueFrom } from 'rxjs';
import { Dialog } from '../dialog';

interface ConfirmationData {
  title: string;
  message: string;
  action: string;
}

@Component({
  imports: [Dialog, MatButtonModule],
  templateUrl: './confirmation.html',
})
export class Confirmation {
  protected readonly data = inject<ConfirmationData>(MAT_DIALOG_DATA);
  protected readonly ref = inject(MatDialogRef<Confirmation, boolean>);

  static async ask(dialog: MatDialog, data: ConfirmationData): Promise<boolean> {
    const ref = dialog.open(Confirmation, { data, width: 'var(--dialog-alert-width)' });
    return (await firstValueFrom(ref.afterClosed())) === true;
  }

  static discard(dialog: MatDialog): Promise<boolean> {
    return Confirmation.ask(dialog, {
      title: 'Descartar cambios',
      message: 'Hay cambios sin guardar. ¿Quieres descartarlos?',
      action: 'Descartar cambios',
    });
  }
}
