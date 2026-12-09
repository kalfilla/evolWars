import { NgTemplateOutlet } from '@angular/common';
import { Component, TemplateRef, computed, input, output } from '@angular/core';

interface RowContext<T> { $implicit: T }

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
  readonly highlightHeader = input(false);
  readonly activate = output<T>();
  protected readonly columnCount = computed(() => this.headers().length + Number(!!this.actions()));
}
