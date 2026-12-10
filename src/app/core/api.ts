import { HttpClient, HttpErrorResponse, HttpInterceptorFn, HttpParams } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, catchError, finalize, fromEvent, map, of, shareReplay, switchMap, tap, throwError } from 'rxjs';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { DestroyRef } from '@angular/core';

export type Id = string | number;
export type Role = 'member' | 'war-arranger' | 'admin' | 'owner' | 'superadmin';
/** A user's role assignment within an optional Team or Squad scope. */
export interface Membership { teamId?: Id | null; squadId?: Id | null; role: Role }
export interface UserSettings {
  theme?: 'light' | 'dark';
  density?: 'compact' | 'standard' | 'comfortable';
  eventsView?: 'list' | 'calendar';
  headerBackgroundId?: number | null;
  headerTextColor?: 'green' | 'yellow' | 'black';
}
export interface AppearanceAsset { id: number; kind: 'background' | 'logo'; name: string; url: string; active: boolean }
export interface User {
  id: Id;
  username: string;
  globalRole: Role;
  active?: boolean;
  displayName?: string;
  email?: string;
  emailVerified?: boolean;
  memberships?: Membership[];
  avatar?: string | null;
  firstName?: string | null;
  lastName?: string | null;
  secondSurname?: string | null;
  birthDate?: string | null;
  address?: string | null;
  province?: string | null;
  countryId?: number | null;
  provinceId?: number | null;
  localityId?: number | null;
  postalCode?: string | null;
  countryName?: string | null;
  provinceName?: string | null;
  localityName?: string | null;
  gameAccounts?: GameAccount[];
  phone?: string | null;
  website?: string | null;
  steamId?: string | null;
  description?: string | null;
  hasPassword?: boolean;
  settings?: UserSettings;
}
export interface GameAccount {
  gameId: number;
  gameName?: string;
  firstLabel: string;
  firstValue?: string | null;
  secondLabel: string;
  secondValue?: string | null;
  thirdLabel?: string | null;
  thirdValue?: string | null;
}
interface Credentials { accessToken: string; refreshToken?: string; expiresIn?: number; user: User }
export interface Page<T> { items: T[]; page: number; limit: number; total: number; pages: number }

@Injectable({ providedIn: 'root' })
/** Typed HTTP client for the Symfony API, including shared pagination and download helpers. */
export class Api {
  private readonly http = inject(HttpClient);

  get<T>(path: string, query: Record<string, string | number> = {}) {
    return this.http.get<T>('/api/' + path, { params: new HttpParams({ fromObject: query }) });
  }

  list<T>(path: string, query: Record<string, string | number> = {}) {
    // The API defaults to CIAI; the SPA deliberately never sends a ciai parameter.
    return this.get<Page<T> | T[]>(path, query).pipe(
      map(data => Array.isArray(data) ? {
        items: data, page: 1, limit: data.length || 10, total: data.length, pages: data.length ? 1 : 0,
      } : data),
    );
  }

  send<T>(method: 'POST' | 'PATCH' | 'PUT' | 'DELETE', path: string, body?: unknown,
          query: Record<string, string> = {}) {
    return this.http.request<T>(method, '/api/' + path, { body, params: query });
  }

  all<T>(path: string, query: Record<string, string | number> = {}): Observable<T[]> {
    const load = (page: number, items: T[]): Observable<T[]> =>
      this.list<T>(path, { ...query, page, limit: 100 }).pipe(switchMap(result => {
        const combined = [...items, ...result.items];
        return result.items.length && combined.length < result.total ? load(page + 1, combined) : of(combined);
      }));
    return load(1, []);
  }

  download(path: string) {
    return this.http.get('/api/' + path, { responseType: 'blob' });
  }
}

