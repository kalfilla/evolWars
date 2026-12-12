import { Feedback } from '../../shared/feedback/feedback';
import { MatTabsModule } from '@angular/material/tabs';
import { DateField } from '../../shared/date-time/date-field/date-field';
import { PageHeading } from '../../shared/page-heading/page-heading';
import { Component, ElementRef, effect, inject, input, output, signal, viewChild } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { DestroyRef } from '@angular/core';
import { RouterLink } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatSelectModule } from '@angular/material/select';
import { Preferences } from '../../core/preferences';
import { MatInputModule } from '@angular/material/input';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { finalize } from 'rxjs';
import { Api, Id, Session, User, UserSettings, apiError } from '../../core/api';
import { delta } from '../../shared/data/delta';
import { Icon } from '../../shared/icon/icon';
import { Appearance } from '../../core/appearance';
import { AppearanceAsset } from '../../core/api';
import { CatalogEntry } from '../masters/catalog';

export interface ProfileContext {
  user: User;
  catalog: CatalogEntry[];
  backgrounds: AppearanceAsset[];
}

@Component({
  selector: 'ew-profile-editor',
  imports: [Feedback, DateField, MatTabsModule, PageHeading, FormsModule, MatButtonModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatCheckboxModule, RouterLink, Icon],
  templateUrl: './profile.html',
  styleUrl: './profile.css',
})
/** Edits account details, avatar, density, theme, and header appearance preferences. */
export class Profile {
  private readonly session = inject(Session);
  private readonly api = inject(Api);
  private readonly destroy = inject(DestroyRef);
  private readonly appearance = inject(Appearance);
  readonly preferences = inject(Preferences);
  private readonly preview = viewChild.required<ElementRef<HTMLCanvasElement>>('preview');
  private image: HTMLImageElement | null = null;
  private avatarChanged = false;
  drag: { clientX: number; clientY: number; x: number; y: number } | null = null;
  readonly userId = input<Id | null>(null);
  readonly adminMode = input(false);
  readonly embedded = input(false);
  readonly context = input<ProfileContext>();
  readonly saved = output<User>();
  protected user: User | null = this.session.user();
  protected readonly hasPassword = () => this.user?.hasPassword ?? false;
  readonly avatar = signal(this.user?.avatar ?? null);
  readonly message = signal('');
  readonly busy = signal(false);
  readonly loading = signal(false);
  readonly profileReady = signal(false);
  readonly editing = signal(false);
  readonly profileTab = signal<'profile' | 'style'>('profile');
  readonly backgrounds = signal<AppearanceAsset[]>([]);
  readonly catalogs = signal<CatalogEntry[]>([]);
  readonly selectedBackgroundId = signal<number | null>(this.user?.settings?.headerBackgroundId ?? null);
  protected displayName = this.user?.displayName ?? '';
  protected username = this.user?.username ?? '';
  protected email = this.user?.email ?? '';
  protected details = this.detailsFor(this.user);
  protected gameAccounts = [...(this.user?.gameAccounts ?? [])];
  protected globalRole = this.user?.globalRole ?? 'member';
  protected active = true;
  protected emailVerified = this.user?.emailVerified ?? false;
  protected settings: UserSettings = this.user?.settings ?? {};
  private baseline: Record<string, unknown> = this.profilePayload();
  protected currentPassword = '';
  protected password = '';
  protected passwordConfirmation = '';
  zoom = 1;
  x = .5;
  y = .5;

  constructor() {
    effect(() => {
      const adminMode = this.adminMode();
      const userId = this.userId();
      const context = this.context();
      if (context) {
        this.backgrounds.set(context.backgrounds);
        this.catalogs.set(context.catalog);
        this.loadUser(context.user);
        return;
      }
      this.appearance.assets('background').pipe(takeUntilDestroyed(this.destroy)).subscribe({ next: assets => this.backgrounds.set(assets) });
      this.api.all<CatalogEntry>('catalog').pipe(takeUntilDestroyed(this.destroy)).subscribe({ next: entries => this.catalogs.set(entries) });
      if (!adminMode) {
        this.profileReady.set(true);
        return;
      }
      if (userId != null) {
        this.profileReady.set(false);
        this.api.get<User>('users/' + encodeURIComponent(userId)).pipe(takeUntilDestroyed(this.destroy)).subscribe({
          next: user => this.loadUser(user),
          error: error => { this.message.set(apiError(error)); this.profileReady.set(true); },
        });
        return;
      }
      this.user = null;
      this.displayName = this.email = '';
      this.username = '';
      this.details = this.detailsFor(null);
      this.gameAccounts = [];
      this.settings = {};
      this.globalRole = 'member';
      this.active = true;
      this.emailVerified = false;
      this.avatar.set(null);
      this.selectedBackgroundId.set(null);
      this.baseline = {};
      this.profileReady.set(true);
    });
  }

