import { Component, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { Api, Id, Membership, Session, apiError } from './api';

interface Invitation extends Membership { id: Id }

@Component({
  selector: 'ew-invitations',
  imports: [MatButtonModule],
  template: `
    @if (items().length || error()) {
      <section class="panel stack">
        <h2>Mis invitaciones</h2>
        @for (item of items(); track item.id) {
          <div class="row">
            <span>{{item.squadId == null ? 'Equipo ' + item.teamId : 'Escuadra ' + item.squadId}} · {{item.role}}</span>
            <button matButton [disabled]="busy()" (click)="respond(item, 'accepted')">Aceptar</button>
            <button matButton [disabled]="busy()" (click)="respond(item, 'declined')">Rechazar</button>
          </div>
        }
        @if (error()) { <p class="error" role="alert">{{error()}}</p> }
      </section>
    }
  `,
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