@Injectable({ providedIn: 'root' })
/** Restores and maintains the current authenticated user and token lifecycle. */
export class Session {
  private readonly api = inject(Api);
  private readonly router = inject(Router);
  private readonly destroy = inject(DestroyRef);
  readonly token = signal(sessionStorage.getItem('ew.access'));
  readonly user = signal<User | null>(null);
  readonly isSuperadmin = computed(() => this.user()?.globalRole === 'superadmin');
  readonly canManageGlobal = computed(() => ['admin', 'superadmin'].includes(this.user()?.globalRole ?? ''));
  private refreshToken = localStorage.getItem('ew.refresh');
  private renewing?: Observable<Credentials>;
  private revision = 0;
  private lifecycleTimer?: ReturnType<typeof setTimeout>;
  private expirationTime = 0;

  constructor() {
    fromEvent(document, 'visibilitychange').pipe(takeUntilDestroyed(this.destroy))
      .subscribe(() => this.refreshWhenVisible());
  }

  private accept(data: Credentials, remember: boolean) {
    sessionStorage.setItem('ew.access', data.accessToken);
    this.token.set(data.accessToken);
    this.user.set(data.user);
    this.refreshToken = data.refreshToken ?? null;
    if (remember && this.refreshToken) localStorage.setItem('ew.refresh', this.refreshToken);
    else localStorage.removeItem('ew.refresh');
    this.scheduleLifecycle(data.expiresIn ?? 900);
  }

  login(method: 'login' | 'google', body: Record<string, unknown>, remember: boolean) {
    return this.api.send<Credentials>('POST', 'auth/' + method, { ...body, remember })
      .pipe(tap(data => {
        this.revision++;
        if (this.user()?.id !== data.user.id) sessionStorage.removeItem('ew.calendar-url');
        this.accept(data, remember);
      }));
  }

  renew() {
    if (this.renewing) return this.renewing;
    const token = this.refreshToken ?? localStorage.getItem('ew.refresh');
    if (!token) return throwError(() => new Error('Sesión caducada.'));
    const revision = this.revision;
    const remember = localStorage.getItem('ew.refresh') !== null;
    this.renewing = this.api.send<Credentials>('POST', 'auth/refresh', { refreshToken: token }).pipe(
      tap(data => {
        if (revision !== this.revision) throw new Error('La sesión ha cambiado.');
        this.accept({ ...data, refreshToken: data.refreshToken ?? token }, remember);
      }),
      finalize(() => { this.renewing = undefined; }),
      shareReplay(1),
    );
    return this.renewing;
  }

  restore() {
    if (this.user()) return of(true);
    if (!this.token() && !this.refreshToken) return of(false);
    const profile: Observable<unknown> = this.token() ? this.loadUser() : this.renew();
    return profile.pipe(map(() => true), catchError((error: unknown) => {
      if (error instanceof HttpErrorResponse && error.status === 401 && this.refreshToken) {
        return this.renew().pipe(map(() => true), catchError(() => { this.expire(); return of(false); }));
      }
      if (error instanceof HttpErrorResponse && error.status === 401) this.clear();
      return of(false);
    }));
  }

  loadUser() {
    return this.api.get<User>('auth/me').pipe(tap(user => {
      this.user.set(user);
      this.scheduleLifecycle(900);
    }));
  }

  clear() {
    this.clearLifecycle();
    this.revision++;
    this.refreshToken = null;
    this.token.set(null);
    this.user.set(null);
    sessionStorage.removeItem('ew.access');
    sessionStorage.removeItem('ew.calendar-url');
    localStorage.removeItem('ew.refresh');
  }

  logout() {
    const refreshToken = this.refreshToken;
    this.clear();
    if (refreshToken) this.api.send('POST', 'auth/logout', { refreshToken }).subscribe({ error: () => {} });
    void this.router.navigateByUrl('/login');
  }

  expire() {
    const returnUrl = this.router.url;
    this.clear();
    void this.router.navigate(['/login'], { queryParams: { caducada: '1', volver: returnUrl } });
  }

  private scheduleLifecycle(expiresIn: number): void {
    this.clearLifecycle();
    if (!this.user()) return;
    const expiry = this.jwtExpiry(this.token()) ?? Date.now() + expiresIn * 1000;
    this.expirationTime = expiry;
    const hasRememberedSession = localStorage.getItem('ew.refresh') !== null;
    const refreshAt = hasRememberedSession ? Math.max(Date.now() + 1000, expiry - 60_000) : expiry;
    this.lifecycleTimer = setTimeout(() => {
      if (hasRememberedSession) {
        this.renew().subscribe({ error: () => this.expire() });
      } else {
        this.expire();
      }
    }, Math.max(1000, refreshAt - Date.now()));
  }

