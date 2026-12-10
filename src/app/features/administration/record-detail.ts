import { Component, DestroyRef, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule, NgForm } from '@angular/forms';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Icon } from '../../shared/icon/icon';
import { ActionButton } from '../../shared/action-button/action-button';
import { Dialog } from '../../shared/dialog/dialog';
import { ContentEditor } from '../../shared/content/content-editor';
import { RichContent } from '../../shared/content/rich-content';
import { Observable, forkJoin } from 'rxjs';
import { Api, Id, Session, User, apiError, sameId } from '../../core/api';
import { delta } from '../../shared/data/delta';
import { Router } from '@angular/router';
import { entityQuery, entityUrl } from '../../shared/routing/deep-link';
import { GroupOption, GroupSelector } from '../../shared/group-selector/group-selector';
import { CatalogEntry } from '../masters/catalog';
import { DateLabel, parseInstant, utcInstant } from '../../shared/date-time/date-utils';
import { RecordItem, Resource, Value, fields, itemTitle, resourcePath } from './managed-record';
import { Profile } from '../profile/profile';

/** Read receipt and audit rows rendered in announcement record details. */
interface CurrentRead { userId: Id; username: string; seenAt: string }
interface ReadEntry { username: string; actor: string; action: string; occurredAt: string }

@Component({
  imports: [FormsModule, MatButtonModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatDialogModule, MatCheckboxModule, MatTooltipModule, DateLabel, Icon, ActionButton, Dialog, ContentEditor, RichContent, GroupSelector, Profile],
  templateUrl: './record-detail.html',
  styleUrl: './record-detail.css',
})
/** Renders a record dialog and coordinates validation, save, permissions, and audit actions. */
export class RecordDetail {
  private readonly api = inject(Api);
  private readonly ref = inject(MatDialogRef<RecordDetail>);
  private readonly destroy = inject(DestroyRef);
  private readonly session = inject(Session);
  private readonly data = inject<{ resource: Resource; item?: RecordItem; parentId?: Id; readOnly?: boolean }>(MAT_DIALOG_DATA);
  private readonly router = inject(Router);
  readonly resource = this.data.resource;
  readonly readOnly = this.data.readOnly ?? false;
  readonly hasParent = this.data.parentId != null;
  readonly columns = fields[this.resource];
  readonly priorities = ['Muy importante', 'Importante', 'Aviso'];
  readonly assignableRoles = computed(() => {
    const rank: Record<string, number> = { member: 1, admin: 2, superadmin: 3 };
    const actorRank = rank[this.session.user()?.globalRole ?? 'member'] ?? 0;
    return [
      ...(actorRank > rank.member ? [{ value: 'member', label: 'Miembro' }] : []),
      ...(actorRank > rank.admin ? [{ value: 'admin', label: 'Administrador' }] : []),
    ];
  });
  readonly titleText = (item: RecordItem) => String(itemTitle(item));
  readonly item = signal(this.data.item);
  readonly itemTitle = itemTitle;
  readonly shareUrl = computed(() => {
    const item = this.item();
    return item ? entityUrl(this.resource, item.id, itemTitle(item), this.readOnly ? 'view' : 'edit', item['teamId'] as Id | undefined) : null;
  });
  readonly form = signal<Record<string, Value | undefined>>({});
  readonly catalog = signal<CatalogEntry[]>([]);
  readonly teams = signal<RecordItem[]>([]);
  readonly scopeChoices = signal<{ value: string; label: string }[]>([]);
  readonly audienceOptions = computed<GroupOption[]>(() => [
    ...(this.global() ? [{ value: 'global', label: 'Global · todos los usuarios' }] : []),
    ...this.scopeChoices(),
  ]);
  readonly teamOptions = computed<GroupOption[]>(() => this.teams().map(team => ({ value: String(team.id), label: String(itemTitle(team)) })));
  readonly scopeSelection = signal('');
  readonly gameIds = signal<number[]>([]);
  readonly serverIds = signal<number[]>([]);
  readonly history = signal<ReadEntry[] | null>(null);
  readonly reads = signal<CurrentRead[]>([]);
  readonly busy = signal(false);
  readonly error = signal('');
  readonly confirmDelete = signal(false);
  readonly dirty = signal(false);
  readonly passwordOpen = signal(false);
  readonly passwordError = signal('');
  readonly passwordBusy = signal(false);
  protected currentPassword = '';
  protected newPassword = '';
  readonly membershipResource = this.resource === 'teams' || this.resource === 'squads';
  readonly global = this.session.canManageGlobal;
  readonly teamSelection = computed(() => this.form()['teamId'] == null ? null : `${this.form()['teamId']}`);
  private changed = false;
  private baseline: Record<string, Value | undefined> = {};

