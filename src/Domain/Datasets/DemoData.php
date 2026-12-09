<?php

namespace App\Domain\Datasets;

use App\Domain\Dates;
use Doctrine\DBAL\{ArrayParameterType, Connection};

final class DemoData
{
    private const DATASET = 'demo-v1';

    public function __construct(private DatasetStore $store) {}

    public function seed(): array
    {
        return $this->store->transaction(function (Connection $db): array {
            if ($existing = $this->store->counts(self::DATASET)) {
                return $existing;
            }
            $examples = $db->fetchAllAssociative(
                "SELECT e.* FROM events e JOIN dataset_records d ON d.entity_id = e.id
                 WHERE d.dataset = ? AND d.kind = 'events' AND e.game_id IS NOT NULL AND e.event_type_id IS NOT NULL
                 AND e.game_map_id IS NOT NULL ORDER BY e.rounds_won NULLS LAST, e.id LIMIT 40",
                [LegacyV1Import::DATASET],
            );
            if (!$examples) {
                throw new \RuntimeException('Importa primero el histórico de v1 para generar ejemplos vinculados a los maestros.');
            }

            $server = $this->add('catalog_entries', 'server', [
                'kind' => 'server', 'name' => 'Sala evol · Demo', 'code' => '',
            ]);
            $game = (int) $examples[0]['game_id'];
            $teamProperties = [
                'game_ids' => json_encode([$game], JSON_THROW_ON_ERROR),
                'server_ids' => json_encode([$server], JSON_THROW_ON_ERROR),
            ];
            $standalone = $this->add('teams', 'standalone', ['name' => 'evol Solo · Demo'] + $teamProperties);
            $team = $this->add('teams', 'club', ['name' => 'natural-evolUTION · Demo'] + $teamProperties);
            $first = $this->add('squads', 'squad-a', ['name' => 'evolA · Demo', 'team_id' => $team, 'server_ids' => '[]']);
            $second = $this->add('squads', 'squad-b', ['name' => 'evolB · Demo', 'team_id' => $team, 'server_ids' => '[]']);

            $now = Dates::now();
            foreach ([$standalone => ['scope' => 'team', 'id' => $standalone], 'a' => ['scope' => 'squad', 'id' => $first], 'b' => ['scope' => 'squad', 'id' => $second]] as $key => $scope) {
                foreach ([-6, -2, 1, 4] as $i => $offset) {
                    $example = $examples[((int) $scope['id'] + $i) % count($examples)];
                    $start = $now->modify(sprintf('%+d days', $offset))->setTime(20, 30);
                    $result = $offset < 0 && $example['type'] === 'war';
                    $this->add('events', "$key:$i", [
                        $scope['scope'].'_id' => $scope['id'],
                        'title' => ($example['type'] === 'war' ? 'Oficial' : 'Entreno').' · Demo '.($i + 1),
                        'starts_at' => $start->format('Y-m-d H:i:s'), 'ends_at' => $start->modify('+90 minutes')->format('Y-m-d H:i:s'),
                        'updated_at' => $now->format('Y-m-d H:i:s'), 'status' => 'published', 'revision' => 1,
                        'type' => $example['type'], 'game_id' => $example['game_id'], 'event_type_id' => $example['event_type_id'],
                        'game_map_id' => $example['game_map_id'], 'venue_id' => $server,
                        'map' => $example['map'], 'server' => 'Sala evol · Demo', 'opponent' => 'Rival de ejemplo',
                        'difficulty' => '', 'description' => 'Evento ficticio inspirado en el histórico de evolWars v1.',
                        'comments' => 'Datos de demostración.',
                        'rounds_won' => $result ? ($example['rounds_won'] ?? 16) : null,
                        'rounds_lost' => $result ? ($example['rounds_lost'] ?? 11) : null,
                    ], ['templateEventId' => (int) $example['id']]);
                }
            }

            foreach ([[$team, 0, 'Revisad la convocatoria'], [$standalone, 1, 'Sesión de entrenamiento'], [$team, 2, 'Bienvenida al team']] as $i => [$owner, $priority, $title]) {
                $this->add('announcements', (string) $i, [
                    'title' => "$title · Demo", 'body' => 'Aviso ficticio del conjunto de demostración.',
                    'team_id' => $owner, 'created_at' => $now->format('Y-m-d H:i:s'), 'priority' => $priority,
                ]);
            }
            return $this->store->counts(self::DATASET);
        });
    }

    public function remove(): array
    {
        return $this->store->transaction(function (Connection $db): array {
            $counts = $this->store->counts(self::DATASET);
            if (!$counts) {
                return [];
            }
            $db->executeStatement('LOCK TABLE events, announcements, squads, teams, catalog_entries IN SHARE ROW EXCLUSIVE MODE');
            $tracked = [];
            foreach ($db->fetchAllAssociative('SELECT kind, entity_id FROM dataset_records WHERE dataset = ?', [self::DATASET]) as $record) {
                $tracked[$record['kind']][] = (int) $record['entity_id'];
            }
            $teams = $tracked['teams'] ?? [];
            $squads = $tracked['squads'] ?? [];
            $events = $tracked['events'] ?? [];
            $announcements = $tracked['announcements'] ?? [];
            $master = $tracked['catalog_entries'] ?? [];
            $intList = ArrayParameterType::INTEGER;
            $queries = [
                ['SELECT 1 FROM squads WHERE team_id IN (?) AND id NOT IN (?)', [$teams, $squads]],
                ['SELECT 1 FROM events WHERE (team_id IN (?) OR squad_id IN (?) OR venue_id IN (?)) AND id NOT IN (?)', [$teams, $squads, $master, $events]],
                ['SELECT 1 FROM announcements WHERE team_id IN (?) AND id NOT IN (?)', [$teams, $announcements]],
            ];
            foreach ($queries as [$sql, $parameters]) {
                if ($db->fetchOne($sql.' LIMIT 1', $parameters, array_fill(0, count($parameters), $intList))) {
                    throw new \RuntimeException('Hay registros ajenos a la demo vinculados a sus teams, squads o servidor. Desvincúlalos antes de limpiar.');
                }
            }
            foreach ($master as $id) {
                $needle = json_encode([$id], JSON_THROW_ON_ERROR);
                foreach (['teams', 'squads'] as $table) {
                    if ($db->fetchOne("SELECT 1 FROM $table WHERE server_ids::jsonb @> CAST(? AS jsonb) AND id NOT IN (?) LIMIT 1",
                        [$needle, $tracked[$table] ?? []], [\Doctrine\DBAL\ParameterType::STRING, $intList])) {
                        throw new \RuntimeException('El servidor de demostración está asignado a un grupo ajeno a la demo.');
                    }
                }
            }
            // Solo se borran las filas registradas. Las relaciones de una fila demo se limpian por sus claves foráneas.
            foreach (['announcements', 'events', 'squads', 'teams', 'catalog_entries'] as $table) {
                $db->executeStatement("DELETE FROM $table WHERE id IN (?)", [$tracked[$table] ?? []], [$intList]);
            }
            $db->delete('dataset_records', ['dataset' => self::DATASET]);
            return $counts;
        });
    }

    private function add(string $table, string $key, array $row, array $metadata = []): int
    {
        $id = $this->store->insert($table, $row);
        $this->store->remember(self::DATASET, $table, $key, $id, $metadata);
        return $id;
    }
}
