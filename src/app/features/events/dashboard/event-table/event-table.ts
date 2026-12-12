import { Icon } from '../../../../shared/icon/icon';
import { Component, computed, input, output } from '@angular/core';
import { AllGrid } from '../../../../shared/all-grid/all-grid';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { DateLabel } from '../../../../shared/date-time/date-utils';
import { Encounter, eventKey, eventLabels, scopeLabel } from '../../event';

@Component({
  selector: 'ew-event-table',
  imports: [AllGrid, Icon, MatTooltipModule, DateLabel, MatButtonModule],
  templateUrl: './event-table.html',
  styleUrl: './event-table.css',
})
/** Adapts upcoming or finished events into the shared sortable and pageable grid. */
export class EventTable {
  readonly items = input.required<Encounter[]>();
  readonly upcoming = input(true);
  readonly groupBy = input<('day' | 'game' | 'team' | 'squad')[]>([]);
  readonly page = input<number | null>(null);
  readonly limit = input(10);
  readonly total = input<number | null>(null);
  readonly loading = input(false);
  readonly anchorId = input<string | null>(null);
  readonly pageChange = output<number>();
  readonly limitChange = output<number>();
  readonly select = output<Encounter>();
  readonly recordResult = output<Encounter>();
  readonly edit = output<Encounter>();
  private readonly headers = ['Tipo', 'Juego', 'Fecha', 'Evento', 'Servidor', 'Mapa', 'Team', 'Squad'];
  readonly upcomingHeaders = [...this.headers, 'Comentarios'];
  readonly pastHeaders = [...this.headers, 'Resultado'];
  readonly labels: Readonly<Record<string, string>> = eventLabels;
  readonly key = eventKey;
  readonly scope = scopeLabel;
  readonly groupPath = computed(() => {
    const selected = this.groupBy();
    return (event: Encounter) => selected.map(group => {
      switch (group) {
        case 'day': return new Date(event.startsAt).toLocaleDateString('es-ES', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        case 'game': return event.gameName || 'Sin juego';
        case 'team': return this.teams(event) || '—';
        case 'squad': return this.squads(event) || '—';
      }
    });
  });
  protected teams(event: Encounter): string {
    return [...new Set(event.scopes.map(scope => scope.parentName ?? scope.name))].join(', ');
  }

  protected squads(event: Encounter): string {
    return event.scopes.filter(scope => scope.kind === 'squad').map(scope => scope.name).join(', ');
  }

}
