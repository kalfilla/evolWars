import { Component, booleanAttribute, inject, input, output } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatMenuModule, MatMenuPanel } from '@angular/material/menu';
import { MatDialogRef } from '@angular/material/dialog';
import { Icon, IconName } from '../icon/icon';

/** Shared button, link, and menu action with one visual and accessibility contract. */
@Component({
  selector: 'ew-action-button',
  imports: [RouterLink, MatTooltipModule, MatMenuModule, Icon],
  host: {
    '[class.prominent]': 'prominent()',
    '[class.action-success]': 'tone() === "success"',
    '[class.action-danger]': 'tone() === "danger"',
    '[class.action-warning]': 'tone() === "warning"',
    '[class.action-compact]': 'size() === "compact"',
  },
  templateUrl: './action-button.html',
  styleUrl: './action-button.css',
})
export class ActionButton {
  private readonly dialog = inject(MatDialogRef, { optional: true });
  readonly icon = input.required<IconName>();
  readonly label = input.required<string>();
  readonly text = input('');
  readonly tooltip = input('');
  readonly appearance = input<'filled' | 'outlined' | 'text'>('text');
  readonly tone = input<'default' | 'success' | 'danger' | 'warning'>('default');
  readonly size = input<'standard' | 'compact'>('standard');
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
    if (this.disabled()) {
      event.preventDefault();
      return;
    }
    this.activate.emit(event);
    if (this.dialogClose()) this.dialog?.close();
  }
}
