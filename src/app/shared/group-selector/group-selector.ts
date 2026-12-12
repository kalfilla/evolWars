import { Component, ElementRef, computed, input, output, signal, viewChild } from '@angular/core';
import { CdkConnectedOverlay, CdkOverlayOrigin } from '@angular/cdk/overlay';
import { CdkTreeModule } from '@angular/cdk/tree';
import { MatButtonModule } from '@angular/material/button';
import { Icon } from '../icon/icon';
import { normalizeSearch } from '../data/normalize-search';

export interface GroupOption {
  value: string;
  label: string;
  kind?: 'team' | 'squad' | 'other';
  parentValue?: string;
  disabled?: boolean;
  exclusive?: boolean;
}

interface GroupBranch {
  option: GroupOption;
  children: GroupBranch[];
  expanded: boolean;
}

let nextPickerId = 0;

@Component({
  selector: 'ew-group-selector',
  imports: [CdkConnectedOverlay, CdkOverlayOrigin, CdkTreeModule, Icon, MatButtonModule],
  templateUrl: './group-selector.html',
  styleUrl: './group-selector.css',
})
export class GroupSelector {
  readonly label = input('Team o squad');
  readonly options = input.required<readonly GroupOption[]>();
  readonly value = input<string | string[] | null>(null);
  readonly multiple = input(false);
  readonly searchable = input(true);
  readonly disabled = input(false);
  readonly required = input(false);
  readonly showTypeFilter = input(true);
  readonly selectionChange = output<string | string[] | null>();

  protected readonly pickerId = 'ew-group-picker-' + nextPickerId++;
  protected readonly opened = signal(false);
  protected readonly search = signal('');
  protected readonly filtering = signal(false);
  protected readonly showTeams = signal(true);
  protected readonly showSquads = signal(true);
  private readonly collapsed = signal<ReadonlySet<string>>(new Set());
  private readonly trigger = viewChild.required<ElementRef<HTMLButtonElement>>('trigger');
  private readonly searchInput = viewChild<ElementRef<HTMLInputElement>>('searchInput');
  private readonly tree = viewChild('tree', { read: ElementRef<HTMLElement> });

  protected readonly selected = computed(() => {
    const value = this.value();
    return new Set(Array.isArray(value) ? value : value === null ? [] : [value]);
  });
  protected readonly selectedText = computed(() => {
    const ids = this.selected();
    return this.options().filter(option => ids.has(option.value)).map(option => this.optionLabel(option)).join(', ');
  });
  protected readonly hasKinds = computed(() => {
    const kinds = new Set(this.options().map(item => item.kind));
    return kinds.has('team') && kinds.has('squad');
  });
  protected readonly branches = computed<GroupBranch[]>(() => {
    const term = normalizeSearch(this.search().trim());
    const matches = (item: GroupOption) => !term || normalizeSearch(item.label).includes(term);
    const byLabel = (a: GroupOption, b: GroupOption) => a.label.localeCompare(b.label, 'es', { sensitivity: 'base' });
    const options = this.options();
    const teams = options.filter(item => item.kind === 'team').sort(byLabel);
    const squads = options.filter(item => item.kind === 'squad').sort(byLabel);
    const attached = new Set<string>();
    const roots = options.filter(item => item.kind !== 'team' && item.kind !== 'squad' && matches(item))
      .map(option => ({ option, children: [], expanded: false } as GroupBranch));
    for (const team of teams) {
      const teamMatches = matches(team);
      const children = this.showSquads() ? squads.filter(squad => this.groupKey(squad.parentValue ?? '') === this.groupKey(team.value)
        && (teamMatches || matches(squad))) : [];
      if (this.showTeams() && teamMatches || children.length) {
        children.forEach(squad => attached.add(squad.value));
        const option = this.showTeams() ? team : { ...team, disabled: true };
        roots.push({ option, children: children.map(child => ({ option: child, children: [], expanded: false })),
          expanded: !!term || !this.collapsed().has(team.value) });
      }
    }
    if (this.showSquads()) {
      roots.push(...squads.filter(squad => !attached.has(squad.value) && matches(squad))
        .map(option => ({ option, children: [], expanded: false })));
    }
    return roots;
  });
  protected readonly childrenOf = (branch: GroupBranch) => branch.children;
  protected readonly branchKey = (branch: GroupBranch) => branch.option.value;

  protected optionLabel(option: GroupOption): string {
    const parent = option.parentValue && this.options().find(item => item.kind === 'team'
      && this.groupKey(item.value) === this.groupKey(option.parentValue ?? ''));
    return parent ? parent.label + ' – ' + option.label : option.label;
  }

  protected readonly overlayWidth = signal(384);

  protected openPicker(event?: Event) {
    event?.preventDefault();
    const minimum = 24 * parseFloat(getComputedStyle(document.documentElement).fontSize);
    this.overlayWidth.set(Math.min(window.innerWidth - 32, Math.max(this.trigger().nativeElement.offsetWidth, minimum)));
    this.opened.set(true);
  }

  protected focusPicker() {
    requestAnimationFrame(() => {
      if (!this.opened()) return;
      const search = this.searchInput()?.nativeElement;
      if (search) search.focus();
      else this.focusFirstOption();
    });
  }

  protected closePicker(restoreFocus = true) {
    this.opened.set(false);
    this.search.set('');
    this.filtering.set(false);
    if (restoreFocus) this.trigger().nativeElement.focus();
  }

  protected focusOptions(event: Event) {
    event.preventDefault();
    this.focusFirstOption();
  }

  protected handlePickerKey(event: KeyboardEvent) {
    if (event.key === 'Escape') {
      event.preventDefault();
      event.stopPropagation();
      if (this.filtering()) {
        this.filtering.set(false);
        this.searchInput()?.nativeElement.focus();
      } else {
        this.closePicker();
      }
    }
  }

  protected leavePicker(event: FocusEvent) {
    const panel = event.currentTarget as HTMLElement;
    if (event.relatedTarget instanceof Node && !panel.contains(event.relatedTarget)
      && !this.trigger().nativeElement.contains(event.relatedTarget)) this.closePicker(false);
  }

  protected rememberExpansion(value: string, expanded: boolean) {
    if (this.search().trim() || expanded === !this.collapsed().has(value)) return;
    this.collapsed.update(previous => {
      const collapsed = new Set(previous);
      if (expanded) collapsed.delete(value);
      else collapsed.add(value);
      return collapsed;
    });
  }

  protected select(option: GroupOption) {
    if (option.disabled) return;
    if (!this.multiple()) {
      this.selectionChange.emit(option.value);
      this.closePicker();
      return;
    }
    const ids = new Set(this.selected());
    if (ids.has(option.value)) ids.delete(option.value);
    else {
      if (option.exclusive) ids.clear();
      else this.options().filter(item => item.exclusive).forEach(item => ids.delete(item.value));
      ids.add(option.value);
    }
    this.selectionChange.emit([...ids]);
  }

  private focusFirstOption() {
    (this.tree()?.nativeElement as HTMLElement | undefined)?.querySelector<HTMLElement>('[role="treeitem"]')?.focus();
  }

  private groupKey(value: string): string {
    return value.replace(/^(?:team|teamId):/, '');
  }
}
