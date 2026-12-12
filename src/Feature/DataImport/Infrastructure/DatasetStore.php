<?php

namespace App\Feature\DataImport\Infrastructure;

use Doctrine\DBAL\{Connection, ParameterType};
use Doctrine\ORM\EntityManagerInterface;

/** Reads and writes import dataset snapshots using parameterized database operations. */
final class DatasetStore
{
    private const TABLES = [
        'announcements' => 'ew_announcement_notices', 'attendance' => 'ew_event_attendance',
        'catalog_entries' => 'ew_catalog_entries', 'dataset_records' => 'ew_import_dataset_records',
        'events' => 'ew_event_events', 'memberships' => 'ew_group_memberships',
        'player_results' => 'ew_event_player_results', 'read_history' => 'ew_announcement_read_history',
        'read_receipts' => 'ew_announcement_read_receipts', 'refresh_tokens' => 'ew_auth_refresh_tokens',
        'squads' => 'ew_group_squads', 'teams' => 'ew_group_teams', 'users' => 'ew_auth_users',
    ];
    public function __construct(private EntityManagerInterface $em) {}

    public function connection(): Connection
    {
        return $this->em->getConnection();
    }

    public function transaction(callable $work): mixed
    {
        return $this->connection()->transactional(static function (Connection $db) use ($work): mixed {
            $db->executeQuery('SELECT pg_advisory_xact_lock(379181204)');
            return $work($db);
        });
    }

    public function counts(string $dataset): array
    {
        return $this->connection()->fetchAllKeyValue(
            'SELECT kind, COUNT(*) FROM ew_import_dataset_records WHERE dataset = ? GROUP BY kind ORDER BY kind', [$dataset],
        );
    }

    public function remember(string $dataset, string $kind, string $key, ?int $id, array $metadata = []): void
    {
        $this->connection()->insert('ew_import_dataset_records', [
            'dataset' => $dataset, 'kind' => $kind, 'source_key' => $key, 'entity_id' => $id,
            'metadata' => json_encode((object) $metadata, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
    }

    /** Los nombres SQL proceden de constantes del importador y los valores son parámetros. */
    public function insert(string $table, array $row): int
    {
        $scope = null;
        if ('events' === $table) {
            $scope = isset($row['squad_id']) ? 'squad' : 'team';
            $scopeId = $row[$scope.'_id'];
            unset($row['team_id'], $row['squad_id']);
            if (isset($row['game_id'])) {
                $row['field_schema'] = $this->connection()->fetchOne('SELECT event_fields FROM ew_catalog_entries WHERE id = ?', [$row['game_id']]) ?: '[]';
            }
        }
        $table = self::TABLES[$table] ?? throw new \InvalidArgumentException('Unknown application table.');
        $fields = implode(', ', array_keys($row));
        $parameters = implode(', ', array_fill(0, count($row), '?'));
        $types = array_map(static fn ($value) => match (true) {
            is_bool($value) => ParameterType::BOOLEAN,
            is_int($value) => ParameterType::INTEGER,
            $value === null => ParameterType::NULL,
            default => ParameterType::STRING,
        }, array_values($row));
        $id = (int) $this->connection()->fetchOne(
            "INSERT INTO $table ($fields) VALUES ($parameters) RETURNING id", array_values($row), $types,
        );
        if (null !== $scope) {
            $this->connection()->insert('ew_event_'.$scope.'_scope', ['event_id' => $id, $scope.'_id' => $scopeId]);
        }

        return $id;
    }

    public function tableName(string $logicalName): string
    {
        return self::TABLES[$logicalName] ?? throw new \InvalidArgumentException('Unknown application table.');
    }
}
