import { Component, computed, effect, inject, signal } from '@angular/core';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatMenuModule } from '@angular/material/menu';
import { Role, Session } from './api';

@Component({
  selector: 'ew-app',
  imports: [RouterOutlet, RouterLink, RouterLinkActive, MatButtonModule, MatMenuModule],
  template: `
    <header id="arriba">
      <div class="shell header">
        <a routerLink="/" aria-label="evolWARS, inicio"><img class="brand" src="/assets/evolwars.png" width="196" alt="evolWARS"></a>
        @if (session.user()) {
          <button matButton class="nav-toggle" (click)="navOpen.set(!navOpen())"
                  aria-controls="primary-nav" [attr.aria-expanded]="navOpen()">Menú</button>
          <nav id="primary-nav" aria-label="Navegación principal" [class.open]="navOpen()">
            @for (link of links; track link.path) {
              @if (!link.admin || session.canManageGlobal()) {
                <a [routerLink]="link.path" routerLinkActive="current" ariaCurrentWhenActive="page"
                   [routerLinkActiveOptions]="{ exact: link.path === '/' }" (click)="navOpen.set(false)">{{link.label}}</a>
              }
            }
          </nav>
        }
        <button matIconButton [matMenuTriggerFor]="account" aria-label="Menú de usuario">
          <img class="avatar" src="/assets/avatar.svg" width="34" height="34" alt="">
        </button>
        <mat-menu #account="matMenu">
          @if (session.user(); as user) {
            <div class="menu-user"><strong>{{user.displayName || user.username}}</strong><br>{{roleLabel()}}</div>
            <a mat-menu-item routerLink="/perfil">Editar perfil</a>
          }
          <button mat-menu-item (click)="toggleTheme()">Cambiar tema</button>
          @if (session.user()) { <button mat-menu-item (click)="session.logout()">Cerrar sesión</button> }
        </mat-menu>
      </div>
    </header>
    <main class="shell"><router-outlet /></main>
    <footer>
      <a href="#arriba">Volver arriba</a>
      <p>Organizador de Wars · <a routerLink="/">evolWARS</a> · Hr0d1C &amp; evol.Team</p>
      <img class="chicken" src="/assets/pollo.gif" width="85" height="85" alt="Pollo bailando">
    </footer>
  `,
})
export class App {
  readonly session = inject(Session);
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
  readonly links = [
    { path: '/', label: 'Inicio' }, { path: '/eventos', label: 'Eventos / Wars' },
    { path: '/usuarios', label: 'Usuarios' }, { path: '/equipos', label: 'Equipos' },
    { path: '/escuadras', label: 'Escuadras' }, { path: '/estadisticas', label: 'Estadísticas' },
    { path: '/avisos', label: 'Avisos' }, { path: '/maestros', label: 'Maestros', admin: true },
  ];
  private readonly theme = signal(localStorage.getItem('ew.theme') === 'light' ? 'light' : 'dark');
  constructor() {
    effect(() => {
      const theme = this.theme();
      document.documentElement.classList.toggle('evol-dark-theme', theme === 'dark');
      document.documentElement.classList.toggle('evol-light-theme', theme === 'light');
      localStorage.setItem('ew.theme', theme);
    });
  }
  toggleTheme() { this.theme.update(theme => theme === 'dark' ? 'light' : 'dark'); }
}
