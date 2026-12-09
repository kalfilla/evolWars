import { Component, Input, output } from '@angular/core';
import { AllGrid } from '../shared/all-grid/all-grid';
import { Icon } from '../icon';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { DateLabel } from '../dates';
import { Encounter, eventKey, eventLabels, scopeLabel } from './event';

@Component({
  selector: 'ew-event-table',
  imports: [AllGrid, Icon, MatTooltipModule, DateLabel, MatButtonModule],
  templateUrl: './event-table.html',
})
export class EventTable {
  @Input({ required: true }) items!: Encounter[];
  @Input() upcoming = true;
  readonly select = output<Encounter>();
  private readonly headers = ['Tipo', 'Juego', 'Fecha', 'Rival / descripción', 'Servidor', 'Mapa', 'Equipo / escuadra'];
  readonly upcomingHeaders = [...this.headers, 'Comentarios'];
  readonly pastHeaders = [...this.headers, 'Resultado'];
  readonly labels: Readonly<Record<string, string>> = eventLabels;
  readonly key = eventKey;
  readonly scope = scopeLabel;
}
