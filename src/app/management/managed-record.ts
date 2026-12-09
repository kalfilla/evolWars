import type { Id } from '../api';

export type Resource = 'users' | 'teams' | 'squads' | 'announcements';
export type Value = string | number | boolean | number[] | null;
export interface RecordItem { id: Id; [key: string]: Value | undefined }
interface Field { key: string; label: string; required?: boolean; type?: 'text' | 'email' | 'long' | 'boolean' | 'number' | 'password' | 'datetime-local' | 'role' }
const name: Field = { key: 'name', label: 'Nombre', required: true };
export const fields: Record<Resource, Field[]> = {
  users: [
    { key: 'username', label: 'Usuario', required: true },
    { key: 'displayName', label: 'Nombre visible' }, { key: 'email', label: 'Correo', type: 'email', required: true },
    { key: 'globalRole', label: 'Rol global', type: 'role' },
    { key: 'active', label: 'Activo', type: 'boolean' },
    { key: 'password', label: 'Nueva contraseña (mín. 12 caracteres)', type: 'password' },
    { key: 'googleSubject', label: 'Identificador de Google' },
  ],
  teams: [name],
  squads: [name, { key: 'teamId', label: 'Team (ID)', required: true, type: 'number' }],
  announcements: [
    { key: 'title', label: 'Título', required: true }, { key: 'body', label: 'Texto', type: 'long', required: true },
    { key: 'priority', label: 'Prioridad (0 a 2)', type: 'number' },
    { key: 'expiresAt', label: 'Caducidad', type: 'datetime-local' },
  ],
};
export const itemTitle = (item: RecordItem) => item['name'] || item['title'] || item['username'] || item.id;
export const resourcePath = (resource: Resource, id: Id) => resource + '/' + encodeURIComponent(id);
