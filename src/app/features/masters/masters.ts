import { GameFieldEditor } from './game-field-editor/game-field-editor';
import { GameField } from '../events/game-fields/game-fields';
import { Feedback } from '../../shared/feedback/feedback';
import { MatDialog } from '@angular/material/dialog';
import { Confirmation } from '../../shared/dialog/confirmation/confirmation';
import { PageHeading } from '../../shared/page-heading/page-heading';
import { Icon } from '../../shared/icon/icon';
import { Component, computed, inject, signal } from '@angular/core';
import { AllGrid } from '../../shared/all-grid/all-grid';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Api, apiError } from '../../core/api';
import { delta } from '../../shared/data/delta';
import { CatalogEntry, CatalogKind, catalogLabels } from './catalog';

@Component({
  imports: [Feedback, PageHeading, AllGrid, Icon, FormsModule, MatButtonModule, MatFormFieldModule, MatInputModule, MatSelectModule, MatTooltipModule],
  templateUrl: './masters.html',
  styleUrl: './masters.css',
})
/** Maintains the game's shared map, server, and event-type catalogs. */
export class Masters {
  private readonly dialogs = inject(MatDialog);
  readonly headers = ['Nombre', 'Código', 'Relacionado con'];
  readonly identify = (entry: CatalogEntry) => entry.id;
  private readonly api = inject(Api);
  protected readonly catalog = signal<CatalogEntry[]>([]);
  protected readonly kinds = Object.keys(catalogLabels) as CatalogKind[];
  protected readonly labels = catalogLabels;
  protected readonly kind = signal<CatalogKind>('game-type');
  protected readonly parentFilter = signal<number | null>(null);
  protected readonly entryFilter = signal<number | null>(null);
  protected readonly entries = computed(() => this.catalog().filter(entry => entry.kind === this.kind()
    && (this.parentFilter() === null || entry.parentId === this.parentFilter())
    && (this.entryFilter() === null || entry.id === this.entryFilter())));
  protected readonly drafts = signal<Partial<CatalogEntry>[]>([]);
  protected readonly parentKind = computed<CatalogKind | null>(() => this.kind() === 'map' ? 'game'
    : this.kind() === 'game' || this.kind() === 'event-type' ? 'game-type' : null);
  protected readonly relatedParent = computed(() => this.parentFilter()
    ?? this.catalog().find(row => row.id === this.entryFilter())?.parentId ?? null);
  protected readonly canSaveBatch = computed(() => {
    const rows = this.drafts().filter(row => this.started(row));
    return rows.length > 0 && rows.every(row => this.complete(row));
  });
  protected readonly childKinds = computed<CatalogKind[]>(() => this.kind() === 'game-type'
    ? ['game', 'event-type'] : this.kind() === 'game' ? ['map'] : []);
  protected readonly editing = signal<Partial<CatalogEntry> | null>(null);
  protected readonly error = signal('');
  protected readonly busy = signal(false);
  protected readonly loading = signal(true);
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
    this.parentFilter.set(null);
    this.entryFilter.set(null);
    this.drafts.set([]);
    this.editing.set(null);
    this.error.set('');
  }

  protected open(entry?: CatalogEntry) {
    this.editing.set(entry ? { ...entry } : null);
    this.drafts.set(entry ? [] : [this.blank()]);
    this.error.set('');
  }

  protected parentLabel(id: number | null) {
    return this.catalog().find(entry => entry.id === id)?.name ?? '—';
  }

  protected navigate(kind: CatalogKind, parent?: number | null, only?: number | null) {
    this.select(kind);
    this.parentFilter.set(parent ?? null);
    this.entryFilter.set(only ?? null);
  }

  private blank(): Partial<CatalogEntry> {
    return { kind: this.kind(), name: '', code: '', parentId: this.parentFilter() };
  }

  protected complete(row: Partial<CatalogEntry>) {
    return !!row.name?.trim() && (!this.parentKind() || row.parentId != null)
      && (!['game', 'event-type', 'game-type', 'priority'].includes(this.kind()) || !!row.code?.trim());
  }

  protected started(row: Partial<CatalogEntry>) {
    return !!row.name?.trim() || !!row.code?.trim() || row.parentId !== this.parentFilter();
  }

  protected draftChanged() {
    this.drafts.update(rows => rows.length < 100 && this.complete(rows.at(-1)!) ? [...rows, this.blank()] : [...rows]);
  }

  protected saveBatch() {
    const rows = this.drafts().filter(row => this.started(row));
    if (!rows.length || rows.some(row => !this.complete(row))) return;
    this.busy.set(true);
    this.error.set('');
    this.api.send<CatalogEntry[]>('POST', 'catalog/batch', { entries: rows }).subscribe({
      next: entries => {
        this.catalog.update(rows => [...rows, ...entries]);
        this.drafts.set([]);
        this.busy.set(false);
      },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }

  protected save(entry: Partial<CatalogEntry>) {
    const original = this.catalog().find(row => row.id === entry.id);
    if (!original) return;
    const payload = delta({ name: original.name, code: original.code, parentId: original.parentId }, { name: entry.name, code: entry.code, parentId: entry.parentId });
    if (!Object.keys(payload).length) { this.editing.set(null); return; }
    this.busy.set(true);
    this.error.set('');
    this.api.send<CatalogEntry>('PATCH', 'catalog/' + entry.id, payload).subscribe({
      next: updated => {
        this.catalog.update(rows => [...rows.filter(row => row.id !== updated.id), updated]);
        this.editing.set(null);
        this.busy.set(false);
      },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }

  protected configureFields(entry: CatalogEntry) {
    this.api.get<{ fields: GameField[] }>('games/' + entry.id + '/event-fields').subscribe({
      next: ({ fields }) => this.dialogs.open(GameFieldEditor, {
        data: { id: entry.id, name: entry.name, fields }, width: 'var(--dialog-form-width)', disableClose: true,
      }),
      error: error => this.error.set(apiError(error)),
    });
  }

  protected async remove(entry: CatalogEntry) {
    if (this.busy() || !await Confirmation.ask(this.dialogs, {
      title: 'Eliminar registro', message: `¿Eliminar ${entry.name}?`, action: 'Eliminar',
    })) return;
    this.busy.set(true);
    this.api.send('DELETE', 'catalog/' + entry.id).subscribe({
      next: () => {
        this.catalog.update(rows => rows.filter(row => row.id !== entry.id));
        this.busy.set(false);
      },
      error: error => { this.error.set(apiError(error)); this.busy.set(false); },
    });
  }

  private load() {
    this.loading.set(true);
    this.api.get<CatalogEntry[]>('catalog').subscribe({
      next: entries => { this.catalog.set(entries); this.loading.set(false); },
      error: error => { this.error.set(apiError(error)); this.loading.set(false); },
    });
  }
}
