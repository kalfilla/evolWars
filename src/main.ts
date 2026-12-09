import { DateAdapter, MAT_DATE_LOCALE, provideNativeDateAdapter } from '@angular/material/core';
import { MatDatepickerIntl } from '@angular/material/datepicker';
import { LOCALE_ID, inject } from '@angular/core';
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { bootstrapApplication } from '@angular/platform-browser';
import { CanActivateFn, Router, Routes, provideRouter, withInMemoryScrolling } from '@angular/router';
import { map } from 'rxjs';
import { App } from './app/app';
import { Session, bearer } from './app/api';
import { MondayDateAdapter } from './app/dates';

const loggedIn: CanActivateFn = (_route, state) => {
  const router = inject(Router);
  return inject(Session).restore().pipe(map(valid =>
    valid || router.createUrlTree(['/login'], { queryParams: { volver: state.url } })));
};
const globalAdmin: CanActivateFn = () => {
  const session = inject(Session);
  const router = inject(Router);
  return session.canManageGlobal() || router.createUrlTree(['/']);
};
const management = (path: string, title: string, resource: string) => ({
  path, data: { title, resource }, canActivate: [loggedIn],
  loadComponent: () => import('./app/management').then(module => module.Management),
});
const dashboard = () => import('./app/dashboard').then(module => module.Dashboard);

const routes: Routes = [
  { path: 'login', loadComponent: () => import('./app/login').then(module => module.Login) },
  { path: '', pathMatch: 'full', canActivate: [loggedIn], data: { home: true }, loadComponent: dashboard },
  { path: 'eventos', canActivate: [loggedIn], loadComponent: dashboard },
  management('usuarios', 'Usuarios', 'users'),
  management('equipos', 'Equipos', 'teams'),
  management('escuadras', 'Escuadras', 'squads'),
  management('avisos', 'Avisos', 'announcements'),
  { path: 'maestros', canActivate: [loggedIn, globalAdmin], loadComponent: () => import('./app/masters').then(module => module.Masters) },
  { path: 'estadisticas', canActivate: [loggedIn], loadComponent: () => import('./app/stats').then(module => module.Stats) },
  { path: 'perfil', canActivate: [loggedIn], loadComponent: () => import('./app/management').then(module => module.Profile) },
  { path: '**', redirectTo: '' },
];

bootstrapApplication(App, {
  providers: [
    provideHttpClient(withInterceptors([bearer])),
    provideRouter(routes, withInMemoryScrolling({ scrollPositionRestoration: 'top', anchorScrolling: 'enabled' })),
    { provide: LOCALE_ID, useValue: 'es-ES' },
    { provide: MAT_DATE_LOCALE, useValue: 'es-ES' },
    provideNativeDateAdapter(),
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
