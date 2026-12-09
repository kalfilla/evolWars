import { Component, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { Api, Id, apiError } from './api';
import { DateLabel } from './dates';

interface Announcement { id: Id; title: string; body: string; createdAt?: string; seenAt?: string }

@Component({
  selector: 'ew-notices',
  imports: [MatButtonModule, DateLabel],
  template: `
    @if (items(); as items) {
      @for (notice of items; track notice.id) {
        <article class="notice row spread">
          <div class="stack">
            <h3>{{notice.title}}</h3>
            <p>{{notice.body}}</p>
            @if (notice.createdAt) { <small>{{notice.createdAt | ewDate}}</small> }
          </div>
          @if (!notice.seenAt) {
            <button matButton="outlined" [disabled]="pending().has(notice.id)" (click)="read(notice.id)">Marcar como leído</button>
          } @else { <span class="muted">Leído</span> }
        </article>
      } @empty { <p class="muted">No hay avisos activos.</p> }
    } @else if (!error()) { <p role="status">Cargando avisos…</p> }
    @if (error()) { <p class="error" role="alert">{{error()}}</p><button matButton (click)="load()">Reintentar</button> }
  `,
})
export class Notices {
  private readonly api = inject(Api);
  readonly items = signal<Announcement[] | null>(null);
  readonly error = signal('');
  readonly pending = signal(new Set<Id>());

  constructor() { this.load(); }

  load() {
    this.error.set('');
    this.api.list<Announcement>('announcements', { active: 'true', limit: 20, sort: 'priority', order: 'desc' }).subscribe({
      next: data => this.items.set(data.items),
      error: error => this.error.set(apiError(error)),
    });
  }

  read(id: Id) {
    this.error.set('');
    this.pending.update(ids => new Set(ids).add(id));
    this.api.send<{ seenAt: string }>('PUT', 'announcements/' + encodeURIComponent(id) + '/read').subscribe({
      next: response => {
        this.pending.update(ids => new Set([...ids].filter(item => item !== id)));
        if (response?.seenAt) this.items.update(items =>
          items?.map(item => item.id === id ? { ...item, seenAt: response.seenAt } : item) ?? null);
        else this.load();
      },
      error: error => {
        this.pending.update(ids => new Set([...ids].filter(item => item !== id)));
        this.error.set(apiError(error));
      },
    });
  }
}
