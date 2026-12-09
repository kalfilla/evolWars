import { Component, DestroyRef, effect, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute } from '@angular/router';
import { FormsModule, NgForm } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MAT_DIALOG_DATA, MatDialog, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { Observable, finalize, forkJoin } from 'rxjs';
import { Api, Id, Page, Role, Session, User, apiError, sameId } from './api';
import { DateLabel, parseInstant, utcInstant } from './dates';

type Resource = 'users' | 'teams' | 'squads' | 'announcements';
type Value = string | number | boolean | null;
interface RecordItem { id: Id; [key: string]: Value | undefined }
interface Field { key: string; label: string; required?: boolean; type?: 'text' | 'email' | 'long' | 'boolean' | 'number' | 'password' | 'datetime-local' | 'role' }
const name: Field = { key: 'name', label: 'Nombre', required: true };
const fields: Record<Resource, Field[]> = {
  users: [
    { key: 'username', label: 'Usuario', required: true },
    { key: 'displayName', label: 'Nombre visible' }, { key: 'email', label: 'Correo', type: 'email', required: true },
    { key: 'globalRole', label: 'Rol global', type: 'role' },
    { key: 'active', label: 'Activo', type: 'boolean' },
    { key: 'password', label: 'Nueva contraseña (mín. 12 caracteres)', type: 'password' },
    { key: 'googleSubject', label: 'Identificador de Google' },
  ],
  teams: [name],
  squads: [name, { key: 'teamId', label: 'Equipo (ID)', required: true, type: 'number' }],
  announcements: [
    { key: 'title', label: 'Título', required: true }, { key: 'body', label: 'Texto', type: 'long', required: true },
    { key: 'priority', label: 'Prioridad (0 a 2)', type: 'number' },
    { key: 'expiresAt', label: 'Caducidad', type: 'datetime-local' },
  ],
};
const controls = [FormsModule, MatButtonModule, MatFormFieldModule, MatInputModule, MatSelectModule];
const itemTitle = (item: RecordItem) => item['name'] || item['title'] || item['username'] || item.id;
const resourcePath = (resource: Resource, id: Id) => resource + '/' + encodeURIComponent(id);

@Component({
  imports: [...controls],
  template: `
    <div class="stack">
      <div class="row spread"><h1>{{title}}</h1>
        @if (session.canManageGlobal() || resource === 'squads' && session.user()?.memberships?.some(isTeamManager)) { <button matButton="filled" (click)="open()">Añadir</button> }
      </div>
      <section class="panel stack">
        <form class="row" (ngSubmit)="apply()">
          @if (resource !== 'announcements') {
            <mat-form-field><mat-label>{{resource === 'users' ? 'Usuario exacto' : 'Nombre exacto'}}</mat-label><input matInput name="search" [(ngModel)]="search"></mat-form-field>
          }
          @if (resource === 'squads') {
            <mat-form-field><mat-label>Equipo (ID)</mat-label><input matInput name="team" [(ngModel)]="team"></mat-form-field>
          }
          @if (resource === 'announcements') {
            <mat-form-field><mat-label>Estado</mat-label><mat-select name="active" [(ngModel)]="active">
              <mat-option value="">Todos</mat-option><mat-option value="true">Activos</mat-option><mat-option value="false">Inactivos</mat-option>
            </mat-select></mat-form-field>
          }
          <button matButton="outlined">Filtrar</button>
        </form>
        @if (result(); as result) {
          <div class="table-scroll" tabindex="0" role="region" [attr.aria-label]="title">
            <table><thead><tr><th>ID</th>@for (field of columns; track field.key) { <th>{{field.label}}</th> }<th>Acciones</th></tr></thead>
              <tbody>
                @for (item of result.items; track item.id) {
                  <tr>
                    <td>{{item.id}}</td>
                    @for (field of columns; track field.key) { <td>{{display(item[field.key])}}</td> }
                    <td><button matButton (click)="open(item)" [attr.aria-label]="'Ver ' + itemTitle(item)">Detalles</button></td>
                  </tr>
                } @empty { <tr><td class="empty" [attr.colspan]="columns.length + 2">No se han encontrado registros.</td></tr> }
              </tbody>
            </table>
          </div>
          <div class="row">
            <button matButton [disabled]="page() <= 1" (click)="move(-1)">Anterior</button>
            <span>Página {{page()}}</span>
            <button matButton [disabled]="page() * limit >= result.total" (click)="move(1)">Siguiente</button>
          </div>
        } @else if (error()) { <p class="error" role="alert">{{error()}}</p><button matButton (click)="apply()">Reintentar</button> }
        @else { <p role="status">Cargando registros…</p> }
      </section>
    </div>
  `,
})
export class Management {
  private readonly api = inject(Api);
  private readonly dialog = inject(MatDialog);
  private readonly route = inject(ActivatedRoute);
  readonly session = inject(Session);
  readonly resource = this.route.snapshot.data['resource'] as Resource;
  readonly title = this.route.snapshot.data['title'];
  readonly columns = fields[this.resource].filter(field =>
    !['password', 'googleSubject', 'expiresAt', 'body'].includes(field.key));
  readonly isTeamManager = (m: import('./api').Membership) => m.squadId == null && ['admin', 'owner'].includes(m.role);
  readonly itemTitle = itemTitle;
  readonly result = signal<Page<RecordItem> | null>(null);
  readonly error = signal('');
  readonly page = signal(1);
  readonly limit = 20;
  readonly filters = signal<Record<string, string>>({});
  search = '';
  team = '';
  active = '';

