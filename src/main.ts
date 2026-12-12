import { DateAdapter, MAT_DATE_LOCALE, provideNativeDateAdapter } from '@angular/material/core';
import { MAT_FORM_FIELD_DEFAULT_OPTIONS } from '@angular/material/form-field';
import { MatDatepickerIntl } from '@angular/material/datepicker';
import { LOCALE_ID, inject } from '@angular/core';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { bootstrapApplication } from '@angular/platform-browser';
import { CanActivateFn, Router, Routes, provideRouter, withInMemoryScrolling } from '@angular/router';
import { map } from 'rxjs';
import { App } from './app/core/app';
import { Session, bearer } from './app/core/api';
import { MondayDateAdapter } from './app/shared/date-time/date-utils';

registerLocaleData(localeEs);

const loggedIn: CanActivateFn = (_route, state) => {
  const router = inject(Router);
  return inject(Session).restore().pipe(map(valid =>
    valid || router.createUrlTree(['/login'], { queryParams: { volver: state.url } })));
};
const superadmin: CanActivateFn = (_route, state) => {
  const session = inject(Session);
  const router = inject(Router);
  return session.restore().pipe(map(valid => {
    if (!valid) return router.createUrlTree(['/login'], { queryParams: { volver: state.url } });
    return session.isSuperadmin() || router.createUrlTree(['/']);
  }));
};
const globalAdmin: CanActivateFn = (_route, state) => {
  const session = inject(Session);
  const router = inject(Router);
  return session.restore().pipe(map(valid => {
    if (!valid) return router.createUrlTree(['/login'], { queryParams: { volver: state.url } });
    return session.canManageGlobal() || router.createUrlTree(['/']);
  }));
};
const management = (path: string, title: string, resource: string) => ({
  path, data: { title, resource }, canActivate: [loggedIn],
  loadComponent: () => import('./app/features/administration/management').then(module => module.Management),
});
const dashboard = () => import('./app/features/events/dashboard').then(module => module.Dashboard);

const routes: Routes = [
  { path: 'login', loadComponent: () => import('./app/features/auth/login').then(module => module.Login) },
  { path: 'forgot-password', loadComponent: () => import('./app/features/auth/password-reset').then(module => module.PasswordResetPage) },
  { path: 'reset-password', loadComponent: () => import('./app/features/auth/password-reset').then(module => module.PasswordResetPage) },
  { path: 'verify-email', loadComponent: () => import('./app/features/auth/email-verification').then(module => module.EmailVerificationPage) },
  { path: '', pathMatch: 'full', canActivate: [loggedIn], data: { home: true }, loadComponent: dashboard },
  { path: 'events', canActivate: [loggedIn], loadComponent: dashboard },
  { path: 'events/:id/:slug/:mode', canActivate: [loggedIn], loadComponent: dashboard },
  management('users', 'Usuarios', 'users'),
  management('users/:id/:slug/:mode', 'Usuarios', 'users'),
  management('teams', 'Teams', 'teams'),
  management('teams/:id/:slug/:mode', 'Teams', 'teams'),
  { ...management('squads', 'Squads', 'squads'), canActivate: [superadmin] },
  { ...management('squads/:id/:slug/:mode', 'Squads', 'squads'), canActivate: [superadmin] },
  management('announcements', 'Avisos', 'announcements'),
  management('announcements/:id/:slug/:mode', 'Avisos', 'announcements'),
  { path: 'masters', canActivate: [superadmin], loadComponent: () => import('./app/features/masters/masters').then(module => module.Masters) },
  { path: 'stats', canActivate: [loggedIn], loadComponent: () => import('./app/features/evol-stats/evol-stats').then(module => module.Stats) },
  { path: 'profile', canActivate: [loggedIn], loadComponent: () => import('./app/features/profile/profile').then(module => module.Profile) },
  { path: 'appearance', canActivate: [globalAdmin], loadComponent: () => import('./app/features/appearance/appearance-admin').then(module => module.AppearanceAdmin) },
  { ...management('teams/:teamId/squads', 'Squads', 'squads'), canActivate: [loggedIn] },
  { ...management('teams/:teamId/squads/:id/:slug/:mode', 'Squads', 'squads'), canActivate: [loggedIn] },
  { path: 'eventos', redirectTo: 'events' },
  { path: 'usuarios', redirectTo: 'users' },
  { path: 'equipos', redirectTo: 'teams' },
  { path: 'escuadras', redirectTo: 'squads' },
  { path: 'estadisticas', redirectTo: 'stats' },
  { path: 'avisos', redirectTo: 'announcements' },
  { path: 'maestros', redirectTo: 'masters' },
  { path: 'perfil', redirectTo: 'profile' },
  { path: '**', redirectTo: '' },
];

bootstrapApplication(App, {
  providers: [
    provideHttpClient(withInterceptors([bearer])),
    // Keep the viewport steady for dialog query-param changes; list pagination owns its own scroll behavior.
    provideRouter(routes, withInMemoryScrolling({ scrollPositionRestoration: 'disabled', anchorScrolling: 'enabled' })),
    { provide: LOCALE_ID, useValue: 'es-ES' },
    { provide: MAT_DATE_LOCALE, useValue: 'es-ES' },
    provideNativeDateAdapter(),
    { provide: MAT_FORM_FIELD_DEFAULT_OPTIONS, useValue: { appearance: 'outline', subscriptSizing: 'dynamic' } },
    { provide: DateAdapter, useClass: MondayDateAdapter },
    { provide: MatDatepickerIntl, useFactory: () => Object.assign(new MatDatepickerIntl(), {
      calendarLabel: 'Calendario', openCalendarLabel: 'Abrir calendario', closeCalendarLabel: 'Cerrar calendario',
      prevMonthLabel: 'Mes anterior', nextMonthLabel: 'Mes siguiente',
      prevYearLabel: 'Año anterior', nextYearLabel: 'Año siguiente',
      prevMultiYearLabel: 'Periodo anterior', nextMultiYearLabel: 'Periodo siguiente',
      switchToMonthViewLabel: 'Elegir fecha', switchToMultiYearViewLabel: 'Elegir mes y año',
    }) },
  ],
}).catch(error => console.error(error));
