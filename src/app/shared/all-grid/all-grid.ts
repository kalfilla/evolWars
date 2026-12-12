import { NgTemplateOutlet } from '@angular/common';
import { Component, TemplateRef, computed, input, output, signal } from '@angular/core';
import { GridPaginator } from './grid-paginator/grid-paginator';

/** Template context exposed for each row rendered by the reusable grid. */
interface RowContext<T> { $implicit: T; index?: number }
type DisplayRow<T> = { type: 'group'; key: string; label: string; depth: number } | { type: 'record'; key: string; value: T };

@Component({
  selector: 'ew-all-grid',
  host: {
    '[class.compact-rows]': 'compactRows()',
    '[attr.aria-busy]': 'loading()',
  },
  imports: [NgTemplateOutlet, GridPaginator],
  templateUrl: './all-grid.html',
  styleUrl: './all-grid.css',
})
export class AllGrid<T> {
  readonly label = input.required<string>();
  readonly rows = input.required<readonly T[]>();
  readonly headers = input.required<readonly string[]>();
  readonly headerTemplate = input<TemplateRef<unknown>>();
  readonly detailColumns = input<readonly number[]>([]);
  readonly numericColumns = input<readonly number[]>([]);
  readonly cells = input.required<TemplateRef<RowContext<T>>>();
  readonly actions = input<TemplateRef<RowContext<T>>>();
  readonly identify = input<(row: T) => unknown>(row => row);
  readonly emptyText = input('No se han encontrado registros.');
  readonly loading = input(false);
  readonly paginated = input(true);
  readonly compactRows = input(false);
  readonly groupBy = input<((row: T) => readonly string[]) | null>(null);
  readonly page = input<number | null>(null);
  readonly limit = input(10);
  readonly total = input<number | null>(null);
  readonly anchorId = input<string | null>(null);
  readonly activate = output<T>();
  readonly pageChange = output<number>();
  readonly limitChange = output<number>();
  private readonly localPage = signal(1);
  private readonly localLimit = signal(10);
  protected readonly activePage = computed(() => this.page() ?? this.localPage());
  protected readonly activeLimit = computed(() => this.page() === null ? this.localLimit() : this.limit());
  protected readonly rowTotal = computed(() => this.total() ?? this.rows().length);
  protected readonly pageCount = computed(() => Math.ceil(this.rowTotal() / this.activeLimit()));
  protected readonly visibleRows = computed(() => !this.paginated() || this.total() !== null ? this.rows() :
    this.rows().slice((this.activePage() - 1) * this.activeLimit(), this.activePage() * this.activeLimit()));
  protected readonly columnCount = computed(() => this.headers().length + Number(!!this.actions()));
  protected readonly displayRows = computed<DisplayRow<T>[]>(() => {
    const rows = this.visibleRows();
    const groupBy = this.groupBy();
    if (!groupBy) return rows.map((row, index) => ({ type: 'record', key: this.rowKey(row, index), value: row }));
    const output: DisplayRow<T>[] = [];
    let recordIndex = 0;
    const append = (items: readonly T[], depth: number, prefix: string) => {
      const groups = new Map<string, T[]>();
      for (const row of items) {
        const path = groupBy(row);
        const label = path[depth] || 'Sin clasificar';
        groups.set(label, [...(groups.get(label) ?? []), row]);
      }
      for (const [label, members] of [...groups].sort(([a], [b]) => a.localeCompare(b, 'es', { sensitivity: 'base' }))) {
        const key = `${prefix}/${encodeURIComponent(label)}`;
        output.push({ type: 'group', key: `group:${key}`, label, depth });
        if (depth + 1 < Math.max(...members.map(row => groupBy(row).length))) append(members, depth + 1, key);
        else output.push(...members.map(row => ({ type: 'record' as const, key: this.rowKey(row, recordIndex++), value: row })));
      }
    };
    append(rows, 0, '');
    return output;
  });

  protected setPage(page: number) {
    this.localPage.set(page);
    this.pageChange.emit(page);
    this.scrollToAnchor();
  }

  protected setLimit(limit: number) {
    this.localLimit.set(limit);
    this.localPage.set(1);
    this.limitChange.emit(limit);
    this.pageChange.emit(1);
    this.scrollToAnchor();
  }

  private scrollToAnchor() {
    requestAnimationFrame(() => {
      const target = this.anchorId() ? document.getElementById(this.anchorId()!) : null;
      (target ?? this.hostTable())?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }

  private rowKey(row: T, index: number): string {
    const identity = this.identify()(row);
    return identity !== null && typeof identity !== 'object' ? String(identity) : `row:${index}`;
  }

  private hostTable() { return document.getElementById(`ew-grid-${this.label().replaceAll(' ', '-').toLowerCase()}`); }
}
