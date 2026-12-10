import { Component, Input, output } from '@angular/core';
import { ActionButton } from '../shared/action-button/action-button';
import { AllGrid } from '../shared/all-grid/all-grid';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { DateLabel } from '../dates';
import { Encounter, eventKey, eventLabels, scopeLabel } from './event';

@Component({
  selector: 'ew-event-table',
  imports: [AllGrid, ActionButton, MatTooltipModule, DateLabel, MatButtonModule],
  templateUrl: './event-table.html',
})
export class EventTable {
  @Input({ required: true }) items!: Encounter[];
  @Input() upcoming = true;
  @Input() groupBy: 'day' | 'game' | 'team' | 'squad' | '' = '';
  readonly select = output<Encounter>();
  private readonly headers = ['Tipo', 'Juego', 'Fecha', 'Rival / descripción', 'Servidor', 'Mapa', 'Team', 'Squad'];
  readonly upcomingHeaders = [...this.headers, 'Comentarios'];
  readonly pastHeaders = [...this.headers, 'Resultado'];
  readonly labels: Readonly<Record<string, string>> = eventLabels;
  readonly key = eventKey;
  readonly scope = scopeLabel;
  readonly groupLabel = (event: Encounter) => {
    switch (this.groupBy) {
      case 'day': return new Date(event.startsAt).toLocaleDateString('es-ES', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
      case 'game': return event.gameName || 'Sin juego';
      case 'team': return event.teamName || 'Sin team';
      case 'squad': return event.squadName || 'Sin squad';
      default: return '';
    }
  };
}
