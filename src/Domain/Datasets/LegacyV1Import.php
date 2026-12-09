<?php

namespace App\Domain\Datasets;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;

final class LegacyV1Import
{
    public const DATASET = 'legacy-v1';
    private const GROUPS = ['A' => 'evolA', 'B' => 'evolB', 'DOD' => 'DoD'];

    public function __construct(private DatasetStore $store) {}

    public function run(string $database): array
    {
        $already = $this->store->counts(self::DATASET);
        if ($already) {
            return $already;
        }
        $target = $this->store->connection();
        if ($database === $target->getDatabase()) {
            throw new \RuntimeException('Indica una base histórica separada de la base v3.');
        }
        $options = $target->getParams();
        unset($options['url']);
        $options['dbname'] = $database;
        $source = DriverManager::getConnection($options);
        try {
            $snapshot = $source->transactional(function (Connection $source): array {
                $source->executeStatement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
                return [
                    'users' => $source->fetchAllAssociative('SELECT "user", level, apodo, nombre, apellidos, nacimiento, localidad,
                        email, web, steamid, rango, descripcion, equipo, provincia, telefono FROM legacy_v1.ew_users ORDER BY "user"'),
                    'wars' => $source->fetchAllAssociative('SELECT * FROM legacy_v1.ew_war ORDER BY id'),
                    'results' => $source->fetchAllAssociativeIndexed('SELECT * FROM legacy_v1.ew_results ORDER BY id'),
                    'stats' => $source->fetchAllAssociative('SELECT * FROM legacy_v1.ew_stats ORDER BY warid, player'),
                    'attendance' => $source->fetchAllAssociative('SELECT * FROM legacy_v1.ew_convocados ORDER BY war, "user"'),
                    'notices' => $source->fetchAllAssociative('SELECT * FROM legacy_v1.ew_avisos ORDER BY id'),
                ];
            });
        } finally {
            $source->close();
        }

        return $this->store->transaction(function (Connection $db) use ($snapshot): array {
            if (!$this->store->counts(self::DATASET)) {
                $this->import($db, $snapshot);
            }
            return $this->store->counts(self::DATASET);
        });
    }

    private function import(Connection $db, array $snapshot): void
    {
        $game = $db->fetchAssociative("SELECT id, parent_id FROM catalog_entries WHERE kind = 'game' AND code = 'CS:Source' ORDER BY id LIMIT 1");
        if (!$game) {
            throw new \RuntimeException('El maestro debe contener Counter-Strike: Source antes de importar.');
        }
        $types = $db->fetchAllKeyValue("SELECT code, id FROM catalog_entries WHERE kind = 'event-type' AND parent_id = ?", [$game['parent_id']]);
        $maps = $db->fetchAllKeyValue("SELECT lower(name), id FROM catalog_entries WHERE kind = 'map' AND parent_id = ?", [$game['id']]);
        $servers = $db->fetchAllKeyValue("SELECT lower(name), id FROM catalog_entries WHERE kind = 'server' ORDER BY id");
        $team = $this->add('teams', 'teams', 'natural-evolution', [
            'name' => 'natural-evolUTION', 'game_ids' => json_encode([(int) $game['id']], JSON_THROW_ON_ERROR), 'server_ids' => '[]',
        ]);
        $squads = [];
        foreach (self::GROUPS as $code => $name) {
            $squads[$code] = $this->add('squads', 'squads', $code, ['name' => $name, 'team_id' => $team, 'server_ids' => '[]']);
        }

        $users = [];
        $aliases = [];
        foreach ($snapshot['users'] as $row) {
            $key = $row['user'];
            $group = strtoupper(trim($row['equipo']));
            $users[$key] = $this->importUser($db, $key, $row);
            $aliases[$this->normalized($key)][] = $users[$key];
            if (isset($squads[$group])) {
                $role = match (str_replace(['á', ' '], ['a', ''], mb_strtolower(trim($row['rango'])))) {
                    'capitan' => 'owner', 'sub-capitan', 'subcapitan', 'admin' => 'admin',
                    'wararranger' => 'war-arranger', default => 'member',
                };
                $this->add('memberships', 'memberships', $key, [
                    'user_id' => $users[$key], 'squad_id' => $squads[$group], 'role' => $role, 'state' => 'active',
                ]);
            }
        }
        $events = [];
        $serverIds = [];
        foreach ($snapshot['wars'] as $war) {
            $key = (string) $war['id'];
            $result = $snapshot['results'][$war['id']] ?? null;
            $when = $this->timestamp($result['fecha'] ?? $war['fecha']);
            $group = strtoupper(trim($war['equipo']));
            if (!$when || !isset($squads[$group])) {
                $this->store->remember(self::DATASET, 'unmapped-events', $key, null, $war);
                continue;
            }
            $knownGame = in_array($group, ['A', 'B'], true);
            $type = match (true) {
                $result !== null => 'war',
                mb_strtolower(trim($war['tipo'])) === 'entreno' => 'training',
                mb_strtolower(trim($war['tipo'])) === 'oficial' => 'war',
                default => 'other',
            };
            $map = trim(($result['mapa'] ?? '') ?: $war['mapa']);
            $mapKey = mb_strtolower($map);
            $mapId = $knownGame ? ($maps[$mapKey] ?? $maps['de_'.$mapKey] ?? null) : null;
            $server = trim($war['server']);
            $serverId = $servers[mb_strtolower($server)] ?? null;
            if ($serverId !== null) {
                $serverIds[(int) $serverId] = (int) $serverId;
            }

            $opponent = trim(($result['rival'] ?? '') ?: $war['rival']);
            $author = $this->resolveUser($war['war_arranger'], $users, $aliases);
            $events[$key] = $this->add('events', 'events', $key, [
                'squad_id' => $squads[$group],
                'author_id' => $author,
                'title' => mb_substr($war['tipo'].($opponent === '' ? '' : ' · '.$opponent), 0, 160),
                'type' => $type, 'starts_at' => $when->format('Y-m-d H:i:s'), 'ends_at' => $when->modify('+1 second')->format('Y-m-d H:i:s'),
                'updated_at' => $when->format('Y-m-d H:i:s'), 'revision' => 1,
                'description' => 'Registro histórico de evolWars v1. Duración desconocida.', 'comments' => $war['comentarios'],
                'opponent' => $opponent, 'difficulty' => $war['dificultad'], 'server' => $server, 'map' => mb_substr($map, 0, 160),
                'status' => (int) $war['aceptado'] === 1 || $result ? 'published' : 'draft',
                'rounds_won' => $result['ganadas'] ?? null, 'rounds_lost' => $result['perdidas'] ?? null,
                'game_id' => $knownGame ? $game['id'] : null, 'event_type_id' => $knownGame ? ($types[$type] ?? null) : null,
                'game_map_id' => $mapId, 'venue_id' => $serverId,
            ], ['war' => $war, 'result' => $result, 'durationKnown' => false]);
        }
        $db->update('teams', ['server_ids' => json_encode(array_values($serverIds), JSON_THROW_ON_ERROR)], ['id' => $team]);

        foreach ($snapshot['attendance'] as $row) {
            $person = $row['user'];
            $event = $events[(string) $row['war']] ?? null;
            $key = $row['war'].':'.$person;
            $when = $this->timestamp($row['joined']);
            $status = ['disponible' => 'confirmed', 'nodisponible' => 'declined'][$row['status']] ?? null;
            if (!$event || !$when || $person === '' || $status === null) {
                $this->store->remember(self::DATASET, 'unmapped-attendance', $key, null, $row);
                continue;
            }
            $users[$person] ??= $this->resolveUser($person, $users, $aliases) ?? $this->importUser($db, $person, null);
            $this->add('attendance', 'attendance', $key, [
                'event_id' => $event, 'user_id' => $users[$person], 'status' => $status,
                'selected' => false, 'updated_at' => $when->format('Y-m-d H:i:s'),
            ]);
        }
        foreach ($snapshot['stats'] as $row) {
            $person = $row['player'];
            $event = $events[(string) $row['warid']] ?? null;
            $key = $row['warid'].':'.$person;
            if (!$event || $person === '') {
                $this->store->remember(self::DATASET, 'unmapped-stats', $key, null, $row);
                continue;
            }
            $users[$person] ??= $this->resolveUser($person, $users, $aliases) ?? $this->importUser($db, $person, null);
            $this->add('player_results', 'player_results', $key, [
                'event_id' => $event, 'user_id' => $users[$person], 'frags' => $row['frags'], 'deaths' => $row['deaths'],
                'first_frags' => $row['frags1'], 'second_frags' => $row['frags2'],
                'first_deaths' => $row['deaths1'], 'second_deaths' => $row['deaths2'],
            ]);
        }
        foreach ($snapshot['notices'] as $row) {
            $when = $this->timestamp($row['fecha']);
            if (!$when) {
                $this->store->remember(self::DATASET, 'unmapped-announcements', (string) $row['id'], null, $row);
                continue;
            }
            $this->add('announcements', 'announcements', (string) $row['id'], [
                'team_id' => $team, 'author_id' => $this->resolveUser($row['user'], $users, $aliases),
                'title' => 'Aviso histórico de evolWars v1', 'body' => $row['aviso'],
                'priority' => in_array((int) $row['prioridad'], [0, 1, 2], true) ? $row['prioridad'] : 2,
                'created_at' => $when->format('Y-m-d H:i:s'),
            ]);
        }
    }

    private function importUser(Connection $db, string $key, ?array $row): int
    {
        $username = trim($row['user'] ?? $key);
        if ($db->fetchOne('SELECT id FROM users WHERE lower(username) = ?', [$this->normalized($key)])) {
            $username = 'legacy-v1-'.substr(hash('sha256', $key), 0, 16);
        }
        $email = trim($row['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $db->fetchOne('SELECT id FROM users WHERE lower(email) = ?', [mb_strtolower($email)])) {
            $email = 'legacy-v1-'.substr(hash('sha256', $key), 0, 16).'@example.invalid';
        }
        $url = trim($row['web'] ?? '');
        $birth = trim($row['nacimiento'] ?? '');
        $birthday = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $birth) ? DateTimeImmutable::createFromFormat('!Y-m-d', $birth) : false;

        return $this->add('users', $row ? 'users' : 'historical-identities', $key, [
            'username' => $username, 'display_name' => trim($row['apodo'] ?? '') ?: $username,
            'email' => $email, 'active' => false, 'global_role' => 'member', 'settings' => '{}',
            'first_name' => $this->value($row['nombre'] ?? null), 'last_name' => $this->value($row['apellidos'] ?? null),
            'birth_date' => $birthday && $birthday->format('Y-m-d') === $birth ? $birth : null,
            'province' => $this->value($row['provincia'] ?? null), 'phone' => $this->value($row['telefono'] ?? null),
            'website' => filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) ? $url : null,
            'steam_id' => $this->value($row['steamid'] ?? null), 'description' => $this->value($row['descripcion'] ?? null),
        ], ['legacyLevel' => $row['level'] ?? null, 'legacyRank' => $row['rango'] ?? null, 'legacyGroup' => $row['equipo'] ?? null,
            'legacyBirth' => $birth ?: null, 'legacyTown' => $row['localidad'] ?? null]);
    }

    private function value(?string $value): ?string
    {
        $value = trim($value ?? '');
        return $value === '' ? null : $value;
    }

    private function timestamp(?string $date): ?DateTimeImmutable
    {
        return $date === null ? null : (new DateTimeImmutable($date, new DateTimeZone('Europe/Madrid')))
            ->setTimezone(new DateTimeZone('UTC'));
    }

    private function resolveUser(string $username, array $users, array $aliases): ?int
    {
        if (isset($users[$username])) {
            return $users[$username];
        }
        $candidates = $aliases[$this->normalized($username)] ?? [];
        return count($candidates) === 1 ? $candidates[0] : null;
    }

    private function normalized(string $username): string
    {
        return mb_strtolower(trim($username));
    }

    private function add(string $table, string $kind, string $key, array $data, array $metadata = []): int
    {
        $id = $this->store->insert($table, $data);
        $this->store->remember(self::DATASET, $kind, $key, $id, $metadata);
        return $id;
    }
}
