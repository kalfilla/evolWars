import { Component, ElementRef, computed, input, output, signal, viewChild } from '@angular/core';
import { CdkConnectedOverlay, CdkOverlayOrigin } from '@angular/cdk/overlay';
import { MatButtonModule } from '@angular/material/button';
import { Icon } from '../icon/icon';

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
  children: GroupOption[];
  expanded: boolean;
}

let nextPickerId = 0;

@Component({
  selector: 'ew-group-selector',
  imports: [CdkConnectedOverlay, CdkOverlayOrigin, Icon, MatButtonModule],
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
  private readonly focused = signal<string | null>(null);
  private readonly trigger = viewChild.required<ElementRef<HTMLButtonElement>>('trigger');
  private readonly searchInput = viewChild<ElementRef<HTMLInputElement>>('searchInput');
  private readonly tree = viewChild<ElementRef<HTMLElement>>('tree');

  protected readonly selected = computed(() => {
    const value = this.value();
    return new Set(Array.isArray(value) ? value : value === null ? [] : [value]);
  });
  protected readonly selectedText = computed(() => {
    const ids = this.selected();
    if (ids.size > 1) return `${ids.size} seleccionados`;
    return this.options().find(option => ids.has(option.value))?.label ?? '';
  });
  protected readonly hasKinds = computed(() => {
    const kinds = new Set(this.options().map(item => item.kind));
    return kinds.has('team') && kinds.has('squad');
  });
  protected readonly branches = computed<GroupBranch[]>(() => {
    const term = this.normalize(this.search().trim());
    const matches = (item: GroupOption) => !term || this.normalize(item.label).includes(term);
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
        roots.push({ option, children, expanded: !!term || !this.collapsed().has(team.value) });
      }
    }
    if (this.showSquads()) {
      roots.push(...squads.filter(squad => !attached.has(squad.value) && matches(squad))
        .map(option => ({ option, children: [], expanded: false })));
    }
    return roots;
  });
  private readonly visible = computed(() => this.branches().flatMap(branch =>
    [branch.option, ...(branch.expanded ? branch.children : [])]));
  protected readonly tabStop = computed(() => this.visible().find(item => item.value === this.focused())?.value
    ?? this.visible().find(item => this.selected().has(item.value))?.value ?? this.visible()[0]?.value);

  protected openPicker(event?: Event) {
    event?.preventDefault();
    this.opened.set(true);
  }

  protected focusPicker() {
    requestAnimationFrame(() => {
      if (!this.opened()) return;
      const search = this.searchInput()?.nativeElement;
      if (search) search.focus();
      else this.focusOption(this.tabStop());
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
    this.focusOption(this.tabStop());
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

  protected toggleBranch(value: string) {
    this.collapsed.update(previous => {
      const collapsed = new Set(previous);
      if (collapsed.has(value)) collapsed.delete(value);
      else collapsed.add(value);
      return collapsed;
    });
  }

  protected handleOptionKey(event: KeyboardEvent, option: GroupOption) {
    const options = this.visible();
    const index = options.findIndex(item => item.value === option.value);
    const branch = this.branches().find(item => item.option.value === option.value);
    switch (event.key) {
      case 'ArrowDown': this.focusOption(options[index + 1]?.value); break;
      case 'ArrowUp': this.focusOption(options[index - 1]?.value); break;
      case 'Home': this.focusOption(options[0]?.value); break;
      case 'End': this.focusOption(options.at(-1)?.value); break;
      case 'ArrowRight':
        if (branch?.children.length) {
          if (!branch.expanded) this.toggleBranch(option.value);
          else this.focusOption(branch.children[0].value);
        }
        break;
      case 'ArrowLeft':
        if (branch?.expanded && branch.children.length && !this.search().trim()) this.toggleBranch(option.value);
        else if (option.parentValue) this.focusOption(this.branches()
          .find(item => this.groupKey(item.option.value) === this.groupKey(option.parentValue ?? ''))?.option.value);
        break;
      case ' ':
      case 'Enter':
        if (option.disabled && branch?.children.length) this.toggleBranch(option.value);
        else this.select(option);
        break;
      default: return;
    }
    event.preventDefault();
    event.stopPropagation();
  }

  protected select(option: GroupOption) {
    if (option.disabled) return;
    this.focused.set(option.value);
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

  private focusOption(value?: string) {
    if (!value) return;
    this.focused.set(value);
    this.tree()?.nativeElement.querySelector<HTMLElement>('[data-option="' + CSS.escape(value) + '"]')?.focus();
  }

  private normalize(value: string) {
    return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
  }

  private groupKey(value: string): string {
    return value.replace(/^(?:team|teamId):/, '');
  }
}
