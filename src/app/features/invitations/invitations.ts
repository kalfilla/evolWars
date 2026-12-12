import { Feedback } from '../../shared/feedback/feedback';
import { Icon } from '../../shared/icon/icon';
import { Component, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { Api, Id, Membership, Session, apiError } from '../../core/api';

/** Lists the current user's invitations and submits accept or decline responses. */
interface Invitation extends Membership { id: Id }

@Component({
  selector: 'ew-invitations',
  imports: [Feedback, Icon, MatButtonModule],
  templateUrl: './invitations.html',
  styleUrl: './invitations.css',
})
export class Invitations {
  private readonly api = inject(Api);
  private readonly session = inject(Session);
  readonly items = signal<Invitation[]>([]);
  readonly error = signal('');
  readonly busy = signal(false);

  constructor() {
    this.api.all<Invitation>('invitations').subscribe({
      next: items => this.items.set(items),
      error: error => this.error.set(apiError(error)),
    });
  }

  respond(item: Invitation, decision: 'accepted' | 'declined') {
    const path = item.squadId == null ? 'teams/' + item.teamId : 'squads/' + item.squadId;
    this.error.set('');
    this.busy.set(true);
    this.api.send('POST', path + '/invitation', { decision }).subscribe({
      next: () => {
        this.items.update(items => items.filter(invitation => invitation.id !== item.id));
        this.busy.set(false);
        if (decision === 'accepted') this.session.loadUser().subscribe({
          error: error => this.error.set(apiError(error)),
        });
      },
      error: error => { this.busy.set(false); this.error.set(apiError(error)); },
    });
  }
}
