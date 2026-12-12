import { Id } from '../../core/api';

/** Build a readable, shareable dialog URL without changing the active page route. */
export function slug(value: unknown): string {
  return String(value ?? 'detalle').normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'detalle';
}

/** Return the stable query state shared by dialogs and their copyable URLs. */
export function entityQuery(id: Id, title: unknown, mode: 'view' | 'edit' = 'view'): Record<string, string> {
  return { registro: String(id), slug: slug(title), modo: mode };
}

export function entityUrl(resource: string, id: Id, title: unknown, mode: 'view' | 'edit' = 'view', teamId?: Id): string {
  const path = resource === 'events' ? '/' : resource === 'squads' && teamId != null ? `/teams/${teamId}/squads` : `/${resource}`;
  const query = new URLSearchParams(entityQuery(id, title, mode));
  return `${path}?${query.toString()}`;
}