  private detailsFor(user: User | null) {
    return {
      firstName: user?.firstName ?? '', lastName: user?.lastName ?? '', secondSurname: user?.secondSurname ?? '',
      birthDate: user?.birthDate ?? '', address: user?.address ?? '', province: user?.province ?? '',
      countryId: user?.countryId ?? null, provinceId: user?.provinceId ?? null, localityId: user?.localityId ?? null,
      postalCode: user?.postalCode ?? '', phone: user?.phone ?? '', website: user?.website ?? '',
      steamId: user?.steamId ?? '', description: user?.description ?? '',
    };
  }

  hasUnsavedChanges(): boolean {
    return this.profileReady() && (this.editing() || this.avatarChanged || !!this.password ||
      Object.keys(delta(this.baseline, this.profilePayload())).length > 0);
  }

  private profilePayload() {
    return {
      displayName: this.displayName, email: this.email, ...this.details,
      gameAccounts: this.gameAccounts.map(({ gameId, firstLabel, firstValue, secondLabel, secondValue, thirdLabel, thirdValue }) => ({
        gameId, firstLabel, firstValue: firstValue ?? null, secondLabel, secondValue: secondValue ?? null,
        thirdLabel: thirdLabel ?? null, thirdValue: thirdValue ?? null,
      })),
      ...(this.adminMode() ? { settings: this.settings } : {}),
      ...(this.adminMode() ? { username: this.username, globalRole: this.globalRole, active: this.active, emailVerified: this.emailVerified } : {}),
    };
  }

  private loadUser(user: User) {
    this.user = user;
    this.displayName = user.displayName ?? '';
    this.username = user.username;
    this.email = user.email ?? '';
    this.details = this.detailsFor(user);
    this.gameAccounts = [...(user.gameAccounts ?? [])];
    this.globalRole = user.globalRole;
    this.active = user.active ?? true;
    this.emailVerified = user.emailVerified ?? false;
    this.avatar.set(user.avatar ?? null);
    this.settings = user.settings ?? {};
    this.selectedBackgroundId.set(this.settings.headerBackgroundId ?? null);
    this.baseline = this.profilePayload();
    this.profileReady.set(true);
  }

  provinces() { return this.catalogs().filter(entry => entry.kind === 'province' && entry.parentId === this.details.countryId); }
  localities() { return this.catalogs().filter(entry => entry.kind === 'locality' && entry.parentId === this.details.provinceId); }
  games() { return this.catalogs().filter(entry => entry.kind === 'game'); }
  addGameAccount() { this.gameAccounts = [...this.gameAccounts, { gameId: 0, firstLabel: 'Cuenta', secondLabel: 'Identificador' }]; }
  removeGameAccount(index: number) { this.gameAccounts = this.gameAccounts.filter((_, itemIndex) => itemIndex !== index); }
  changeCountry(countryId: number | null) {
    this.details.countryId = countryId;
    this.details.provinceId = null;
    this.details.localityId = null;
    this.details.province = '';
  }
  changeProvince(provinceId: number | null) {
    this.details.provinceId = provinceId;
    this.details.localityId = null;
    this.details.province = this.provinces().find(entry => entry.id === provinceId)?.name ?? '';
  }

  userSetting<K extends keyof UserSettings>(key: K): UserSettings[K] {
    if (this.adminMode() && this.settings[key] !== undefined) return this.settings[key];
    if (this.adminMode()) {
      const defaults: Pick<UserSettings, 'theme' | 'density' | 'headerTextColor'> = { theme: 'dark', density: 'standard', headerTextColor: 'yellow' };
      const defaultValue = defaults[key as keyof typeof defaults];
      if (defaultValue !== undefined) return defaultValue as UserSettings[K];
    }
    const value = key === 'theme' ? this.preferences.theme()
      : key === 'density' ? this.preferences.density()
        : key === 'headerTextColor' ? this.preferences.headerTextColor()
          : key === 'headerBackgroundId' ? this.selectedBackgroundId() : undefined;
    return value as UserSettings[K];
  }

