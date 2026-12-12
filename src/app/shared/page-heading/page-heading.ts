import { Component, input } from '@angular/core';

/** Aligns the page title and its primary action inside the shared content boundary. */
@Component({
  selector: 'ew-page-heading',
  templateUrl: './page-heading.html',
  styleUrl: './page-heading.css',
})
export class PageHeading {
  readonly title = input.required<string>();
  readonly headingId = input<string | null>(null);
}
