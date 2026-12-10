import { Component, input, output } from '@angular/core';
import { MatDialogModule } from '@angular/material/dialog';
import { ActionButton } from '../action-button/action-button';

/** Shared title bar for all modal dialogs, including its accessible close action. */
@Component({
  selector: 'ew-dialog-header',
  imports: [MatDialogModule, ActionButton],
  templateUrl: './dialog-header.html',
  styleUrl: './dialog-header.css',
})
export class DialogHeader {
  readonly title = input.required<string>();
  readonly variant = input('');
  readonly close = output<MouseEvent>();
}