  constructor() {
    effect(onCleanup => {
      const query = { ...this.filters(), page: this.page(), limit: this.limit };
      this.result.set(null);
      this.error.set('');
      const request = this.api.list<RecordItem>(this.resource, query).subscribe({
        next: result => this.result.set(result),
        error: error => this.error.set(apiError(error)),
      });
      onCleanup(() => request.unsubscribe());
    });
  }

  apply() {
    this.page.set(1);
    this.filters.set({
      ...(this.search.trim() ? { [this.resource === 'users' ? 'username' : 'name']: this.search.trim() } : {}),
      ...(this.team.trim() ? { teamId: this.team.trim() } : {}),
      ...(this.active ? { active: this.active } : {}),
    });
  }

  move(delta: number) { this.page.update(page => page + delta); }

  display(value?: Value) {
    return typeof value === 'boolean' ? (value ? 'Sí' : 'No') : value ?? '—';
  }

  open(item?: RecordItem) {
    this.dialog.open(RecordDetail, {
      data: { resource: this.resource, item }, width: '680px', disableClose: true,
    }).afterClosed().subscribe(changed => { if (changed) this.filters.update(filters => ({ ...filters })); });
  }
}

interface Member { userId: Id; username: string; role: Role; state: string }
interface CurrentRead { userId: Id; username: string; seenAt: string }
interface ReadEntry { username: string; actor: string; action: string; occurredAt: string }

@Component({
  imports: [...controls, MatDialogModule, MatCheckboxModule, DateLabel],
  templateUrl: './record-detail.html',
})
export class RecordDetail {
  private readonly api = inject(Api);
  private readonly ref = inject(MatDialogRef<RecordDetail>);
  private readonly destroy = inject(DestroyRef);
  private readonly session = inject(Session);
  private readonly data = inject<{ resource: Resource; item?: RecordItem }>(MAT_DIALOG_DATA);
  readonly resource = this.data.resource;
  readonly columns = fields[this.resource];
  readonly item = signal(this.data.item);
  readonly itemTitle = itemTitle;
  readonly form = signal<Record<string, Value | undefined>>({});
  readonly members = signal<Member[] | null>(null);
  readonly history = signal<ReadEntry[] | null>(null);
  readonly reads = signal<CurrentRead[]>([]);
  readonly busy = signal(false);
  readonly error = signal('');
  readonly confirmDelete = signal(false);
  readonly membershipResource = this.resource === 'teams' || this.resource === 'squads';
  readonly roles: Role[] = this.resource === 'squads' ? ['member', 'war-arranger', 'admin', 'owner'] : ['member', 'admin', 'owner'];
  readonly global = this.session.canManageGlobal;
  private changed = false;
  memberId = '';
  memberRole: Role = 'member';

