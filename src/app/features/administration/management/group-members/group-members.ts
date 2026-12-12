import { Feedback } from '../../../../shared/feedback/feedback';
import { Component, effect, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Subscription } from 'rxjs';
import { Api, Id, Role, User, apiError } from '../../../../core/api';
import { Icon } from '../../../../shared/icon/icon';
import { Dialog } from '../../../../shared/dialog/dialog';

type Member = { userId: Id; username: string; role: Role; state: 'active' | 'invited' };

@Component({
  imports: [Feedback, FormsModule, MatButtonModule, MatDialogModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatTooltipModule, Icon, Dialog],
  templateUrl: './group-members.html',
  styleUrl: './group-members.css',
})
/** Searches users and manages active or invited members within one Team or Squad. */
export class GroupMembers {
  private readonly api = inject(Api);
  private readonly ref = inject(MatDialogRef<GroupMembers>);
  protected readonly data = inject<{ path: string; title: string; editable: boolean; owner: boolean; standalone?: boolean }>(MAT_DIALOG_DATA);
  protected readonly members = signal<Member[]>([]);
  protected readonly results = signal<User[]>([]);
  protected readonly search = signal('');
  protected readonly busy = signal(false);
  protected readonly searching = signal(false);
  protected readonly error = signal('');
  protected role: Role = 'member';
  protected close() { this.ref.close(); }

  protected get roles(): Role[] {
    const roles: Role[] = ['member'];
    if (this.data.standalone || this.data.path.startsWith('squads/')) roles.push('war-arranger');
    if (this.data.owner) roles.push('admin', 'owner');
    return roles;
  }

  constructor() {
    this.loadMembers();
    effect(onCleanup => {
      const term = this.search().trim();
      this.results.set([]);
      this.searching.set(!!term);
      if (!term) return;
      let request: Subscription | undefined;
      const timer = setTimeout(() => {
        request = this.api.list<User>('users', { search: term, sort: 'username', limit: 20 }).subscribe({
          next: page => { this.results.set(page.items); this.searching.set(false); },
          error: error => { this.error.set(apiError(error)); this.searching.set(false); },
        });
      }, 200);
      onCleanup(() => { clearTimeout(timer); request?.unsubscribe(); });
    });
  }

  protected belongs(id: Id) { return this.members().some(member => member.userId === id); }
  protected mayChange(member: Member) { return this.data.editable && (this.data.owner || !['owner', 'admin'].includes(member.role)); }

  protected change(id: Id, role?: Role, invite = false) {
    const member = this.members().find(row => String(row.userId) === String(id));
    if (role && member?.role === role) return;
    this.busy.set(true);
    this.error.set('');
    this.api.send(role ? (member ? 'PATCH' : 'PUT') : 'DELETE', this.data.path + '/memberships/' + id,
      role ? (member ? { role } : { role, invite }) : undefined).subscribe({
      next: () => { this.busy.set(false); this.loadMembers(); },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }

  private loadMembers() {
    this.api.all<Member>(this.data.path + '/memberships').subscribe({
      next: members => this.members.set(members),
      error: error => this.error.set(apiError(error)),
    });
  }
}
