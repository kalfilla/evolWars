import { Feedback } from '../../shared/feedback/feedback';
import { Icon } from '../../shared/icon/icon';
import { Dialog } from '../../shared/dialog/dialog';
import { Component, computed, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { finalize } from 'rxjs';
import { Api, apiError } from '../../core/api';

@Component({
  imports: [Feedback, Icon, Dialog, MatDialogModule, MatButtonModule, MatFormFieldModule, MatInputModule],
  templateUrl: './calendar-subscription.html',
  styleUrl: './calendar-subscription.css',
})
/** Shows the authenticated calendar feed URL and subscription instructions. */
export class CalendarSubscription {
  readonly url = signal('');
  readonly error = signal('');
  readonly copied = signal('');
  readonly webcal = computed(() => this.url().replace(/^https?:/, 'webcal:'));

  constructor() {
    this.url.set(sessionStorage.getItem('ew.calendar-url') || '');
  }

  private readonly api = inject(Api);
  private readonly ref = inject(MatDialogRef<CalendarSubscription>);
  readonly generating = signal(false);
  close() { this.ref.close(); }

  generate() {
    this.generating.set(true);
    this.error.set('');
    this.api.send<{ url: string }>('POST', 'calendar/token', {})
      .pipe(finalize(() => this.generating.set(false))).subscribe({
      next: data => {
        try {
          const url = new URL(data.url, location.origin);
          if (!['http:', 'https:'].includes(url.protocol)) throw new Error();
          this.url.set(url.href);
          sessionStorage.setItem('ew.calendar-url', url.href);
        } catch { this.error.set('La API no ha devuelto una URL de suscripción válida.'); }
      },
      error: error => this.error.set(apiError(error)),
    });
  }

  async copy() {
    try {
      await navigator.clipboard.writeText(this.url());
      this.copied.set('URL copiada.');
    } catch { this.copied.set('Selecciona y copia la URL manualmente.'); }
  }
}
