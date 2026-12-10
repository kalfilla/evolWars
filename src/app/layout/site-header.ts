import { Component, DestroyRef, computed, effect, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { RouterLink, RouterLinkActive } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatMenuModule } from '@angular/material/menu';
import { Role, Session } from '../core/api';
import { Preferences } from '../core/preferences';
import { Icon, IconName } from '../shared/icon/icon';
import { ActionButton } from '../shared/action-button/action-button';
import { Appearance } from '../core/appearance';
import { AppearanceAsset } from '../core/api';
import { auditTime, fromEvent } from 'rxjs';

@Component({
  selector: 'ew-site-header',
  imports: [RouterLink, RouterLinkActive, MatButtonModule, MatMenuModule, Icon, ActionButton],
  templateUrl: './site-header.html',
  styleUrl: './site-header.css',
})
/** Renders navigation and applies the signed-in user's header and theme controls. */
export class SiteHeader {
  readonly session = inject(Session);
  private readonly preferences = inject(Preferences);
  private readonly appearance = inject(Appearance);
  private readonly destroy = inject(DestroyRef);
  readonly backgrounds = signal<AppearanceAsset[]>([]);
  private loadedBackgrounds = false;
  readonly backgroundImage = computed(() => {
    const id = this.session.user()?.settings?.headerBackgroundId;
    const url = this.backgrounds().find(asset => asset.id === id)?.url;
    return url ? `url("${url}")` : null;
  });
  readonly roleLabel = computed(() => {
    const user = this.session.user();
    const labels: Record<Role, string> = {
      member: 'Miembro', 'war-arranger': 'Organizador', admin: 'Administrador',
      owner: 'Propietario', superadmin: 'Superadministrador',
    };
    if (!user) return '';
    if (user.globalRole !== 'member') return labels[user.globalRole];
    const scoped = new Set(user.memberships?.map(membership => labels[membership.role]));
    return [...scoped].join(' · ') || labels.member;
  });
  readonly navOpen = signal(false);
  readonly compact = signal(false);
  readonly links: { path: string; label: string; icon: IconName }[] = [
    { path: '/', label: 'Inicio', icon: 'home' },
    { path: '/events', label: 'Eventos', icon: 'events' },
    { path: '/users', label: 'Usuarios', icon: 'users' },
    { path: '/teams', label: 'Teams', icon: 'teams' },
    { path: '/stats', label: 'evolStats', icon: 'stats' },
    { path: '/announcements', label: 'Avisos', icon: 'notices' },
  ];
  readonly theme = this.preferences.theme;
  readonly themeLabel = computed(() => this.theme() === 'dark' ? 'Activar tema claro' : 'Activar tema oscuro');

  constructor() {
    fromEvent(window, 'scroll', { passive: true }).pipe(auditTime(40), takeUntilDestroyed(this.destroy))
      .subscribe(() => this.compact.set(window.scrollY > 24));
    effect(() => {
      if (!this.session.user() || this.loadedBackgrounds) return;
      this.loadedBackgrounds = true;
      this.appearance.assets('background').subscribe({ next: assets => this.backgrounds.set(assets) });
    });
  }

  toggleTheme() {
    this.preferences.update({ theme: this.theme() === 'dark' ? 'light' : 'dark' });
  }
}
