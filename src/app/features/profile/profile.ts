import { ActionButton } from '../../shared/action-button/action-button';
import { Component, ElementRef, computed, inject, signal, viewChild } from '@angular/core';
import { RouterLink } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatSelectModule } from '@angular/material/select';
import { Preferences } from '../../core/preferences';
import { MatInputModule } from '@angular/material/input';
import { finalize } from 'rxjs';
import { Api, Session, User, apiError } from '../../core/api';
import { delta } from '../../shared/data/delta';
import { Icon } from '../../shared/icon/icon';

@Component({
  imports: [ActionButton, FormsModule, MatButtonModule, MatFormFieldModule, MatInputModule, MatSelectModule, RouterLink, Icon],
  templateUrl: './profile.html',
  styleUrl: './profile.css',
})
export class Profile {
  private readonly session = inject(Session);
  private readonly api = inject(Api);
  readonly preferences = inject(Preferences);
  private readonly preview = viewChild.required<ElementRef<HTMLCanvasElement>>('preview');
  private image: HTMLImageElement | null = null;
  private avatarChanged = false;
  drag: { clientX: number; clientY: number; x: number; y: number } | null = null;
  protected readonly user = this.session.user()!;
  protected readonly hasPassword = () => this.session.user()?.hasPassword ?? false;
  protected readonly canEditLevel = this.session.canManageGlobal;
  protected readonly roles = computed(() => this.session.isSuperadmin()
    ? ['member', 'admin', 'superadmin'] as const
    : ['member', 'admin'] as const);
  readonly avatar = signal(this.user.avatar ?? null);
  readonly message = signal('');
  readonly busy = signal(false);
  readonly loading = signal(false);
  readonly editing = signal(false);
  protected displayName = this.user.displayName ?? '';
  protected email = this.user.email ?? '';
  protected details = {
    firstName: this.user.firstName ?? '',
    lastName: this.user.lastName ?? '',
    birthDate: this.user.birthDate ?? '',
    address: this.user.address ?? '',
    province: this.user.province ?? '',
    phone: this.user.phone ?? '',
    website: this.user.website ?? '',
    steamId: this.user.steamId ?? '',
    description: this.user.description ?? '',
  };
  private baseline = { displayName: this.displayName, email: this.email, ...this.details };
  protected level = this.user.globalRole;
  protected currentPassword = '';
  protected password = '';
  protected passwordConfirmation = '';
  zoom = 1;
  x = .5;
  y = .5;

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
    const update = {
      ...delta(this.baseline, { displayName: this.displayName, email: this.email, ...this.details }),
      ...((this.avatarChanged || this.editing()) && avatar !== (this.session.user()?.avatar ?? null) ? { avatar } : {}),
      ...(this.password ? { password: this.password, ...(this.session.user()?.hasPassword ? { currentPassword: this.currentPassword } : {}) } : {}),
      ...(this.canEditLevel() && this.level !== this.session.user()?.globalRole ? { globalRole: this.level } : {}),
    };
    if (!Object.keys(update).length) return;
    this.busy.set(true);
    this.message.set('');
    this.api.send<User>('PATCH', 'users/' + encodeURIComponent(this.session.user()!.id), update)
      .pipe(finalize(() => this.busy.set(false))).subscribe({
        next: user => {
          this.session.user.update(current => ({ ...current, ...user }));
          this.baseline = { displayName: this.displayName, email: this.email, ...this.details };
          this.avatar.set(user.avatar ?? null);
          this.avatarChanged = false;
          this.currentPassword = this.password = this.passwordConfirmation = '';
          this.editing.set(false);
          this.message.set('Perfil guardado.');
        },
        error: error => this.message.set(apiError(error)),
      });
  }
}
