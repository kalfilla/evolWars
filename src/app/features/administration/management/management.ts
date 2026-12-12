import { Appearance } from '../../../core/appearance';
import { ProfileContext } from '../../profile/profile';
import { CatalogEntry } from '../../masters/catalog';
import { Confirmation } from '../../../shared/dialog/confirmation/confirmation';
import { Feedback } from '../../../shared/feedback/feedback';
import { PageHeading } from '../../../shared/page-heading/page-heading';
import { Component, computed, effect, inject, signal } from '@angular/core';
import { AllGrid } from '../../../shared/all-grid/all-grid';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { MatDialog } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Api, Id, Page, Session, User, apiError, sameId } from '../../../core/api';
import { Icon } from '../../../shared/icon/icon';
import { GroupAction } from './group-action/group-action';
import { GroupMembers } from './group-members/group-members';
import { RecordItem, Resource, Value, fields, itemTitle, resourcePath } from '../managed-record';
import { RecordDetail } from '../record-detail';
import { entityQuery, entityUrl } from '../../../shared/routing/deep-link';
import { GroupSelector, GroupOption } from '../../../shared/group-selector/group-selector';
import { combineLatest, forkJoin } from 'rxjs';
import { MatDialogRef } from '@angular/material/dialog';

@Component({
  imports: [Feedback, PageHeading, AllGrid, GroupSelector, RouterLink, FormsModule, MatButtonModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatTooltipModule, Icon],
  templateUrl: './management.html',
  styleUrl: './management.css',
})
/** Lists one resource and keeps its selected record in the URL-backed detail dialog. */
export class Management {
  private readonly api = inject(Api);
  private readonly appearance = inject(Appearance);
  private readonly dialog = inject(MatDialog);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private linkedDialog?: MatDialogRef<RecordDetail>;
  private linkedKey = '';
  protected readonly session = inject(Session);
  protected readonly resource = this.route.snapshot.data['resource'] as Resource;
  protected readonly title = this.route.snapshot.data['title'];
  protected readonly priorities = ['Muy importante', 'Importante', 'Aviso'];
  protected readonly teamId = this.route.snapshot.paramMap.get('teamId');
  protected readonly teamName = signal('');
  protected get pageTitle(): string {
    return this.resource === 'squads' && this.teamId ? `Squads de ${this.teamName() || this.teamId}` : this.title;
  }
  protected readonly group = this.resource === 'teams' || this.resource === 'squads';
  protected readonly columns = this.resource === 'users'
    ? [{ key: 'username', label: 'Nickname' }, { key: 'email', label: 'Email' }, { key: 'displayName', label: 'Usuario' }]
    : fields[this.resource].filter(field =>
      !['password', 'googleSubject', 'expiresAt', 'body', 'contentType', 'bodyFormat', 'emailRequested', 'acknowledgementRequired'].includes(field.key));
  protected readonly headers = [...(this.resource === 'users' ? [] : ['ID']), ...this.columns.map(field => field.label)];
  protected readonly identify = (item: RecordItem) => item.id;
  protected readonly itemTitle = itemTitle;
  protected readonly result = signal<Page<RecordItem> | null>(null);
  protected readonly loading = signal(true);
  protected readonly error = signal('');
  protected readonly page = signal(1);
  protected readonly limit = signal(10);
  private readonly filters = signal<Record<string, string>>({});
  protected search = '';
  protected team = '';
  protected readonly teamChoices = signal<RecordItem[]>([]);
  protected readonly teamOptions = computed<GroupOption[]>(() => [{ value: '', label: 'Todos' }, ...this.teamChoices().map<GroupOption>(team => ({ value: String(team.id), label: String(itemTitle(team)), kind: 'team' }))]);
  protected active = '';
  protected includeDismissed = '';

