import { Component, input } from '@angular/core';
import type { BootstrapIconsId } from 'bootstrap-icons/font/bootstrap-icons';

export const iconGlyphs = {
  home: 'house-door-fill',
  events: 'calendar-event-fill',
  calendar: 'calendar3',
  users: 'people-fill',
  teams: 'shield-fill-check',
  squads: 'diagram-3-fill',
  stats: 'bar-chart-line-fill',
  notices: 'bell-fill',
  admin: 'shield-lock-fill',
  masters: 'table',
  sun: 'sun-fill',
  moon: 'moon-fill',
  more: 'three-dots',
  menu: 'list',
  edit: 'pencil-fill',
  copy: 'copy',
  login: 'box-arrow-in-right',
  logout: 'box-arrow-right',
  up: 'arrow-up',
  add: 'plus-lg',
  addRecord: 'plus-circle-fill',
  alertCritical: 'exclamation-triangle-fill',
  alertImportant: 'exclamation-diamond-fill',
  readNotice: 'envelope-open-fill',
  noticeRead: 'patch-check-fill',
  convert: 'arrow-left-right',
  view: 'eye-fill',
  list: 'list-ul',
  collapse: 'chevron-down',
  expand: 'chevron-up',
  check: 'check-lg',
  clock: 'clock-fill',
  history: 'clock-history',
  reset: 'arrow-counterclockwise',
  close: 'x-lg',
  download: 'download',
  link: 'link-45deg',
  left: 'chevron-left',
  right: 'chevron-right',
  delete: 'trash3-fill',
  scanDelete: 'trash3',
  mail: 'envelope-fill',
  search: 'search',
  image: 'image-fill',
  crosshair: 'crosshair',
  flame: 'fire',
  pulse: 'activity',
  bold: 'type-bold',
  italic: 'type-italic',
  quote: 'quote',
  key: 'key-fill',
  filter: 'funnel-fill',
  next: 'chevron-right',
  code: 'code-slash',
} as const satisfies Record<string, BootstrapIconsId>;

export type IconName = keyof typeof iconGlyphs;

@Component({
  selector: 'ew-icon',
  templateUrl: './icon.html',
  styleUrl: './icon.css',
})
/** Shared icon component and behavior used across the SPA. */
export class Icon {
  readonly name = input.required<IconName>();
  protected readonly glyphs = iconGlyphs;
}
