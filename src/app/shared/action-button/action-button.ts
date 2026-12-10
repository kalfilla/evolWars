import { Component, booleanAttribute, inject, input, output } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatMenuModule } from '@angular/material/menu';
import type { MatMenuPanel } from '@angular/material/menu';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatDialogRef } from '@angular/material/dialog';
import { Icon, IconName } from '../icon/icon';

@Component({
  selector: 'ew-action-button',
  imports: [MatButtonModule, MatMenuModule, MatTooltipModule, RouterLink, Icon],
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
  readonly type = input<'button' | 'submit'>('button');
  readonly formId = input<string | null>(null);
  readonly disabled = input(false, { transform: booleanAttribute });
  readonly dialogClose = input(false, { transform: booleanAttribute });
  readonly pressed = input<boolean | null>(null);
  readonly href = input('');
  readonly routerLink = input<string | string[] | null>(null);
  readonly menu = input<MatMenuPanel | null>(null);
  readonly target = input('');
  readonly rel = input('');
  readonly activate = output<MouseEvent>();

  protected onClick(event: MouseEvent) {
    this.activate.emit(event);
    if (this.dialogClose()) this.dialog?.close();
  }
}