  constructor() {
    // Query parameters open records over the existing list route; path parameters are accepted for old shared links.
    combineLatest([this.route.paramMap, this.route.queryParamMap]).subscribe(([path, query]) => {
      const pathId = path.get('id');
      const id = query.get('registro') ?? pathId;
      if (!id) {
        this.linkedKey = '';
        this.linkedDialog?.close('url-change');
        return;
      }
      const mode = query.get('modo') ?? path.get('mode') ?? 'view';
      if (pathId && !query.has('registro')) {
        const legacyUrl = entityUrl(this.resource, id, path.get('slug') ?? 'detalle', mode === 'edit' ? 'edit' : 'view', this.teamId ?? undefined);
        void this.router.navigateByUrl(legacyUrl, { replaceUrl: true });
        return;
      }
      const key = `${id}:${mode}`;
      if (this.linkedKey === key && this.linkedDialog) return;
      if (this.linkedDialog && this.linkedKey !== key) {
        this.linkedDialog.close('url-change');
      }
      this.linkedKey = key;
      if (this.resource === 'users' && mode === 'edit') {
        forkJoin({
          user: this.api.get<User>(resourcePath('users', id)),
          catalog: this.api.all<CatalogEntry>('catalog'),
          backgrounds: this.appearance.assets('background'),
        }).subscribe({
          next: profile => {
            if (this.linkedKey === key) this.showRecord(profile.user as unknown as RecordItem, false, true, profile);
          },
          error: error => { if (this.linkedKey === key) this.error.set(apiError(error)); },
        });
        return;
      }
      this.api.get<RecordItem>(resourcePath(this.resource, id)).subscribe({
        next: item => { if (this.linkedKey === key) this.showRecord(item, mode !== 'edit', true); },
        error: error => { if (this.linkedKey === key) this.error.set(apiError(error)); },
      });
    });
    if (this.resource === 'squads' && !this.teamId) {
      this.api.all<RecordItem>('teams').subscribe({ next: teams => this.teamChoices.set(teams), error: error => this.error.set(apiError(error)) });
    }
    if (this.resource === 'squads' && this.teamId) {
      this.api.get<RecordItem>(resourcePath('teams', this.teamId)).subscribe({
        next: team => this.teamName.set(String(itemTitle(team))),
        error: error => this.error.set(apiError(error)),
      });
    }
    effect(onCleanup => {
      const query = { ...this.filters(), ...(this.teamId ? { teamId: this.teamId } : {}), page: this.page(), limit: this.limit() };
      this.loading.set(true);
      this.error.set('');
      const request = this.api.list<RecordItem>(this.resource, query).subscribe({
        next: result => { this.result.set(result); this.loading.set(false); },
        error: error => { this.error.set(apiError(error)); this.loading.set(false); },
      });
      onCleanup(() => request.unsubscribe());
    });
  }

  protected apply() {
    this.page.set(1);
    this.filters.set({
      ...(this.search.trim() ? { [this.resource === 'users' ? 'search' : 'name']: this.search.trim() } : {}),
      ...(this.team.trim() ? { teamId: this.team.trim() } : {}),
      ...(this.active ? { active: this.active } : {}),
      ...(this.includeDismissed ? { includeDismissed: this.includeDismissed } : {}),
    });
  }

  protected canAdd() {
    if (this.session.canManageGlobal()) return true;
    if (this.resource === 'announcements') {
      return this.session.user()?.memberships?.some(m => m.role !== 'member') ?? false;
    }
    return this.resource === 'squads' && this.teamId != null && this.manageTeam(this.teamId);
  }

  protected manageTeam(id: Id) {
    return this.session.canManageGlobal() || this.session.user()?.memberships?.some(m =>
      sameId(m.teamId, id) && ['admin', 'owner'].includes(m.role));
  }

