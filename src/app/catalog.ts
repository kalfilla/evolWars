export type CatalogKind = 'game-type' | 'game' | 'map' | 'event-type' | 'server' | 'difficulty';

export interface CatalogEntry {
  id: number;
  kind: CatalogKind;
  name: string;
  code: string;
  parentId: number | null;
}

export const catalogLabels: Record<CatalogKind, string> = {
  'game-type': 'Tipos de juego',
  game: 'Juegos',
  map: 'Mapas',
  'event-type': 'Tipos de evento',
  server: 'Servidores / salas',
  difficulty: 'Dificultades',
};
