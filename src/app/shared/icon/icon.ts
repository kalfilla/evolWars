import { Component, input } from '@angular/core';

const paths = {
  home: 'm3 10 9-7 9 7v11h-7v-7h-4v7H3z',
  events: 'M4 5h16v16H4zM8 3v4m8-4v4M4 10h16m-11 5h2m3 0h2',
  calendar: 'M4 5h16v16H4zM8 3v4m8-4v4M4 10h16M8 14h2m4 0h2m-8 3h2m4 0h2',
  users: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m18 0v-2a4 4 0 0 0-3-4M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm4-4a4 4 0 0 1 0 8',
  teams: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Zm-3-10 2 2 4-4',
  squads: 'M9 3h6v5H9zM3 16h6v5H3zm12 0h6v5h-6zM12 8v4m-6 4v-4h12v4',
  stats: 'M3 3v18h18M8 16v-4m5 4V8m5 8V5',
  notices: 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0',
  admin: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Zm-4-9 1-5 3 3 3-3 1 5z',
  masters: 'M4 4h16v16H4zm0 6h16M9 4v16',
  sun: 'M12 2v2m0 16v2M2 12h2m16 0h2M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2m-2 5a5 5 0 1 1-10 0 5 5 0 0 1 10 0Z',
  moon: 'M20.9 13.3A9 9 0 0 1 10.7 3.1a9 9 0 1 0 10.2 10.2Z',
  more: 'M5 12h.01M12 12h.01M19 12h.01',
  menu: 'M3 6h18M3 12h18M3 18h18',
  edit: 'm4 16-1 5 5-1L21 7l-4-4zm10-10 4 4',
  copy: 'M8 8h12v13H8zM4 16H3V3h13v1',
  login: 'M12 3h7v18h-7m-2-14 5 5-5 5m5-5H3',
  logout: 'M9 21H4V3h5m5 4 5 5-5 5m5-5H9',
  up: 'm6 11 6-6 6 6m-6-6v15',
  add: 'M12 3v18M3 12h18',
  addRecord: 'M12 2.5a9.5 9.5 0 1 0 9.5 9.5A9.5 9.5 0 0 0 12 2.5Zm0 5v9m-4.5-4.5h9',
  alertCritical: 'M12 2 22 20H2L12 2Zm0 6v5m0 3v.01',
  alertImportant: 'M12 2 22 20H2L12 2Zm0 6v5m0 3v.01',
  readNotice: 'M3 12s3.5-6 9-6 9 6 9 6-3.5 6-9 6-9-6-9-6Zm6-1 3 3 6-7',
  noticeRead: 'M12 2.5 14.8 4l3.2-.1.9 3.1 2.3 2.2-1.1 3 1.1 3-2.3 2.2-.9 3.1-3.2-.1-2.8 1.5-2.8-1.5-3.2.1-.9-3.1L2.8 15l1.1-3-1.1-3 2.3-2.2L6 3.7l3.2.1L12 2.5Zm-4 9.5 2.5 2.5L16.5 8',
  convert: 'M3 7h17m-4-4 4 4-4 4M21 17H4m4-4-4 4 4 4',
  view: 'M2 12s4-6 10-6 10 6 10 6-4 6-10 6S2 12 2 12zM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
  list: 'M4 5h16M4 12h16M4 19h16',
  collapse: 'm6 9 6 6 6-6',
  expand: 'm6 15 6-6 6 6',
  check: 'm4 12 5 5L20 6',
  clock: 'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
  history: 'M3 11a9 9 0 1 1 2 7m-2-2v-5h5m4-4v5l3 2',
  reset: 'M3 12a9 9 0 1 1 2 6m-2-6V6m0 6h6',
  close: 'm6 6 12 12M18 6 6 18',
  download: 'M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5',
  link: 'M10 13a5 5 0 0 0 7.07 0l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71M14 11a5 5 0 0 0-7.07 0l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71',
  left: 'm15 6-6 6 6 6',
  right: 'm9 6 6 6-6 6',
  delete: 'M3 6h18m-16 0 1 15h12l1-15M9 6V3h6v3m-5 4v7m4-7v7',
  scanDelete: 'M3 6h18m-16 0 1 15h12l1-15M9 6V3h6v3M4 4l16 16',
  mail: 'M3 5h18v14H3zm0 1 9 7 9-7',
  search: 'm16 16 5 5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0z',
  image: 'M3 4h18v16H3zm0 13 5-5 4 4 3-3 6 6M16 8h1',
  crosshair: 'M12 2v5m0 10v5M2 12h5m10 0h5M19 12a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z',
  flame: 'M12 2c2 4-1 6 2 9l2-3c3 2 4 5 4 7a8 8 0 0 1-16 0c0-3 2-6 4-8 0 3 2 4 2 4 2-3 2-6 2-9Z',
  pulse: 'M2 12h5l3-7 4 14 3-7h5',
  bold: 'M7 4h6a4 4 0 0 1 0 8H7zm0 8h7a4 4 0 0 1 0 8H7z',
  italic: 'M14 4h6M4 20h6m6-16L8 20',
  quote: 'M4 5h7v7H5v3h4v4H3v-8a6 6 0 0 1 1-6Zm11 0h7v7h-6v3h4v4h-6v-8a6 6 0 0 1 1-6Z',
  key: 'M21 2l-2 2m-6.2 6.2a5 5 0 1 1-7.1 0 5 5 0 0 1 7.1 0ZM14 10l7-7m-3 3 3 3',
} as const;

export type IconName = keyof typeof paths;

@Component({
  selector: 'ew-icon',
  templateUrl: './icon.html',
  styleUrl: './icon.css',
})
/** Shared icon component and behavior used across the SPA. */
export class Icon {
  readonly name = input.required<IconName>();
  readonly paths = paths;
}
