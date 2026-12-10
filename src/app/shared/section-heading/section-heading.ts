import { Component, input, output } from '@angular/core';
import { ActionButton } from '../action-button/action-button';

/** Provides one consistent collapsible heading for dashboard sections. */
@Component({
  selector: 'ew-section-heading',
  imports: [ActionButton],
  templateUrl: './section-heading.html',
  styleUrl: './section-heading.css',
})
/** Shared section heading component and behavior used across the SPA. */
export class SectionHeading {
  readonly title = input.required<string>();
  readonly expanded = input(false);
  readonly toggle = output<void>();
}
