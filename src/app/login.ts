import { Component, ElementRef, OnInit, inject, signal, viewChild } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { HttpClient } from '@angular/common/http';
import { finalize } from 'rxjs';
import { Session, apiError } from './api';

interface GoogleIdentity {
  initialize(options: { client_id: string; callback: (data: { credential: string }) => void }): void;
  renderButton(element: HTMLElement, options: { text: string; locale: string }): void;
}

@Component({
  imports: [FormsModule, MatButtonModule, MatCheckboxModule, MatFormFieldModule, MatInputModule],
  template: `
    <section class="panel login">
      <h1>Iniciar sesión</h1>
      <form class="stack" (ngSubmit)="login()">
        <mat-form-field><mat-label>Usuario</mat-label><input matInput name="username" [(ngModel)]="username" autocomplete="username" required></mat-form-field>
        <mat-form-field><mat-label>Contraseña</mat-label><input matInput type="password" name="password" [(ngModel)]="password" autocomplete="current-password" required></mat-form-field>
        <mat-checkbox name="remember" [(ngModel)]="remember">Recordar sesión</mat-checkbox>
        <button matButton="filled" [disabled]="busy() || !username.trim() || !password">Entrar</button>
        @if (error()) { <p class="error" role="alert">{{error()}}</p> }
      </form>
      <div #googleButton class="google-button"></div>
      @if (googleStatus()) { <p class="muted">{{googleStatus()}}</p> }
    </section>
  `,
})
export class Login implements OnInit {
  private readonly session = inject(Session);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);
  private readonly http = inject(HttpClient);
  private readonly googleButton = viewChild<ElementRef<HTMLElement>>('googleButton');
  readonly busy = signal(false);
  readonly error = signal('');
  readonly googleStatus = signal('');
  username = '';
  password = '';
  remember = false;

  ngOnInit() {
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
