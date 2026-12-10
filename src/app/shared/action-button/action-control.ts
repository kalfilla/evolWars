import { Directive, booleanAttribute, inject, input, output } from '@angular/core';
import { MatDialogRef } from '@angular/material/dialog';
import { IconName } from '../icon/icon';
import type { MatMenuPanel } from '@angular/material/menu';

/** Base contract for all action controls, including shared activation and dialog-close behavior. */
@Directive()
export abstract class ActionControl {
  private readonly dialog = inject(MatDialogRef, { optional: true });
  readonly icon = input.required<IconName>();
  readonly label = input.required<string>();
  readonly text = input('');
  readonly tooltip = input('');
  readonly appearance = input<'filled' | 'outlined' | 'text'>('text');
  readonly tone = input<'default' | 'success' | 'danger' | 'warning'>('default');
  readonly type = input<'button' | 'submit'>('button');
  readonly formId = input<string | null>(null);
  readonly disabled = input(false, { transform: booleanAttribute });
  readonly dialogClose = input(false, { transform: booleanAttribute });
  readonly pressed = input<boolean | null>(null);
  readonly prominent = input(false);
  readonly href = input('');
  readonly routerLink = input<string | string[] | null>(null);
  readonly menu = input<MatMenuPanel | null>(null);
  readonly target = input('');
  readonly rel = input('');
  readonly activate = output<MouseEvent>();

  protected activated(event: MouseEvent): void {
    this.activate.emit(event);
    if (this.dialogClose()) this.dialog?.close();
  }
}