  setUserSetting<K extends keyof UserSettings>(key: K, value: UserSettings[K]) {
    if (this.adminMode()) {
      this.settings = { ...this.settings, [key]: value };
      if (key === 'headerBackgroundId') this.selectedBackgroundId.set(value as number | null);
      return;
    }
    this.preferences.update({ [key]: value });
  }

  setBackground(id: number | null) {
    this.selectedBackgroundId.set(id);
    this.setUserSetting('headerBackgroundId', id);
  }

  async choose(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (!file) return;
    if (file.size > 12 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type)) {
      this.message.set('Selecciona una imagen JPG, PNG, WebP o GIF de hasta 12 MB.');
      return;
    }

    this.loading.set(true);
    input.disabled = true;
    const url = URL.createObjectURL(file);
    try {
      const image = new Image();
      image.src = url;
      await image.decode();
      this.image = image;
      this.zoom = 1;
      this.x = this.y = .5;
      this.editing.set(true);
      this.message.set('');
      this.draw();
    } catch {
      this.message.set('No se ha podido abrir la imagen.');
    } finally {
      URL.revokeObjectURL(url);
      input.disabled = false;
      this.loading.set(false);
    }
  }

  draw() {
    const image = this.image;
    if (!image) return;
    const canvas = this.preview().nativeElement;
    const context = canvas.getContext('2d')!;
    const size = Math.min(image.naturalWidth, image.naturalHeight) / this.zoom;
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(image, (image.naturalWidth - size) * this.x, (image.naturalHeight - size) * this.y,
      size, size, 0, 0, canvas.width, canvas.height);
  }

  startDrag(event: PointerEvent) {
    if (!this.image || !event.isPrimary || event.button !== 0) return;
    this.preview().nativeElement.setPointerCapture(event.pointerId);
    this.drag = { clientX: event.clientX, clientY: event.clientY, x: this.x, y: this.y };
  }

  moveDrag(event: PointerEvent) {
    if (!this.drag || !this.image || !event.isPrimary) return;
    const rect = this.preview().nativeElement.getBoundingClientRect();
    const size = Math.min(this.image.naturalWidth, this.image.naturalHeight) / this.zoom;
    const clamp = (value: number) => Math.min(1, Math.max(0, value));
    const horizontal = this.image.naturalWidth - size;
    const vertical = this.image.naturalHeight - size;
    if (horizontal > 0) this.x = clamp(this.drag.x - (event.clientX - this.drag.clientX) * size / rect.width / horizontal);
    if (vertical > 0) this.y = clamp(this.drag.y - (event.clientY - this.drag.clientY) * size / rect.height / vertical);
    this.draw();
  }

  stopEditing() {
    this.image = null;
    this.editing.set(false);
  }

  clearAvatar() {
    this.image = null;
    this.avatarChanged = true;
    this.avatar.set(null);
    this.editing.set(false);
  }

  save() {
    if (this.password !== this.passwordConfirmation) {
      this.message.set('Las contraseñas nuevas deben coincidir.');
      return;
    }
    const avatar = this.editing() ? this.preview().nativeElement.toDataURL('image/jpeg', .88) : this.avatar();
    const update = this.adminMode() && this.userId() == null ? this.profilePayload() : delta(this.baseline, this.profilePayload());
    const currentAvatar = this.user?.avatar ?? null;
    const payload = {
      ...update,
      ...((this.avatarChanged || this.editing()) && avatar !== currentAvatar ? { avatar } : {}),
      ...(this.password ? { password: this.password, ...(this.user?.hasPassword && !this.adminMode() ? { currentPassword: this.currentPassword } : {}) } : {}),
    };
    if (!Object.keys(payload).length) return;
    this.busy.set(true);
    this.message.set('');
    const method = this.adminMode() && this.userId() == null ? 'POST' : 'PATCH';
    const targetId = this.userId();
    const path = this.adminMode() ? 'users' + (targetId == null ? '' : '/' + encodeURIComponent(targetId))
      : 'users/' + encodeURIComponent(this.session.user()!.id);
    this.api.send<User>(method, path, payload)
      .pipe(finalize(() => this.busy.set(false))).subscribe({
        next: user => {
          if (!this.adminMode()) this.session.user.update(current => ({ ...current, ...user }));
          this.loadUser(user);
          this.avatar.set(user.avatar ?? null);
          this.avatarChanged = false;
          this.currentPassword = this.password = this.passwordConfirmation = '';
          this.editing.set(false);
          this.message.set('Perfil guardado.');
          this.saved.emit(user);
        },
        error: error => this.message.set(apiError(error)),
      });
  }
}
