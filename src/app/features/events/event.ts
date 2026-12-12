import type { GameField, GameFieldValues } from './game-fields/game-fields';
import { Id, sameId } from '../../core/api';
import { parseInstant } from '../../shared/date-time/date-utils';

export type EventType = 'war' | 'training' | 'other';
export type Attendance = 'confirmed' | 'declined';
export const eventLabels: Record<EventType, string> = { war: 'War', training: 'Entrenamiento', other: 'Otro' };
export const attendanceLabels: Record<Attendance, string> = {
  confirmed: 'Disponible', declined: 'No disponible',
};
export const frequencies = { weekly: 'Semanal', biweekly: 'Quincenal', monthly: 'Mensual', yearly: 'Anual' } as const;
export type Frequency = keyof typeof frequencies;
export const weekdays = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
/** Recurrence input accepted by the event editor and calendar API. */
export interface Recurrence { frequency: Frequency; days: number[]; until: string }
export interface EventScope {
  id: Id;
  kind: 'team' | 'squad';
  name: string;
  parentId: Id | null;
  parentName: string | null;
}

export interface Encounter {
  id: Id;
  seriesId?: Id;
  type: EventType;
  title: string;
  matchMode?: 'official' | 'pcw' | null;
  gameId?: number | null;
  gameName?: string | null;
  eventTypeId?: number | null;
  eventTypeName?: string | null;
  mapId?: number | null;
  serverId?: number | null;
  difficultyId?: number | null;
  difficulty?: string;
  startsAt: string;
  endsAt: string;
  opponent?: string;
  description?: string;
  server?: string;
  map?: string;
  scopes: EventScope[];
  fieldSchema?: GameField[];
  eventFields?: GameFieldValues;
  canOrganize?: boolean;
  canEdit?: boolean;
  canRecordResult?: boolean;
  comments?: string;
  status: 'draft' | 'published' | 'cancelled';
  recurrence?: Recurrence;
  attendance?: Attendance;
  lineup?: { userId: Id; displayName: string }[];
  canRespond?: boolean;
  roundsWon?: number | null;
  roundsLost?: number | null;
}

export const eventPath = (event: Encounter) => 'events/' + encodeURIComponent(event.id);
export function eventKey(event: Encounter) {
  return String(event.id);
}

export function scopeLabel(event: Encounter) {
  return event.scopes.map(scope => scope.parentName ? scope.parentName + ' – ' + scope.name : scope.name).join(', ') || '—';
}

export function externalLinks(event: Encounter) {
  const start = parseInstant(event.startsAt);
  const end = parseInstant(event.endsAt);
  if (!Number.isFinite(+start) || !Number.isFinite(+end)) return null;
  const compact = (date: Date) => date.toISOString().replace(/[-:]|\.\d{3}/g, '');
  const location = [event.server, event.map].filter(Boolean).join(' · ');
  const description = [event.description, event.comments].filter(Boolean).join('\n\n');
  const google = new URLSearchParams({
    action: 'TEMPLATE', text: event.title, dates: compact(start) + '/' + compact(end),
    details: description, location,
  });
  const outlook = new URLSearchParams({
    path: '/calendar/action/compose', rru: 'addevent', subject: event.title,
    startdt: start.toISOString(), enddt: end.toISOString(), body: description, location,
  });
  return {
    google: 'https://calendar.google.com/calendar/render?' + google,
    outlook: 'https://outlook.live.com/calendar/0/deeplink/compose?' + outlook,
  };
}

export function mayUseSquad(userMemberships: import('../../core/api').Membership[], squad: { id: Id; teamId?: Id }) {
  return userMemberships.some(m =>
    (sameId(m.squadId, squad.id) && m.role !== 'member') ||
    (m.squadId == null && sameId(m.teamId, squad.teamId) && ['admin', 'owner'].includes(m.role)));
}