  constructor() {
    if (this.membershipResource || this.resource === 'announcements') {
      this.api.get<CatalogEntry[]>('catalog').pipe(takeUntilDestroyed(this.destroy)).subscribe({
        next: entries => {
          this.catalog.set(entries);
          const current = this.item();
          const selected = this.form()['priorityId'];
          if (this.resource === 'announcements' && current && selected == null) {
            const matching = entries.find(entry => entry.kind === 'priority' && entry.code === String(current['priority'] ?? 2));
            if (matching) this.form.update(values => ({ ...values, priorityId: matching.id }));
          }
        },
        error: error => this.error.set(apiError(error)),
      });
    }
    if (this.resource === 'announcements') {
      forkJoin({ teams: this.api.all<RecordItem>('teams'), squads: this.api.all<RecordItem>('squads') })
        .pipe(takeUntilDestroyed(this.destroy)).subscribe({
          next: ({ teams, squads }) => {
            this.teams.set(teams);
            this.scopeChoices.set([
              ...teams.filter(team => this.global() || this.session.canOrganize(null, team.id))
                .map(team => ({ value: `team:${team.id}`, label: `Team · ${itemTitle(team)}` })),
              ...squads.filter(squad => this.global() || this.session.canOrganize(squad.id, squad['teamId'] as Id))
                .map(squad => ({ value: `squad:${squad.id}`, label: `Squad · ${squad['teamName']} / ${itemTitle(squad)}` })),
            ]);
          },
          error: error => this.error.set(apiError(error)),
        });
    } else if (this.resource === 'squads') {
      this.api.all<RecordItem>('teams').pipe(takeUntilDestroyed(this.destroy)).subscribe({
        next: teams => this.teams.set(teams.filter(team => this.global() || this.session.canOrganize(null, team.id))),
        error: error => this.error.set(apiError(error)),
      });
    }
    const item = this.item();
    if (!item) {
      if (this.resource === 'announcements') this.form.set({ priority: 2, contentType: 'simple', bodyFormat: 'markdown', emailRequested: false });
      if (this.resource === 'announcements' && this.global()) this.scopeSelection.set('global');
      if (this.resource === 'users') this.form.set({ active: true, globalRole: 'member' });
      if (this.data.parentId != null) this.form.set({ teamId: this.data.parentId });
      return;
    }
    this.loadDetail();
  }

