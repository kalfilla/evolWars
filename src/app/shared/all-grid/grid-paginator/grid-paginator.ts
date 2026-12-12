import { MatButtonModule } from '@angular/material/button';
import { Icon } from '../../icon/icon';
import { Component, input, output } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatSelectModule } from '@angular/material/select';
import { MatTooltipModule } from '@angular/material/tooltip';

/** Compact pager shared by every ew-all-grid instance. */
@Component({
  selector: 'ew-grid-paginator',
  imports: [Icon, MatButtonModule, FormsModule, MatFormFieldModule, MatSelectModule, MatTooltipModule],
  templateUrl: './grid-paginator.html',
  styleUrl: './grid-paginator.css',
})
/** Shared grid paginator component and behavior used across the SPA. */
export class GridPaginator {
  readonly page = input.required<number>();
  readonly limit = input.required<number>();
  readonly total = input.required<number>();
  readonly pages = input.required<number>();
  readonly pageChange = output<number>();
  readonly limitChange = output<number>();
  readonly sizes = [10, 20, 50, 100];
  protected changePage(page: number) { this.pageChange.emit(page); }
  protected changeLimit(limit: number) { this.limitChange.emit(limit); }
}
