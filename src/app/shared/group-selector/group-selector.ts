import { Component, computed, input, output, signal } from '@angular/core';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';

/** Display value used by the searchable Team and Squad selector. */
export interface GroupOption { value: string; label: string }

/** Searchable and reusable Team/Squad selector for single and multiple-scope workflows. */
@Component({
  selector: 'ew-group-selector',
  imports: [MatFormFieldModule, MatInputModule, MatSelectModule],
  templateUrl: './group-selector.html',
  styleUrl: './group-selector.css',
})
export class GroupSelector {
  readonly label = input('Team / Squad');
  readonly options = input.required<readonly GroupOption[]>();
  readonly value = input<string | string[] | null>(null);
  readonly multiple = input(false);
  readonly searchable = input(true);
  readonly disabled = input(false);
  readonly required = input(false);
  readonly selectionChange = output<string | string[] | null>();
  readonly search = signal('');
  readonly filtered = computed(() => {
    const term = this.search().trim().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
    return this.options().filter(item => !term || item.label.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es').includes(term));
  });
  select(value: string | string[] | null) { this.selectionChange.emit(value); }
}
