import { tap } from 'rxjs';
import { Api } from '../../core/api';
import { Encounter, eventPath } from './event';

/** Requests and downloads an iCalendar file for a selected event. */
export function downloadIcs(api: Api, event: Encounter) {
  return api.download(eventPath(event) + '/ics').pipe(tap(blob => {
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = 'evolwars.ics';
    anchor.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }));
}
