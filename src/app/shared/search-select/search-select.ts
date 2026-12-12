import { normalizeSearch } from '../data/normalize-search';
import { Component, computed, effect, input, output, signal, untracked } from '@angular/core';
import { FormControl, ReactiveFormsModule } from '@angular/forms';
import { MatAutocompleteModule } from '@angular/material/autocomplete';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';

interface SearchOption { id: number; name: string }

/** Search an assigned catalog and commit only listed values. */
@Component({
  selector: 'ew-search-select',
  imports: [ReactiveFormsModule, MatAutocompleteModule, MatFormFieldModule, MatInputModule],
  templateUrl: './search-select.html',
  styleUrl: './search-select.css',
})
export class SearchSelect {
  readonly label = input.required<string>();
  readonly emptyLabel = input.required<string>();
  readonly options = input.required<readonly SearchOption[]>();
  readonly value = input<number | null>(null);
  readonly valueChange = output<number | null>();
  protected readonly text = new FormControl<number | string | null>(null);
  protected readonly query = signal('');
  protected readonly filtered = computed(() => {
    const term = normalizeSearch(this.query().trim());
    return this.options().filter(item => normalizeSearch(item.name).includes(term));
  });
  protected readonly display = (value: string | number | null): string => typeof value === 'string' ? value
    : this.options().find(option => option.id === value)?.name ?? this.emptyLabel();

  constructor() {
    effect(() => {
      const value = this.value() ?? 0;
      untracked(() => this.text.setValue(value, { emitEvent: false }));
    });
  }

  protected select(id: number) {
    this.valueChange.emit(id === 0 ? null : id);
  }

  protected reset() {
    this.query.set('');
    this.text.setValue(this.value() ?? 0, { emitEvent: false });
  }
}
