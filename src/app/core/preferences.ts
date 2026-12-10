import { Injectable, computed, effect, inject, signal } from '@angular/core';
import { delta } from '../shared/data/delta';
import { Api, Session, User, UserSettings } from './api';

@Injectable({ providedIn: 'root' })
/** Applies display preferences globally and persists changes to the signed-in profile. */
export class Preferences {
  private readonly api = inject(Api);
  private readonly session = inject(Session);
  private readonly local = signal<UserSettings>({ theme: localStorage.getItem('ew.theme') === 'light' ? 'light' : 'dark' });
  readonly error = signal('');
  readonly theme = computed(() => this.session.user()?.settings?.theme ?? this.local().theme ?? 'dark');
  readonly density = computed(() => this.session.user()?.settings?.density ?? 'standard');
  readonly headerTextColor = computed(() => this.session.user()?.settings?.headerTextColor ?? 'yellow');

  constructor() {
    effect(() => {
      const theme = this.theme();
      document.documentElement.classList.toggle('evol-dark-theme', theme === 'dark');
      document.documentElement.classList.toggle('evol-light-theme', theme === 'light');
      document.documentElement.dataset['density'] = this.density();
      const headerColors = { green: '#8be755', yellow: '#edab00', black: '#111111' };
      document.documentElement.style.setProperty('--header-text-color', headerColors[this.headerTextColor()]);
      localStorage.setItem('ew.theme', theme);
    });
  }

  update(settings: UserSettings) {
    this.error.set('');
    const user = this.session.user();
    if (!user) {
      this.local.update(current => ({ ...current, ...settings }));
      return;
    }
    const previous = user.settings;
    const changes = delta(previous ?? {}, settings);
    if (!Object.keys(changes).length) return;
    const updated = { ...previous, ...changes };
    this.session.user.set({ ...user, settings: updated });
    this.api.send<User>('PATCH', 'users/' + user.id, { settings: changes }).subscribe({
      error: () => {
        this.session.user.update(current => current?.settings === updated ? { ...current, settings: previous } : current);
        this.error.set('No se han podido guardar las preferencias.');
      },
    });
  }
}
