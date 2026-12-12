import { MatTooltipModule } from '@angular/material/tooltip';
import { MatButtonModule } from '@angular/material/button';
import { Icon } from '../icon/icon';
import { Component, input, output } from '@angular/core';

/** Provides one consistent collapsible heading for dashboard sections. */
@Component({
  selector: 'ew-section-heading',
  imports: [Icon, MatButtonModule, MatTooltipModule],
  templateUrl: './section-heading.html',
  styleUrl: './section-heading.css',
})
/** Shared section heading component and behavior used across the SPA. */
export class SectionHeading {
  readonly title = input.required<string>();
  readonly expanded = input(false);
  readonly toggle = output<void>();
}
