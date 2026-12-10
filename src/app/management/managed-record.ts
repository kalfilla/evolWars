import type { Id } from '../api';

export type Resource = 'users' | 'teams' | 'squads' | 'announcements';
export type Value = string | number | boolean | number[] | null;
export interface RecordItem { id: Id; [key: string]: Value | undefined }
interface Field { key: string; label: string; required?: boolean; type?: 'text' | 'email' | 'long' | 'boolean' | 'number' | 'password' | 'date' | 'datetime-local' | 'role' }
const name: Field = { key: 'name', label: 'Nombre', required: true };
export const fields: Record<Resource, Field[]> = {
  users: [
    { key: 'username', label: 'Nickname', required: true }, { key: 'email', label: 'Correo', type: 'email', required: true },
    { key: 'firstName', label: 'Nombre' }, { key: 'lastName', label: 'Apellidos' },
    { key: 'birthDate', label: 'Nacimiento', type: 'date' }, { key: 'address', label: 'Dirección' },
    { key: 'province', label: 'Provincia' }, { key: 'phone', label: 'Teléfono' },
    { key: 'website', label: 'Web' }, { key: 'steamId', label: 'SteamID' },
    { key: 'description', label: 'Descripción', type: 'long' },
    { key: 'globalRole', label: 'Rol global', type: 'role' },
    { key: 'active', label: 'Activo', type: 'boolean' },
    { key: 'displayName', label: 'Nombre visible' }, { key: 'googleSubject', label: 'Identidad de Google' },
  ],
  teams: [name],
  squads: [name, { key: 'teamId', label: 'Team', required: true, type: 'number' }],
  announcements: [
    { key: 'title', label: 'Título', required: true }, { key: 'body', label: 'Texto', type: 'long', required: true },
    { key: 'priority', label: 'Prioridad (0 a 2)', type: 'number' },
    { key: 'expiresAt', label: 'Caducidad', type: 'datetime-local' },
  ],
};
export const itemTitle = (item: RecordItem) => item['name'] || item['title'] || item['username'] || item.id;
export const resourcePath = (resource: Resource, id: Id) => resource + '/' + encodeURIComponent(id);
