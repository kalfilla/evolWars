import { NgTemplateOutlet } from '@angular/common';
import { Component, TemplateRef, computed, input, output } from '@angular/core';

interface RowContext<T> { $implicit: T; index?: number }
type DisplayRow<T> = { type: 'group'; key: string; label: string } | { type: 'record'; key: string; value: T };

@Component({
  selector: 'ew-all-grid',
  imports: [NgTemplateOutlet],
  templateUrl: './all-grid.html',
  styleUrl: './all-grid.css',
})
export class AllGrid<T> {
  readonly label = input.required<string>();
  readonly rows = input.required<readonly T[]>();
  readonly headers = input.required<readonly string[]>();
  readonly cells = input.required<TemplateRef<RowContext<T>>>();
  readonly actions = input<TemplateRef<RowContext<T>>>();
  readonly identify = input<(row: T) => unknown>(row => row);
  readonly emptyText = input('No se han encontrado registros.');
  readonly groupBy = input<((row: T) => string) | null>(null);
  readonly activate = output<T>();
  protected readonly columnCount = computed(() => this.headers().length + Number(!!this.actions()));
  protected readonly displayRows = computed<DisplayRow<T>[]>(() => {
    const rows = this.rows();
    const groupBy = this.groupBy();
    if (!groupBy) return rows.map(row => ({ type: 'record', key: String(this.identify()(row)), value: row }));
    const grouped = new Map<string, T[]>();
    for (const row of rows) {
      const label = groupBy(row) || 'Sin clasificar';
      grouped.set(label, [...(grouped.get(label) ?? []), row]);
    }
    return [...grouped].sort(([a], [b]) => a.localeCompare(b, 'es')).flatMap(([label, items]) => [
      { type: 'group' as const, key: 'group:' + label, label },
      ...items.map(row => ({ type: 'record' as const, key: String(this.identify()(row)), value: row })),
    ]);
  });
}
