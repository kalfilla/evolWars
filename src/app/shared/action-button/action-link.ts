import { Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Icon } from '../icon/icon';
import { ActionControl } from './action-control';

/** Link action variant with the same accessible label and icon contract as buttons. */
@Component({
  selector: 'ew-action-link',
  imports: [RouterLink, MatButtonModule, MatTooltipModule, Icon],
  template: `
    @if (text()) {
      <a [matButton]="appearance()" [href]="href() || null" [routerLink]="href() ? null : routerLink()"
        [target]="target() || null" [rel]="rel() || null" [attr.aria-label]="label()"
        matTooltipPosition="below" [matTooltipShowDelay]="500" [matTooltip]="tooltip() || ''"
        (click)="activated($event)">
        <span class="action-content" [class.prominent]="prominent()"><ew-icon [name]="icon()" /><span>{{text()}}</span></span>
      </a>
    } @else {
      <a matIconButton [href]="href() || null" [routerLink]="href() ? null : routerLink()"
        [target]="target() || null" [rel]="rel() || null" [attr.aria-label]="label()"
        matTooltipPosition="below" [matTooltipShowDelay]="500" [matTooltip]="tooltip() || ''"
        (click)="activated($event)"><ew-icon [name]="icon()" /></a>
    }
  `,
  styles: [':host{display:inline-flex;align-items:center;vertical-align:middle}.action-content{display:inline-flex;align-items:center;justify-content:center;gap:12px;line-height:1}.action-content.prominent{font-weight:700}'],
})
export class ActionLink extends ActionControl {}
