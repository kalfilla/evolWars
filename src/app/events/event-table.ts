import { Component, Input, output } from '@angular/core';
import { Icon } from '../icon';
import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { DateLabel } from '../dates';
import { Encounter, eventKey, eventLabels, scopeLabel } from './event';

@Component({
  selector: 'ew-event-table',
  imports: [Icon, MatTooltipModule, DateLabel, MatButtonModule],
  templateUrl: './event-table.html',
})
export class EventTable {
  @Input({ required: true }) items!: Encounter[];
  @Input() upcoming = true;
  readonly select = output<Encounter>();
  readonly labels = eventLabels;
  readonly key = eventKey;
  readonly scope = scopeLabel;
}
