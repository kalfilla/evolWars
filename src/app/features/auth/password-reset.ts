import { Feedback } from '../../shared/feedback/feedback';
import { PageHeading } from '../../shared/page-heading/page-heading';
import { MatButtonModule } from '@angular/material/button';
import { Icon } from '../../shared/icon/icon';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { Api, apiError } from '../../core/api';
import { Appearance } from '../../core/appearance';

@Component({
  imports: [Feedback, PageHeading, Icon, MatButtonModule, FormsModule, RouterLink, MatFormFieldModule, MatInputModule],
  templateUrl: './password-reset.html',
  styleUrl: './password-reset.css',
})
/** Handles password recovery requests and token-based password changes. */
export class PasswordResetPage {
  private readonly api = inject(Api);
  private readonly route = inject(ActivatedRoute);
  private readonly appearance = inject(Appearance);
  readonly logoUrl = signal('/assets/branding/logo_portada.png');
  readonly token = this.route.snapshot.queryParamMap.get('token') ?? '';
  readonly busy = signal(false);
  readonly done = signal(false);
  readonly error = signal('');
  email = '';
  password = '';
  confirmation = '';

  constructor() { this.appearance.logo().subscribe({ next: logo => this.logoUrl.set(logo.url) }); }

  submit() {
    this.error.set('');
    if (this.token && this.password !== this.confirmation) {
      this.error.set('Las contraseñas no coinciden.');
      return;
    }
    if (this.password.length < 12 || this.password.length > 72) {
      if (this.token) this.error.set('La contraseña debe tener entre 12 y 72 caracteres.');
      else if (!this.email.trim()) this.error.set('Introduce tu correo electrónico.');
      if (!this.token && !this.email.trim()) return;
      if (this.token) return;
    }
    this.busy.set(true);
    const request = this.token
      ? this.api.send('POST', 'auth/password-reset/confirm', { token: this.token, password: this.password })
      : this.api.send('POST', 'auth/password-reset', { email: this.email.trim() });
    request.subscribe({
      next: () => { this.done.set(true); this.busy.set(false); },
      error: err => { this.error.set(apiError(err)); this.busy.set(false); },
    });
  }
}
