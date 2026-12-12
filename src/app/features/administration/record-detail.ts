import { Feedback } from '../../shared/feedback/feedback';
import { DateField, localDateValue } from '../../shared/date-time/date-field/date-field';
import { Confirmation } from '../../shared/dialog/confirmation/confirmation';
import { Component, DestroyRef, computed, inject, signal, viewChild } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule, NgForm } from '@angular/forms';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MAT_DIALOG_DATA, MatDialog, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Icon } from '../../shared/icon/icon';
import { Dialog } from '../../shared/dialog/dialog';
import { ContentEditor, ContentFormat } from '../../shared/content/content-editor';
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
import { Profile, ProfileContext } from '../profile/profile';

/** Read receipt and audit rows rendered in announcement record details. */
interface CurrentRead { userId: Id; username: string; seenAt: string; acknowledgedAt: string | null }
interface ReadEntry { username: string; actor: string; action: string; occurredAt: string }

@Component({
  imports: [Feedback, FormsModule, MatButtonModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatDialogModule, MatCheckboxModule, MatTooltipModule, DateLabel, Icon, Dialog, ContentEditor, RichContent, GroupSelector, Profile, DateField],
  templateUrl: './record-detail.html',
  styleUrl: './record-detail.css',
})
/** Renders a record dialog and coordinates validation, save, permissions, and audit actions. */
export class RecordDetail {
  private readonly confirmations = inject(MatDialog);
  private readonly api = inject(Api);
  private readonly ref = inject(MatDialogRef<RecordDetail>);
  private readonly destroy = inject(DestroyRef);
  private readonly session = inject(Session);
  private readonly data = inject<{ resource: Resource; item?: RecordItem; parentId?: Id; readOnly?: boolean; profile?: ProfileContext }>(MAT_DIALOG_DATA);
  private readonly router = inject(Router);
  private readonly profileEditor = viewChild(Profile);
  protected readonly formId = `ew-edit-${this.ref.id}`;
  protected readonly recordForm = viewChild<NgForm>('formRef');
  readonly resource = this.data.resource;
  protected readonly profileContext = this.data.profile;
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
  readonly scopeChoices = signal<GroupOption[]>([]);
  readonly audienceOptions = computed<GroupOption[]>(() => [
    ...(this.global() ? [{ value: 'global', label: 'Global · todos los usuarios', exclusive: true }] : []),
    ...this.scopeChoices(),
  ]);
  readonly teamOptions = computed<GroupOption[]>(() => this.teams().map(team => ({ value: String(team.id), label: String(itemTitle(team)), kind: 'team' })));
  readonly scopeSelection = signal<string[]>([]);
  readonly initialLoading = signal(!!this.data.item && !this.profileContext);
  readonly defaultServerId = signal<number | null>(null);
  readonly bodyFormat = computed<ContentFormat>(() => this.form()['bodyFormat'] === 'html' ? 'html' : 'markdown');
  readonly gameIds = signal<number[]>([]);
  readonly serverIds = signal<number[]>([]);
  readonly history = signal<ReadEntry[] | null>(null);
  readonly reads = signal<CurrentRead[]>([]);
  readonly busy = signal(false);
  readonly error = signal('');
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
          if (this.resource === 'announcements' && selected == null && !this.initialLoading()) {
            this.chooseInitialPriority(current);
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
            const eligibleSquads = squads.filter(squad => this.session.canOrganize(squad.id, squad['teamId'] as Id));
            const parents = new Set(eligibleSquads.map(squad => String(squad['teamId'])));
            this.scopeChoices.set([
              ...teams.flatMap<GroupOption>(team => {
                const allowed = this.session.canOrganize(null, team.id);
                return allowed || parents.has(String(team.id))
                  ? [{ value: `team:${team.id}`, label: String(itemTitle(team)), kind: 'team', disabled: !allowed }]
                  : [];
              }),
              ...eligibleSquads.map<GroupOption>(squad => ({
                value: `squad:${squad.id}`, label: String(itemTitle(squad)), kind: 'squad', parentValue: `team:${squad['teamId']}`,
              })),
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
      if (this.resource === 'announcements') this.form.set({ contentType: 'simple', bodyFormat: 'markdown', emailRequested: false, acknowledgementRequired: false });
      if (this.resource === 'announcements' && this.global()) this.scopeSelection.set(['global']);
      if (this.resource === 'users') this.form.set({ active: true, globalRole: 'member' });
      if (this.data.parentId != null) this.form.set({ teamId: this.data.parentId });
      return;
    }
    if (!this.profileContext) this.loadDetail();
  }

  private loadDetail() {
    this.run(this.api.get<RecordItem>(this.path()), detail => {
      this.item.set(detail);
      const values = { ...detail };
      if (this.resource === 'announcements') {
        values['expiresAt'] = typeof detail['expiresAt'] === 'string'
          ? localDateValue(parseInstant(detail['expiresAt']), true) : null;
        const teams = Array.isArray(detail['teamIds']) ? detail['teamIds']
          : typeof detail['teamId'] === 'number' ? [detail['teamId']] : [];
        const squads = Array.isArray(detail['squadIds']) ? detail['squadIds']
          : typeof detail['squadId'] === 'number' ? [detail['squadId']] : [];
        const scopes = [...teams.map(id => `team:${id}`), ...squads.map(id => `squad:${id}`)];
        this.scopeSelection.set(scopes.length ? scopes : ['global']);
      }
      this.form.set(values);
      this.chooseInitialPriority(detail);
      this.gameIds.set(Array.isArray(detail['gameIds']) ? detail['gameIds'] : []);
      this.serverIds.set(Array.isArray(detail['serverIds']) ? detail['serverIds'] : []);
      this.defaultServerId.set(typeof detail['defaultServerId'] === 'number' ? detail['defaultServerId'] : null);
      this.baseline = this.payload();
      if (typeof detail['expiresAt'] === 'string') this.baseline['expiresAt'] = detail['expiresAt'];
      this.initialLoading.set(false);
    });
  }

  private chooseInitialPriority(detail?: RecordItem) {
    if (this.resource !== 'announcements' || this.form()['priorityId'] != null) return;
    const match = this.catalog().find(entry => entry.kind === 'priority' && entry.code === String(detail?.['priority'] ?? 2));
    if (!match) return;
    this.form.update(values => ({ ...values, priorityId: match.id }));
    if (detail) this.baseline['priorityId'] = match.id;
  }

  protected noticeTitle() { return this.item() ? this.titleText(this.item()!) : 'Nuevo aviso'; }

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
      return item ? item['canManage'] === true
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
  setServers(value: number[]) {
    this.dirty.set(true);
    this.serverIds.set(value);
    const current = this.defaultServerId();
    if (current !== null && !value.includes(current)) this.defaultServerId.set(null);
  }

  setDefaultServer(value: number | null) {
    this.dirty.set(true);
    this.defaultServerId.set(value);
  }

  setScope(value: string | string[] | null) {
    if (!Array.isArray(value)) return;
    this.dirty.set(true);
    this.scopeSelection.set(value);
  }

  setContentType(type: 'simple' | 'rich') {
    this.setValue('contentType', type);
  }

  convertContent(result: { format: ContentFormat; value: string }) {
    this.setValue('bodyFormat', result.format);
    this.setValue('body', result.value);
  }
  setTeam(value: string | string[] | null) {
    if (typeof value !== 'string' || !value) return;
    this.setValue('teamId', Number(value));
  }
  async requestClose() {
    if ((this.dirty() || this.profileEditor()?.hasUnsavedChanges()) && !await Confirmation.discard(this.confirmations)) return;
    this.close();
  }

  private payload() {
    const properties = Object.fromEntries(this.columns.flatMap(field => {
      const current = this.form()[field.key];
      if (field.type === 'password' && !current || current === undefined ||
          this.resource === 'squads' && this.item() && field.key === 'teamId' ||
          field.key === 'googleSubject' && !current && !this.item()?.[field.key]) return [];
      if (field.type === 'datetime-local') {
        const original = this.item()?.[field.key];
        const unchanged = typeof original === 'string' && current === localDateValue(parseInstant(original), true);
        return [[field.key, unchanged ? original : current ? utcInstant(new Date(String(current))) : null]];
      }
      return [[field.key, field.key === 'googleSubject' ? current || null : current]];
    }));
    return {
      ...properties,
      ...(this.resource === 'teams' ? { gameIds: this.gameIds() } : {}),
      ...(this.membershipResource ? { serverIds: this.serverIds(), defaultServerId: this.defaultServerId() } : {}),
      ...(this.resource === 'announcements' ? this.announcementScopePayload() : {}),
    };
  }

  save(form: NgForm) {
    if (form.invalid || this.busy() || this.initialLoading() || !this.canEdit()) return;
    if (this.resource === 'announcements' && !this.scopeSelection().length) {
      this.error.set('Selecciona al menos un destinatario.');
      return;
    }
    if (this.resource === 'announcements' && !String(this.form()['body'] ?? '').trim()) {
      this.error.set('El texto del aviso es obligatorio.');
      return;
    }
    const values: Record<string, Value | undefined> = this.payload();
    const payload = this.item() ? delta(this.baseline, values) : values;
    if (!Object.keys(payload).length) { this.close(); return; }
    this.run(this.api.send(this.item() ? 'PATCH' : 'POST', this.path(), payload), () => this.ref.close(true));
  }

  async remove() {
    if (this.busy() || !await Confirmation.ask(this.confirmations, {
      title: 'Eliminar registro', message: '¿Quieres eliminar este registro?', action: 'Eliminar',
    })) return;
    this.run(this.api.send('DELETE', this.path()), () => this.ref.close(true));
  }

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
    return this.global() || item?.['canManage'] === true;
  }

  private announcementScopePayload(): Record<string, Value | undefined> {
    const ids = (kind: string) => this.scopeSelection().filter(value => value.startsWith(kind + ':'))
      .map(value => Number(value.split(':')[1])).sort((a, b) => a - b);
    return { teamIds: ids('team'), squadIds: ids('squad') };
  }

  acknowledge() {
    this.run(this.api.send<{ seenAt: string; acknowledgedAt: string }>('PUT', this.path() + '/acknowledge'), result => {
      this.item.update(item => item ? { ...item, ...result } : item);
      this.changed = true;
    });
  }

  protected noticeBody() { return String(this.form()['body'] ?? ''); }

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

  async resetAllReads() {
    if (this.busy() || !await Confirmation.ask(this.confirmations, {
      title: 'Restablecer lecturas',
      message: 'El aviso volverá a mostrarse a todos sus destinatarios y se restablecerán los acuses vigentes.',
      action: 'Restablecer lecturas',
    })) return;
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
