import { NgClass } from '@angular/common';
import { Component, booleanAttribute, inject, input, output, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Icon } from '../icon/icon';

/** Shared modal shell with a consistent header, scrollable content, and optional action footer. */
@Component({
  selector: 'ew-dialog',
  imports: [MatDialogModule, NgClass, MatButtonModule, MatTooltipModule, Icon],
  templateUrl: './dialog.html',
  styleUrl: './dialog.css',
})
/** Shared dialog component and behavior used across the SPA. */
export class Dialog {
  private readonly ref = inject(MatDialogRef, { optional: true });
  readonly title = input.required<string>();
  readonly variant = input('');
  readonly shareUrl = input<string | null>(null);
  readonly contentClass = input('stack');
  readonly contentLabel = input('');
  readonly showFooter = input(false, { transform: booleanAttribute });
  readonly close = output<void>();
  readonly copied = signal(false);

  constructor() {
    this.ref?.keydownEvents().pipe(takeUntilDestroyed()).subscribe(event => {
      if (event.key !== 'Escape' || event.defaultPrevented || !this.ref?.disableClose ||
          event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
      event.preventDefault();
      this.close.emit();
    });
  }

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