  constructor() {
    const item = this.item();
    if (!item) {
      if (this.resource === 'announcements') this.form.set({ priority: 0 });
      if (this.resource === 'users') this.form.set({ active: true, globalRole: 'member' });
      return;
    }
    this.run(this.api.get<RecordItem>(this.path()), detail => {
      this.item.set(detail);
      const values = { ...detail };
      if (this.resource === 'announcements' && typeof detail['expiresAt'] === 'string') {
        const date = parseInstant(detail['expiresAt']);
        values['expiresAt'] = new Date(+date - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
      }
      this.form.set(values);
      if (this.membershipResource) this.loadMembers();
    });
  }

  canEdit() {
    if (this.global()) return true;
    const item = this.item();
    if (!item) return this.resource === 'squads' && !!this.session.user()?.memberships?.some(m =>
      m.squadId == null && ['admin', 'owner'].includes(m.role));
    if (!this.membershipResource) return false;
    return !!this.session.user()?.memberships?.some(m =>
      ['admin', 'owner'].includes(m.role) && (
        m.squadId == null && sameId(m.teamId, this.resource === 'teams' ? item.id : item['teamId'] as Id) ||
        this.resource === 'squads' && sameId(m.squadId, item.id)
      ));
  }

  canDelete() {
    if (this.global()) return true;
    const item = this.item();
    return !!item && !!this.session.user()?.memberships?.some(m => m.role === 'owner' && (
      m.squadId == null && sameId(m.teamId, this.resource === 'teams' ? item.id : item['teamId'] as Id) ||
      this.resource === 'squads' && sameId(m.squadId, item.id)));
  }

  display(value?: Value) { return typeof value === 'boolean' ? (value ? 'Sí' : 'No') : value ?? '—'; }

  setValue(key: string, value: Value) { this.form.update(current => ({ ...current, [key]: value })); }

  save(form: NgForm) {
    if (form.invalid || !this.canEdit()) return;
    const payload = Object.fromEntries(this.columns.flatMap(field => {
      const current = this.form()[field.key];
      if (field.type === 'password' && !current || current === undefined ||
          this.resource === 'squads' && this.item() && field.key === 'teamId' ||
          this.item() && this.resource === 'users' && current === this.item()?.[field.key]) return [];
      if (field.type === 'datetime-local') return [[field.key, current ? utcInstant(new Date(String(current))) : null]];
      return [[field.key, field.key === 'googleSubject' ? current || null : current]];
    }));
    this.run(this.api.send(this.item() ? 'PATCH' : 'POST', this.path(), payload), () => this.ref.close(true));
  }

  remove() { this.run(this.api.send('DELETE', this.path()), () => this.ref.close(true)); }

  loadMembers() {
    this.run(this.api.all<Member>(this.path() + '/memberships'), items => this.members.set(items));
  }

  invite() {
    if (!this.memberId.trim()) return;
    this.run(this.api.send('PUT', this.path() + '/memberships/' + encodeURIComponent(this.memberId.trim()), {
      invite: true, role: this.memberRole,
    }), () => {
      this.memberId = '';
      this.changed = true;
      this.loadMembers();
    });
  }

  updateMember(userId: Id, role?: Role) {
    this.run(this.api.send(role ? 'PUT' : 'DELETE', this.path() + '/memberships/' + encodeURIComponent(userId),
      role ? { role } : undefined), () => { this.changed = true; this.loadMembers(); });
  }

  markRead() {
    this.run(this.api.send<{ seenAt: string }>('PUT', this.path() + '/read'), result => {
      this.item.update(item => item ? { ...item, seenAt: result.seenAt } : item);
      this.changed = true;
    });
  }

  loadHistory() {
    this.run(forkJoin({
      history: this.api.all<ReadEntry>(this.path() + '/read-history'),
      reads: this.api.all<CurrentRead>(this.path() + '/reads'),
    }), ({ history, reads }) => {
      this.history.set(history);
      this.reads.set(reads);
    });
  }

  resetRead(userId: Id) {
    this.run(this.api.send('DELETE', this.path() + '/reads/' + encodeURIComponent(userId)), () => this.loadHistory());
  }

  close() { this.ref.close(this.changed); }

  private path() {
    const id = this.item()?.id;
    return id == null ? this.resource : resourcePath(this.resource, id);
  }

  private run<T>(request: Observable<T>, onSuccess: (value: T) => void) {
    this.busy.set(true);
    this.error.set('');
    request.pipe(takeUntilDestroyed(this.destroy)).subscribe({
      next: result => { this.busy.set(false); onSuccess(result); },
      error: error => { this.busy.set(false); this.error.set(apiError(error)); },
    });
  }
}

@Component({
  imports: [...controls],
  template: `
    <section class="stack panel login">
      <h1>Editar perfil</h1>
      <form class="stack" (ngSubmit)="save()" #profile="ngForm">
        <mat-form-field><mat-label>Nombre visible</mat-label><input matInput name="displayName" [(ngModel)]="displayName"></mat-form-field>
        <mat-form-field><mat-label>Correo</mat-label><input matInput name="email" type="email" email [(ngModel)]="email"></mat-form-field>
        <button matButton="filled" [disabled]="busy() || profile.invalid">Guardar perfil</button>
      </form>
      @if (message()) { <p role="status">{{message()}}</p> }
    </section>
  `,
})
export class Profile {
  private readonly session = inject(Session);
  private readonly api = inject(Api);
  readonly message = signal('');
  readonly busy = signal(false);
  displayName = this.session.user()?.displayName ?? '';
  email = this.session.user()?.email ?? '';

  save() {
    this.busy.set(true);
    this.message.set('');
    this.api.send<User>('PATCH', 'users/' + encodeURIComponent(this.session.user()!.id), { displayName: this.displayName, email: this.email })
      .pipe(finalize(() => this.busy.set(false))).subscribe({
        next: user => { this.session.user.update(current => ({ ...current, ...user })); this.message.set('Perfil guardado.'); },
        error: error => this.message.set(apiError(error)),
      });
  }
}
