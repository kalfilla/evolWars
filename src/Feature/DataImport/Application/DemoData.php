<?php

namespace App\Feature\DataImport\Application;

use App\Core\DateTime\Dates;
use App\Feature\DataImport\Infrastructure\DatasetStore;
use Doctrine\DBAL\{ArrayParameterType, Connection};

/** Creates and removes the isolated development dataset used for demos. */
final class DemoData
{
    private const DATASET = 'demo-v1';

    public function __construct(private DatasetStore $store) {}

    public function seed(): array
    {
        return $this->store->transaction(function (Connection $db): array {
            if ($existing = $this->store->counts(self::DATASET)) {
                $this->seedResults($db);
                return $this->store->counts(self::DATASET);
            }
            $examples = $db->fetchAllAssociative(
                "SELECT e.* FROM ew_event_events e JOIN ew_import_dataset_records d ON d.entity_id = e.id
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
                    'content_type' => 'simple', 'body_format' => 'markdown', 'email_requested' => false,
                ]);
            }
            $this->seedResults($db);
            return $this->store->counts(self::DATASET);
        });
    }

    private function seedResults(Connection $db): void
    {
        $records = $db->fetchAllAssociativeIndexed('SELECT source_key, entity_id FROM ew_import_dataset_records WHERE dataset = ? AND kind = ?', [self::DATASET, 'squads']);
        $squad = $records['squad-a']['entity_id'] ?? null;
        if (!$squad || $db->fetchOne('SELECT 1 FROM ew_import_dataset_records WHERE dataset = ? AND kind = ? AND source_key = ?',
            [self::DATASET, 'events', 'results:0'])) {
            return;
        }
        $game = $db->fetchAssociative("SELECT id, parent_id FROM ew_catalog_entries WHERE kind = 'game' AND code = 'CS:Source' ORDER BY id LIMIT 1");
        if (!$game) {
            return;
        }
        $types = $db->fetchAllKeyValue("SELECT code, id FROM ew_catalog_entries WHERE kind = 'event-type' AND parent_id = ?", [$game['parent_id']]);
        $map = $db->fetchAssociative("SELECT id, name FROM ew_catalog_entries WHERE kind = 'map' AND parent_id = ? AND name = 'de_dust2' LIMIT 1", [$game['id']]);
        $roster = [];
        for ($i = 1; $i <= 5; ++$i) {
            $username = "evolwars-demo-results-$i";
            $user = $this->add('users', "results:$i", [
                'username' => $username, 'display_name' => "Jugador demo $i", 'email' => "$username@example.invalid",
                'active' => true, 'global_role' => 'member', 'settings' => '{}',
            ]);
            $roster[] = $user;
            $this->add('memberships', "results:$i", [
                'squad_id' => $squad, 'user_id' => $user, 'role' => 'member', 'state' => 'active',
            ]);
        }
        $now = Dates::now();
        for ($i = 0; $i < 5; ++$i) {
            $start = $now->modify(sprintf('-%d days', 22 - $i * 3))->setTime(20, 0);
            $pcw = $i === 3;
            $type = $pcw ? 'training' : 'war';
            $won = [16, 11, 16, 15, null][$i];
            $lost = [10, 16, 8, 15, null][$i];
            $halves = $won === null ? null : json_encode([
                'first' => ['won' => 7, 'lost' => 8], 'second' => ['won' => $won - 7, 'lost' => $lost - 8],
            ], JSON_THROW_ON_ERROR);
            $event = $this->add('events', "results:$i", [
                'squad_id' => $squad, 'title' => 'Estadísticas · Demo '.($i + 1), 'type' => $type,
                'status' => 'published', 'revision' => 1, 'starts_at' => $start->format('Y-m-d H:i:s'),
                'ends_at' => $start->modify('+90 minutes')->format('Y-m-d H:i:s'), 'updated_at' => $now->format('Y-m-d H:i:s'),
                'opponent' => $i % 2 === 0 ? 'Rival de ejemplo A' : 'Rival de ejemplo B', 'game_id' => $game['id'],
                'description' => 'Estadísticas ficticias.', 'comments' => '', 'difficulty' => '', 'server' => '',
                'event_type_id' => $types[$type], 'game_map_id' => $map['id'] ?? null, 'map' => $map['name'] ?? '',
                'result_fields' => json_encode(['starting-side' => $i % 2 === 0 ? 'CT' : 'TT'], JSON_THROW_ON_ERROR),
                'match_mode' => $pcw ? 'pcw' : 'official',
                'rounds_won' => $won, 'rounds_lost' => $lost, 'round_halves' => $halves,
            ]);
            foreach ($roster as $j => $user) {
                $this->add('attendance', "results:$i:$j", [
                    'event_id' => $event, 'user_id' => $user, 'status' => 'confirmed', 'selected' => true,
                    'updated_at' => $start->format('Y-m-d H:i:s'),
                ]);
                if ($won !== null) {
                    $first = 6 + ($j * 3 + $i) % 9;
                    $second = 5 + ($j + $i * 3) % 12;
                    $deaths = 7 + ($i + $j) % 7;
                    $this->add('player_results', "results:$i:$j", [
                        'event_id' => $event, 'user_id' => $user, 'frags' => $first + $second, 'deaths' => $deaths * 2 - 1,
                        'first_frags' => $first, 'second_frags' => $second, 'first_deaths' => $deaths, 'second_deaths' => $deaths - 1,
                    ]);
                }
            }
        }
    }

    public function remove(): array
    {
        return $this->store->transaction(function (Connection $db): array {
            $counts = $this->store->counts(self::DATASET);
            if (!$counts) {
                return [];
            }
            $db->executeStatement('LOCK TABLE ew_event_events, ew_announcement_notices, ew_group_squads, ew_group_teams, ew_catalog_entries, ew_auth_users IN SHARE ROW EXCLUSIVE MODE');
            $tracked = [];
            foreach ($db->fetchAllAssociative('SELECT kind, entity_id FROM ew_import_dataset_records WHERE dataset = ?', [self::DATASET]) as $record) {
                $tracked[$record['kind']][] = (int) $record['entity_id'];
            }
            $teams = $tracked['teams'] ?? [];
            $squads = $tracked['squads'] ?? [];
            $events = $tracked['events'] ?? [];
            $announcements = $tracked['announcements'] ?? [];
            $master = $tracked['catalog_entries'] ?? [];
            $users = $tracked['users'] ?? [];
            $intList = ArrayParameterType::INTEGER;
            $queries = [
                ['SELECT 1 FROM ew_group_squads WHERE team_id IN (?) AND id NOT IN (?)', [$teams, $squads]],
                ['SELECT 1 FROM ew_event_events WHERE (EXISTS (SELECT 1 FROM ew_event_team_scope WHERE event_id = ew_event_events.id AND team_id IN (?))
                  OR EXISTS (SELECT 1 FROM ew_event_squad_scope WHERE event_id = ew_event_events.id AND squad_id IN (?))
                  OR venue_id IN (?)) AND id NOT IN (?)', [$teams, $squads, $master, $events]],
                ['SELECT 1 FROM ew_announcement_notices WHERE team_id IN (?) AND id NOT IN (?)', [$teams, $announcements]],
                ['SELECT 1 FROM ew_event_attendance WHERE user_id IN (?) AND event_id NOT IN (?)', [$users, $events]],
                ['SELECT 1 FROM ew_event_player_results WHERE user_id IN (?) AND event_id NOT IN (?)', [$users, $events]],
                ['SELECT 1 FROM ew_group_memberships WHERE user_id IN (?) AND id NOT IN (?)', [$users, $tracked['memberships'] ?? []]],
                ['SELECT 1 FROM ew_event_events WHERE author_id IN (?) AND id NOT IN (?)', [$users, $events]],
                ['SELECT 1 FROM ew_announcement_notices WHERE author_id IN (?) AND id NOT IN (?)', [$users, $announcements]],
            ];
            foreach ($queries as [$sql, $parameters]) {
                if ($db->fetchOne($sql.' LIMIT 1', $parameters, array_fill(0, count($parameters), $intList))) {
                    throw new \RuntimeException('Hay registros ajenos a la demo vinculados a sus teams, squads o servidor. Desvincúlalos antes de limpiar.');
                }
            }
            foreach ($master as $id) {
                $needle = json_encode([$id], JSON_THROW_ON_ERROR);
                foreach (['teams', 'squads'] as $table) {
                    $physical = $this->store->tableName($table);
                    if ($db->fetchOne("SELECT 1 FROM $physical WHERE server_ids::jsonb @> CAST(? AS jsonb) AND id NOT IN (?) LIMIT 1",
                        [$needle, $tracked[$table] ?? []], [\Doctrine\DBAL\ParameterType::STRING, $intList])) {
                        throw new \RuntimeException('El servidor de demostración está asignado a un grupo ajeno a la demo.');
                    }
                }
            }
            // Solo se borran las filas registradas. Las relaciones de una fila demo se limpian por sus claves foráneas.
            foreach (['announcements', 'events', 'squads', 'teams', 'catalog_entries', 'users'] as $table) {
                $db->executeStatement('DELETE FROM '.$this->store->tableName($table).' WHERE id IN (?)', [$tracked[$table] ?? []], [$intList]);
            }
            $db->delete('ew_import_dataset_records', ['dataset' => self::DATASET]);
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
