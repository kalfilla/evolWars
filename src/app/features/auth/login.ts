import { Feedback } from '../../shared/feedback/feedback';
import { PageHeading } from '../../shared/page-heading/page-heading';
import { Icon } from '../../shared/icon/icon';
import { Component, ElementRef, OnInit, inject, signal, viewChild } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { HttpClient } from '@angular/common/http';
import { finalize } from 'rxjs';
import { Session, apiError } from '../../core/api';
import { Appearance } from '../../core/appearance';

/** Shape returned by the Google Identity sign-in button. */
interface GoogleIdentity {
  initialize(options: { client_id: string; callback: (data: { credential: string }) => void }): void;
  renderButton(element: HTMLElement, options: { text: string; locale: string }): void;
}

@Component({
  imports: [Feedback, PageHeading, Icon, FormsModule, RouterLink, MatButtonModule, MatCheckboxModule, MatFormFieldModule, MatInputModule],
  templateUrl: './login.html',
  styleUrl: './login.css',
})
/** Owns password and Google sign-in flows, including restoration of a requested destination. */
export class Login implements OnInit {
  private readonly session = inject(Session);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);
  private readonly http = inject(HttpClient);
  private readonly appearance = inject(Appearance);
  private readonly googleButton = viewChild<ElementRef<HTMLElement>>('googleButton');
  readonly busy = signal(false);
  readonly logoUrl = signal('/assets/branding/logo_portada.png');
  readonly error = signal('');
  readonly googleStatus = signal('');
  readonly expiredNotice = this.route.snapshot.queryParamMap.has('caducada');
  username = '';
  password = '';
  remember = false;

  ngOnInit() {
    this.appearance.logo().subscribe({ next: logo => this.logoUrl.set(logo.url) });
    this.http.get<{ googleClientId: string }>('/config.json').subscribe({
      next: config => {
        if (!config.googleClientId) {
          this.googleStatus.set('El acceso con Google no está configurado.');
          return;
        }
        const render = () => {
          const element = this.googleButton()?.nativeElement;
          if (!element) return;
          const identity = (window as Window & { google?: { accounts: { id: GoogleIdentity } } }).google?.accounts.id;
          identity?.initialize({
            client_id: config.googleClientId,
            callback: data => this.signIn('google', { idToken: data.credential }),
          });
          identity?.renderButton(element, { text: 'signin_with', locale: 'es' });
        };
        if ((window as Window & { google?: unknown }).google) {
          render();
          return;
        }
        const script = document.createElement('script');
        script.src = 'https://accounts.google.com/gsi/client';
        script.async = true;
        script.onload = render;
        script.onerror = () => this.googleStatus.set('No se ha podido cargar el acceso con Google.');
        document.head.append(script);
      },
      error: () => this.googleStatus.set('No se ha podido cargar la configuración de Google.'),
    });
  }

  login() {
    this.signIn('login', { username: this.username.trim(), password: this.password });
  }

  private signIn(method: 'login' | 'google', body: Record<string, unknown>) {
    if (this.busy()) return;
    this.busy.set(true);
    this.error.set('');
    this.session.login(method, body, this.remember).pipe(finalize(() => this.busy.set(false))).subscribe({
      next: () => {
        const redirect = this.route.snapshot.queryParamMap.get('volver');
        void this.router.navigateByUrl(redirect?.startsWith('/') && !redirect.startsWith('//') ? redirect : '/');
      },
      error: error => this.error.set(apiError(error)),
    });
  }
}
