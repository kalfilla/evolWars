import { Component, inject, input, signal } from '@angular/core';
import { NgTemplateOutlet } from '@angular/common';
import { MatButtonModule } from '@angular/material/button';
import { Api, Id, apiError } from './api';
import { DateLabel } from './dates';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Icon } from './icon';
import { ActionButton } from './shared/action-button/action-button';

interface Announcement { id: Id; title: string; body: string; priority: number; createdAt?: string; seenAt?: string }

@Component({
  selector: 'ew-notices',
  imports: [NgTemplateOutlet, MatButtonModule, MatTooltipModule, DateLabel, Icon, ActionButton],
  templateUrl: './notices.html',
  styleUrl: './notices.css',
})
export class Notices {
  private readonly api = inject(Api);
  readonly items = signal<Announcement[] | null>(null);
  readonly collapsed = input(false);
  readonly error = signal('');
  readonly priorities = ['Muy importante', 'Importante', 'Aviso'];
  readonly pending = signal(new Set<Id>());

  constructor() { this.load(); }

  load() {
    this.error.set('');
    this.api.list<Announcement>('announcements', { active: 'true', limit: 20, sort: 'priority', order: 'asc' }).subscribe({
      next: data => this.items.set(data.items),
      error: error => this.error.set(apiError(error)),
    });
  }

  dismiss(id: Id) {
    this.error.set('');
    this.pending.update(ids => new Set(ids).add(id));
    this.api.send('PUT', 'announcements/' + encodeURIComponent(id) + '/dismiss').subscribe({
      next: () => { this.release(id); this.load(); },
      error: error => { this.release(id); this.error.set(apiError(error)); },
    });
  }

  private release(id: Id) {
    this.pending.update(ids => new Set([...ids].filter(item => item !== id)));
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