  private refreshWhenVisible(): void {
    if (document.visibilityState !== 'visible' || !this.user() || !this.expirationTime) return;
    const remaining = this.expirationTime - Date.now();
    if (remaining > 60_000) return;
    if (localStorage.getItem('ew.refresh')) {
      this.renew().subscribe({ error: () => this.expire() });
      return;
    }
    if (remaining <= 0) this.expire();
  }

  private clearLifecycle(): void {
    if (this.lifecycleTimer) clearTimeout(this.lifecycleTimer);
    this.lifecycleTimer = undefined;
    this.expirationTime = 0;
  }

  private jwtExpiry(token: string | null): number | null {
    if (!token) return null;
    try {
      const payload = JSON.parse(atob(token.split('.')[1].replace(/-/g, '+').replace(/_/g, '/'))) as { exp?: number };
      return typeof payload.exp === 'number' ? payload.exp * 1000 : null;
    } catch { return null; }
  }

  canOrganize(squadId?: Id | null, teamId?: Id | null) {
    return this.canManageGlobal() || !!this.user()?.memberships?.some(membership =>
      (squadId != null && sameId(membership.squadId, squadId) &&
        ['war-arranger', 'admin', 'owner'].includes(membership.role)) ||
      (teamId != null && membership.squadId == null && sameId(membership.teamId, teamId) &&
        (squadId == null ? membership.role !== 'member' : ['admin', 'owner'].includes(membership.role))),
    );
  }

  ownsScope(squadId?: Id | null, teamId?: Id | null) {
    return !!this.user()?.memberships?.some(m => m.role === 'owner' && (sameId(m.squadId, squadId) || (m.squadId == null && sameId(m.teamId, teamId))));
  }

  mayOrganize() {
    return this.canManageGlobal() || !!this.user()?.memberships?.some(m => m.role !== 'member');
  }
}

export function sameId(a: Id | undefined | null, b: Id | undefined | null) {
  return a != null && b != null && String(a) === String(b);
}

export const bearer: HttpInterceptorFn = (request, next) => {
  if (!request.url.startsWith('/api/') || request.url === '/api/changelog' || /^\/api\/auth\/(login|google|refresh|logout)$/.test(request.url)) {
    return next(request);
  }

  const session = inject(Session);
  const token = session.token();
  const authenticated = (access: string) =>
    request.clone({ setHeaders: { Authorization: 'Bearer ' + access } });
  return next(token ? authenticated(token) : request).pipe(
    catchError((error: unknown) => {
      if (!(error instanceof HttpErrorResponse) || error.status !== 401) return throwError(() => error);
      const currentToken = session.token();
      const access = currentToken && currentToken !== token ? of(currentToken) :
        session.renew().pipe(map(data => data.accessToken), catchError(renewError => {
          if (!(renewError instanceof HttpErrorResponse) || [400, 401, 403].includes(renewError.status)) {
            session.expire();
          }
          return throwError(() => renewError);
        }));
      return access.pipe(switchMap(value => next(authenticated(value)).pipe(catchError(retryError => {
        if (retryError instanceof HttpErrorResponse && retryError.status === 401 && session.token() === value) {
          session.expire();
        }
        return throwError(() => retryError);
      }))));
    }),
  );
};

export function apiError(error: unknown): string {
  if (!(error instanceof HttpErrorResponse)) return 'No se ha podido completar la operación.';
  if (error.status === 403) return 'No tienes permiso para realizar esta acción.';
  if (error.status === 401) return 'La sesión no es válida o las credenciales son incorrectas.';
  if (error.status === 0 || error.status >= 500) return 'No se puede conectar con la API. Inténtalo de nuevo.';
  const detail = error.error?.detail ?? error.error?.message ?? error.error?.error;
  return typeof detail === 'string' ? detail : 'La API no ha podido completar la operación.';
}
