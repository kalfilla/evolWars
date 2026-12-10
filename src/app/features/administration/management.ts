import { Component, effect, inject, signal } from '@angular/core';
import { AllGrid } from '../../shared/all-grid/all-grid';
import { ActionButton } from '../../shared/action-button/action-button';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { MatDialog } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Api, Id, Page, Session, apiError, sameId } from '../../core/api';
import { Icon } from '../../shared/icon/icon';
import { GroupAction } from './group-action';
import { GroupMembers } from './group-members';
import { RecordItem, Resource, Value, fields, itemTitle, resourcePath } from './managed-record';
import { RecordDetail } from './record-detail';

@Component({
  imports: [AllGrid, ActionButton, RouterLink, FormsModule, MatButtonModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatTooltipModule, Icon],
  templateUrl: './management.html',
  styleUrl: './management.css',
})
export class Management {
  private readonly api = inject(Api);
  private readonly dialog = inject(MatDialog);
  private readonly route = inject(ActivatedRoute);
  protected readonly session = inject(Session);
  protected readonly resource = this.route.snapshot.data['resource'] as Resource;
  protected readonly title = this.route.snapshot.data['title'];
  protected readonly priorities = ['Muy importante', 'Importante', 'Aviso'];
  protected readonly teamId = this.route.snapshot.paramMap.get('teamId');
  protected readonly group = this.resource === 'teams' || this.resource === 'squads';
  protected readonly columns = fields[this.resource].filter(field =>
    !['password', 'googleSubject', 'expiresAt', 'body', 'contentType', 'bodyFormat', 'emailRequested'].includes(field.key));
  protected readonly headers = ['ID', ...this.columns.map(field => field.label)];
  protected readonly identify = (item: RecordItem) => item.id;
  protected readonly itemTitle = itemTitle;
  protected readonly result = signal<Page<RecordItem> | null>(null);
  protected readonly error = signal('');
  protected readonly page = signal(1);
  protected readonly limit = 20;
  private readonly filters = signal<Record<string, string>>({});
  protected search = '';
  protected team = '';
  protected readonly teamChoices = signal<RecordItem[]>([]);
  protected active = '';
  protected includeDismissed = '';

  constructor() {
    if (this.resource === 'squads' && !this.teamId) {
      this.api.all<RecordItem>('teams').subscribe({ next: teams => this.teamChoices.set(teams), error: error => this.error.set(apiError(error)) });
    }
    effect(onCleanup => {
      const query = { ...this.filters(), ...(this.teamId ? { teamId: this.teamId } : {}), page: this.page(), limit: this.limit };
      this.result.set(null);
      this.error.set('');
      const request = this.api.list<RecordItem>(this.resource, query).subscribe({
        next: result => this.result.set(result),
        error: error => this.error.set(apiError(error)),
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
    if (this.session.canManageGlobal()) return true;
    return this.session.user()?.memberships?.some(m =>
      (owner ? m.role === 'owner' : ['admin', 'owner'].includes(m.role)) && (
        sameId(m.teamId, this.resource === 'teams' ? item.id : item['teamId'] as Id)
        || this.resource === 'squads' && sameId(m.squadId, item.id)
      ));
  }

  protected move(delta: number) { this.page.update(page => page + delta); }

  protected display(value?: Value) { return typeof value === 'boolean' ? (value ? 'Sí' : 'No') : value ?? '—'; }

  protected open(item?: RecordItem) {
    this.dialog.open(RecordDetail, {
      data: { resource: this.resource, item, parentId: this.teamId == null ? undefined : Number(this.teamId) },
      width: '760px', disableClose: true,
    }).afterClosed().subscribe(changed => { if (changed) this.refresh(); });
  }

  protected addSquad(team: RecordItem) {
    this.dialog.open(RecordDetail, {
      data: { resource: 'squads', parentId: team.id }, width: '760px', disableClose: true,
    }).afterClosed().subscribe(changed => { if (changed) this.refresh(); });
  }

  protected members(item: RecordItem) {
    this.dialog.open(GroupMembers, {
      data: { path: resourcePath(this.resource, item.id), title: itemTitle(item),
        editable: this.manage(item), owner: this.manage(item, true), standalone: item['standalone'] === true },
      width: '760px',
    });
  }

  protected act(item: RecordItem, action: 'demote' | 'promote' | 'delete') {
    this.dialog.open(GroupAction, {
      data: { path: resourcePath(this.resource, item.id), name: String(itemTitle(item)), action },
    }).afterClosed().subscribe(changed => { if (changed) this.refresh(); });
  }

  private refresh() { this.filters.update(filters => ({ ...filters })); }
}
