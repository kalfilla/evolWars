import { Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatMenuModule } from '@angular/material/menu';
import type { MatMenuPanel } from '@angular/material/menu';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Icon } from '../icon/icon';
import { ActionControl } from './action-control';
import { ActionLink } from './action-link';
import { ActionMenu } from './action-menu';

@Component({
  selector: 'ew-action-button',
  host: {
    '[class.prominent]': 'prominent()', '[class.action-success]': 'tone() === "success"',
    '[class.action-danger]': 'tone() === "danger"', '[class.action-warning]': 'tone() === "warning"',
  },
  imports: [MatButtonModule, MatMenuModule, MatTooltipModule, RouterLink, Icon, ActionLink, ActionMenu],
  templateUrl: './action-button.html',
  styleUrl: './action-button.css',
})
/** Shared action button component and behavior used across the SPA. */
export class ActionButton extends ActionControl {}