  private loadDetail() {
    this.run(this.api.get<RecordItem>(this.path()), detail => {
      this.item.set(detail);
      const values = { ...detail };
      if (this.resource === 'announcements' && typeof detail['expiresAt'] === 'string') {
        const date = parseInstant(detail['expiresAt']);
        values['expiresAt'] = new Date(+date - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
      }
      this.form.set(values);
      this.scopeSelection.set(typeof detail['squadId'] === 'number' ? `squad:${detail['squadId']}`
        : typeof detail['teamId'] === 'number' ? `team:${detail['teamId']}` : 'global');
      this.gameIds.set(Array.isArray(detail['gameIds']) ? detail['gameIds'] : []);
      this.serverIds.set(Array.isArray(detail['serverIds']) ? detail['serverIds'] : []);
      this.baseline = this.payload();
    });
  }

  canEdit() {
    if (this.resource === 'users') {
      const item = this.item();
      if (!item) return this.global();
      if (this.isSelf()) return true;
      const rank: Record<string, number> = { member: 1, admin: 2, superadmin: 3 };
      return this.global() && (rank[this.session.user()?.globalRole ?? 'member'] ?? 0) > (rank[String(item['globalRole'] ?? 'member')] ?? 0);
    }
    if (this.global()) return true;
    const item = this.item();
    if (this.resource === 'announcements') {
      return item ? this.session.canOrganize(item['squadId'] as Id | null, item['teamId'] as Id | null)
        : this.global() || !!this.session.user()?.memberships?.some(m => m.role !== 'member');
    }
    if (!item) return this.resource === 'squads' && !!this.session.user()?.memberships?.some(m =>
      m.squadId == null && (this.data.parentId == null || sameId(m.teamId, this.data.parentId)) && ['admin', 'owner'].includes(m.role));
    if (!this.membershipResource) return false;
    return !!this.session.user()?.memberships?.some(m =>
      ['admin', 'owner'].includes(m.role) && (
        m.squadId == null && sameId(m.teamId, this.resource === 'teams' ? item.id : item['teamId'] as Id) ||
        this.resource === 'squads' && sameId(m.squadId, item.id)
      ));
  }

  canDelete() {
    return !this.membershipResource && this.canEdit();
  }

  editFromReadOnly() {
    const item = this.item();
    if (!item || !this.canEdit()) return;
    const path = this.router.url.split('?')[0];
    this.ref.close('edit');
    const query = entityQuery(item.id, itemTitle(item), 'edit');
    if (this.router.url.split('?')[0] === '/') query['recurso'] = this.resource;
    void this.router.navigateByUrl(`${path}?${new URLSearchParams(query)}`, { replaceUrl: true });
  }

  private ownsTeam(id: Id) {
    return this.session.user()?.memberships?.some(m => m.role === 'owner' && sameId(m.teamId, id)) ?? false;
  }

  display(value?: Value) { return typeof value === 'boolean' ? (value ? 'Sí' : 'No') : value ?? '—'; }

  setValue(key: string, value: Value) { this.dirty.set(true); this.form.update(current => ({ ...current, [key]: value })); }
  setGames(value: number[]) { this.dirty.set(true); this.gameIds.set(value); }
  setServers(value: number[]) { this.dirty.set(true); this.serverIds.set(value); }
  setScope(value: string) { this.dirty.set(true); this.scopeSelection.set(value); }
  setTeam(value: string | string[] | null) {
    if (typeof value !== 'string' || !value) return;
    this.setValue('teamId', Number(value));
  }
  requestClose() {
    if (this.dirty() && !window.confirm('Hay cambios sin guardar. ¿Quieres descartarlos?')) return;
    this.close();
  }

  private payload() {
    const properties = Object.fromEntries(this.columns.flatMap(field => {
      const current = this.form()[field.key];
      if (field.type === 'password' && !current || current === undefined ||
          this.resource === 'squads' && this.item() && field.key === 'teamId' ||
          field.key === 'googleSubject' && !current && !this.item()?.[field.key]) return [];
      if (field.type === 'datetime-local') return [[field.key, current ? utcInstant(new Date(String(current))) : null]];
      return [[field.key, field.key === 'googleSubject' ? current || null : current]];
    }));
    return {
      ...properties,
      ...(this.resource === 'teams' ? { gameIds: this.gameIds() } : {}),
      ...(this.membershipResource ? { serverIds: this.serverIds() } : {}),
      ...(this.resource === 'announcements' ? this.announcementScopePayload() : {}),
    };
  }

  save(form: NgForm) {
    if (form.invalid || !this.canEdit()) return;
    if (this.resource === 'announcements' && !String(this.form()['body'] ?? '').trim()) {
      this.error.set('El texto del aviso es obligatorio.');
      return;
    }
    const values: Record<string, Value | undefined> = this.payload();
    const payload = this.item() ? delta(this.baseline, values) : values;
    if (!Object.keys(payload).length) { this.close(); return; }
    this.run(this.api.send(this.item() ? 'PATCH' : 'POST', this.path(), payload), () => this.ref.close(true));
  }

  remove() { this.run(this.api.send('DELETE', this.path()), () => this.ref.close(true)); }

  isSelf() { return sameId(this.item()?.id, this.session.user()?.id); }

  changePassword() {
    if (!this.item() || this.newPassword.length < 12 || this.newPassword.length > 72 || (this.isSelf() && !this.currentPassword)) return;
    this.passwordBusy.set(true);
    this.passwordError.set('');
    this.api.send('PATCH', this.path(), {
      password: this.newPassword,
      ...(this.isSelf() ? { currentPassword: this.currentPassword } : {}),
    }).pipe(takeUntilDestroyed(this.destroy)).subscribe({
      next: () => { this.passwordBusy.set(false); this.passwordOpen.set(false); this.currentPassword = this.newPassword = ''; this.changed = true; },
      error: error => { this.passwordBusy.set(false); this.passwordError.set(apiError(error)); },
    });
  }

  markRead() {
    this.run(this.api.send<{ seenAt: string }>('PUT', this.path() + '/read'), result => {
      this.item.update(item => item ? { ...item, seenAt: result.seenAt } : item);
      this.changed = true;
    });
  }

  dismissNotice() {
    this.run(this.api.send('PUT', this.path() + '/dismiss'), () => this.ref.close(true));
  }

  mayReviewReads() {
    const item = this.item();
    return this.global() || !!item && this.session.canOrganize(item['squadId'] as Id | null, item['teamId'] as Id | null);
  }

  private announcementScopePayload(): Record<string, Value | undefined> {
    const [kind, id] = this.scopeSelection().split(':');
    return kind === 'team' ? { teamId: Number(id), squadId: null }
      : kind === 'squad' ? { teamId: null, squadId: Number(id) } : { teamId: null, squadId: null };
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

  resetAllReads() {
    this.run(this.api.send<{ reset: number }>('PUT', this.path() + '/reads/reset'), result => {
      this.error.set(`Se han restablecido ${result.reset} lecturas.`);
      this.loadHistory();
    });
  }

  close() { this.ref.close(this.changed); }

  /** Propagate the shared profile editor's save so management lists refresh on close. */
  profileSaved(user: User) {
    this.item.set(user as unknown as RecordItem);
    this.changed = true;
    this.close();
  }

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
