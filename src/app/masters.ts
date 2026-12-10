import { Component, computed, inject, signal } from '@angular/core';
import { AllGrid } from './shared/all-grid/all-grid';
import { ActionButton } from './shared/action-button/action-button';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Api, apiError } from './api';
import { CatalogEntry, CatalogKind, catalogLabels } from './catalog';

@Component({
  imports: [AllGrid, ActionButton, FormsModule, MatButtonModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatTooltipModule],
  templateUrl: './masters.html',
})
export class Masters {
  readonly headers = ['Nombre', 'Código', 'Relacionado con'];
  readonly identify = (entry: CatalogEntry) => entry.id;
  private readonly api = inject(Api);
  protected readonly catalog = signal<CatalogEntry[]>([]);
  protected readonly kinds = Object.keys(catalogLabels) as CatalogKind[];
  protected readonly labels = catalogLabels;
  protected readonly kind = signal<CatalogKind>('game-type');
  protected readonly entries = computed(() => this.catalog().filter(entry => entry.kind === this.kind()));
  protected readonly editing = signal<Partial<CatalogEntry> | null>(null);
  protected readonly deleting = signal<CatalogEntry | null>(null);
  protected readonly error = signal('');
  protected readonly busy = signal(false);
  protected readonly parents = computed(() => {
    const kind = this.kind();
    const entries = this.catalog();
    if (kind === 'map') {
      return entries.filter(entry => entry.kind === 'game'
        && entries.some(parent => parent.id === entry.parentId && parent.code === 'shooter'));
    }
    return kind === 'game' || kind === 'event-type' ? entries.filter(entry => entry.kind === 'game-type') : [];
  });

  constructor() { this.load(); }

  protected select(kind: CatalogKind) {
    this.kind.set(kind);
    this.editing.set(null);
    this.deleting.set(null);
    this.error.set('');
  }

  protected open(entry?: CatalogEntry) {
    this.deleting.set(null);
    this.editing.set(entry ? { ...entry } : { kind: this.kind(), name: '', code: '' });
    this.error.set('');
  }

  protected parentLabel(id: number | null) {
    return this.catalog().find(entry => entry.id === id)?.name ?? '—';
  }

  protected save(entry: Partial<CatalogEntry>) {
    this.busy.set(true);
    this.error.set('');
    const { id, ...payload } = entry;
    this.api.send<CatalogEntry>(id ? 'PATCH' : 'POST', id ? 'catalog/' + id : 'catalog', payload).subscribe({
      next: updated => {
        this.catalog.update(rows => [...rows.filter(row => row.id !== updated.id), updated]);
        this.editing.set(null);
        this.busy.set(false);
      },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }

  protected remove(entry: CatalogEntry) {
    this.busy.set(true);
    this.api.send('DELETE', 'catalog/' + entry.id).subscribe({
      next: () => {
        this.catalog.update(rows => rows.filter(row => row.id !== entry.id));
        this.deleting.set(null);
        this.busy.set(false);
      },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }

  private load() {
    this.api.get<CatalogEntry[]>('catalog').subscribe({
      next: entries => this.catalog.set(entries),
      error: error => this.error.set(apiError(error)),
    });
  }
}
