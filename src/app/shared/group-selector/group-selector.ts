import { Component, computed, input, output, signal } from '@angular/core';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';

/** Display value used by the searchable and hierarchical Team and Squad selector. */
export interface GroupOption {
  value: string;
  label: string;
  kind?: 'team' | 'squad' | 'other';
  parentValue?: string;
}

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
  readonly showTypeFilter = input(true);
  readonly selectionChange = output<string | string[] | null>();
  readonly search = signal('');
  readonly kindFilter = signal<'all' | 'team' | 'squad'>('all');
  readonly hasTeamAndSquad = computed(() => {
    const kinds = new Set(this.options().map(item => item.kind));
    return kinds.has('team') && kinds.has('squad');
  });
  readonly filtered = computed(() => {
    const term = this.search().trim().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
    const kind = this.kindFilter();
    const items = this.options().filter(item => (kind === 'all' || item.kind === kind) &&
      (!term || item.label.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es').includes(term)));
    const compareLabels = (a: GroupOption, b: GroupOption) => a.label.localeCompare(b.label, 'es', { sensitivity: 'base' });
    const teams = items.filter(item => item.kind === 'team').sort(compareLabels);
    const squads = items.filter(item => item.kind === 'squad').sort(compareLabels);
    const other = items.filter(item => item.kind !== 'team' && item.kind !== 'squad');
    if (!teams.length && !squads.length) return other;
    if (!teams.length) return [...squads, ...other];
    const childrenByTeam = new Map(teams.map(team => [this.groupKey(team.value), [] as GroupOption[]]));
    const orphans: GroupOption[] = [];
    for (const squad of squads) {
      const children = childrenByTeam.get(this.groupKey(squad.parentValue ?? ''));
      if (children) children.push(squad);
      else orphans.push(squad);
    }
    const ordered = teams.flatMap(team => [team, ...(childrenByTeam.get(this.groupKey(team.value)) ?? [])]);
    ordered.push(...orphans, ...other);
    return ordered;
  });

  private groupKey(value: string): string {
    return value.replace(/^(?:team|teamId):/, '');
  }

  select(value: string | string[] | null) { this.selectionChange.emit(value); }
}
