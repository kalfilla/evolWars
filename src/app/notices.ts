import { Component, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { Api, Id, apiError } from './api';
import { DateLabel } from './dates';

interface Announcement { id: Id; title: string; body: string; priority: number; createdAt?: string; seenAt?: string }

@Component({
  selector: 'ew-notices',
  imports: [MatButtonModule, DateLabel],
  templateUrl: './notices.html',
  styleUrl: './notices.css',
})
export class Notices {
  private readonly api = inject(Api);
  readonly items = signal<Announcement[] | null>(null);
  readonly error = signal('');
  readonly priorities = ['Aviso muy importante', 'Aviso importante', 'Aviso'];
  readonly pending = signal(new Set<Id>());

  constructor() { this.load(); }

  load() {
    this.error.set('');
    this.api.list<Announcement>('announcements', { active: 'true', limit: 20, sort: 'priority', order: 'asc' }).subscribe({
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
