import { Feedback } from '../../shared/feedback/feedback';
import { PageHeading } from '../../shared/page-heading/page-heading';
import { Component, inject, signal } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { Api, apiError } from '../../core/api';

/** Confirms an email address using the one-time token sent to that address. */
@Component({
  imports: [Feedback, PageHeading, RouterLink],
  templateUrl: './email-verification.html',
  styleUrl: './email-verification.css',
})
export class EmailVerificationPage {
  private readonly api = inject(Api);
  private readonly route = inject(ActivatedRoute);
  readonly busy = signal(false);
  readonly done = signal(false);
  readonly error = signal('');

  constructor() {
    const token = this.route.snapshot.queryParamMap.get('token');
    if (!token) {
      this.error.set('El enlace de verificación no contiene un token.');
      return;
    }
    this.busy.set(true);
    this.api.send('POST', 'auth/email-verification/confirm', { token }).subscribe({
      next: () => { this.done.set(true); this.busy.set(false); },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }
}
