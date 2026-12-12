import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { Icon } from '../icon/icon';
import { Component, input, output, signal } from '@angular/core';
import { MatDialogModule } from '@angular/material/dialog';

/** Shared title bar for all modal dialogs, including its accessible close action. */
@Component({
  selector: 'ew-dialog-header',
  imports: [MatDialogModule, Icon, MatButtonModule, MatTooltipModule],
  templateUrl: './dialog-header.html',
  styleUrl: './dialog-header.css',
})
/** Shared dialog header component and behavior used across the SPA. */
export class DialogHeader {
  readonly title = input.required<string>();
  readonly variant = input('');
  readonly shareUrl = input<string | null>(null);
  readonly close = output<MouseEvent>();
  readonly copied = signal(false);

  async copyLink() {
    const url = this.shareUrl();
    if (!url) return;
    try {
      await navigator.clipboard.writeText(new URL(url, location.href).toString());
      this.copied.set(true);
      window.setTimeout(() => this.copied.set(false), 1800);
    } catch {
      this.copied.set(false);
    }
  }
}
