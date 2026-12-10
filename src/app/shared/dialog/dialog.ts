import { NgClass } from '@angular/common';
import { Component, booleanAttribute, input, output } from '@angular/core';
import { MatDialogModule } from '@angular/material/dialog';
import { DialogHeader } from '../dialog-header/dialog-header';

/** Shared modal shell with a consistent header, scrollable content, and optional action footer. */
@Component({
  selector: 'ew-dialog',
  imports: [DialogHeader, MatDialogModule, NgClass],
  templateUrl: './dialog.html',
  styleUrl: './dialog.css',
})
/** Shared dialog component and behavior used across the SPA. */
export class Dialog {
  readonly title = input.required<string>();
  readonly variant = input('');
  readonly shareUrl = input<string | null>(null);
  readonly contentClass = input('stack');
  readonly contentLabel = input('');
  readonly showFooter = input(false, { transform: booleanAttribute });
  readonly close = output<MouseEvent>();
}
