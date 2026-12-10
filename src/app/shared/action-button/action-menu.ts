import { Component } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatMenuModule } from '@angular/material/menu';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Icon } from '../icon/icon';
import { ActionControl } from './action-control';

/** Icon-only action variant that opens a Material menu. */
@Component({
  selector: 'ew-action-menu',
  imports: [MatButtonModule, MatMenuModule, MatTooltipModule, Icon],
  template: `<button matIconButton [type]="type()" [attr.form]="formId()" [disabled]="disabled()" [matMenuTriggerFor]="menu()!"
    [attr.aria-label]="label()" matTooltipPosition="below" [matTooltipShowDelay]="500" [matTooltip]="tooltip() || ''"
    (click)="activated($event)"><ew-icon [name]="icon()" /></button>`,
  styles: [':host{display:inline-flex;align-items:center;vertical-align:middle}button{display:inline-grid;place-items:center;flex:none;width:var(--action-size);height:var(--action-size);padding:0;line-height:1}'],
})
export class ActionMenu extends ActionControl {}
