import { NgTemplateOutlet } from '@angular/common';
import { Component, TemplateRef, computed, input, output } from '@angular/core';

interface RowContext<T> { $implicit: T; index?: number }
type DisplayRow<T> = { type: 'group'; key: string; label: string; depth: number } | { type: 'record'; key: string; value: T };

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
  readonly groupBy = input<((row: T) => readonly string[]) | null>(null);
  readonly activate = output<T>();
  protected readonly columnCount = computed(() => this.headers().length + Number(!!this.actions()));
  protected readonly displayRows = computed<DisplayRow<T>[]>(() => {
    const rows = this.rows();
    const groupBy = this.groupBy();
    if (!groupBy) return rows.map(row => ({ type: 'record', key: String(this.identify()(row)), value: row }));
    const output: DisplayRow<T>[] = [];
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
        else output.push(...members.map(row => ({ type: 'record' as const, key: String(this.identify()(row)), value: row })));
      }
    };
    append(rows, 0, '');
    return output;
  });
}