  protected manage(item: RecordItem, owner = false) {
    if (this.resource === 'announcements') return item['canManage'] === true;
    if (this.session.canManageGlobal()) {
      if (this.resource !== 'users') return true;
      const rank: Record<string, number> = { member: 1, admin: 2, superadmin: 3 };
      return (rank[this.session.user()?.globalRole ?? 'member'] ?? 0) > (rank[String(item['globalRole'] ?? 'member')] ?? 0);
    }
    return this.session.user()?.memberships?.some(m =>
      (owner ? m.role === 'owner' : ['admin', 'owner'].includes(m.role)) && (
        sameId(m.teamId, this.resource === 'teams' ? item.id : item['teamId'] as Id)
        || this.resource === 'squads' && sameId(m.squadId, item.id)
      ));
  }

  protected move(page: number) { this.page.set(page); }
  protected changeLimit(limit: number) { this.limit.set(limit); this.page.set(1); }

  protected display(value?: Value) { return typeof value === 'boolean' ? (value ? 'Sí' : 'No') : value ?? '—'; }

  protected open(item?: RecordItem, requestedMode?: 'view' | 'edit') {
    if (item) {
      const mode = requestedMode ?? (this.manage(item) ? 'edit' : 'view');
      if (this.route.snapshot.queryParamMap.get('registro') !== String(item.id)
        || this.route.snapshot.queryParamMap.get('modo') !== mode) {
        void this.router.navigate([], {
          relativeTo: this.route,
          queryParams: entityQuery(item.id, itemTitle(item), mode),
          queryParamsHandling: 'merge',
        });
        return;
      }
      this.showRecord(item, mode === 'view', true);
      return;
    }
    this.showRecord(undefined, false, false);
  }

  private showRecord(item: RecordItem | undefined, readOnly: boolean, linked: boolean, profile?: ProfileContext) {
    const ref = this.dialog.open(RecordDetail, {
      data: { resource: this.resource, item, parentId: this.teamId == null ? undefined : Number(this.teamId), readOnly, profile },
      width: 'var(--dialog-form-width)', disableClose: true,
    });
    if (linked) this.linkedDialog = ref;
    ref.afterClosed().subscribe(changed => {
      if (this.linkedDialog === ref) this.linkedDialog = undefined;
      if (changed === 'url-change') return;
      if (changed === 'edit') return;
      if (linked && this.route.snapshot.queryParamMap.has('registro')) {
        void this.router.navigate([], {
          relativeTo: this.route,
          queryParams: { registro: null, slug: null, modo: null },
          queryParamsHandling: 'merge',
          replaceUrl: true,
        });
      }
      if (changed) this.refresh();
    });
  }

  protected async removeRecord(item: RecordItem) {
    if (!await Confirmation.ask(this.dialog, {
      title: 'Eliminar registro', message: '¿Eliminar ' + itemTitle(item) + '?', action: 'Eliminar',
    })) return;
    this.api.send('DELETE', resourcePath(this.resource, item.id)).subscribe({
      next: () => this.refresh(), error: error => this.error.set(apiError(error)),
    });
  }

  protected addSquad(team: RecordItem) {
    this.dialog.open(RecordDetail, {
      data: { resource: 'squads', parentId: team.id }, width: 'var(--dialog-form-width)', disableClose: true,
    }).afterClosed().subscribe(changed => { if (changed) this.refresh(); });
  }

  protected members(item: RecordItem) {
    this.dialog.open(GroupMembers, {
      data: { path: resourcePath(this.resource, item.id), title: itemTitle(item),
        editable: this.manage(item), owner: this.manage(item, true), standalone: item['standalone'] === true },
      width: 'var(--dialog-form-width)',
    });
  }

  protected act(item: RecordItem, action: 'demote' | 'promote' | 'delete') {
    this.dialog.open(GroupAction, {
      data: { path: resourcePath(this.resource, item.id), name: String(itemTitle(item)), action },
      width: action === 'promote' ? 'var(--dialog-form-width)' : 'var(--dialog-alert-width)',
      disableClose: true,
    }).afterClosed().subscribe(changed => { if (changed) this.refresh(); });
  }

  private refresh() { this.filters.update(filters => ({ ...filters })); }
}
