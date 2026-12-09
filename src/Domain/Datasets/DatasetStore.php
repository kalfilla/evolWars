<?php

namespace App\Domain\Datasets;

use Doctrine\DBAL\{Connection, ParameterType};
use Doctrine\ORM\EntityManagerInterface;

final class DatasetStore
{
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
            'SELECT kind, COUNT(*) FROM dataset_records WHERE dataset = ? GROUP BY kind ORDER BY kind', [$dataset],
        );
    }

    public function remember(string $dataset, string $kind, string $key, ?int $id, array $metadata = []): void
    {
        $this->connection()->insert('dataset_records', [
            'dataset' => $dataset, 'kind' => $kind, 'source_key' => $key, 'entity_id' => $id,
            'metadata' => json_encode((object) $metadata, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
    }

    /** Los nombres SQL proceden de constantes del importador y los valores son parámetros. */
    public function insert(string $table, array $row): int
    {
        $fields = implode(', ', array_keys($row));
        $parameters = implode(', ', array_fill(0, count($row), '?'));
        $types = array_map(static fn ($value) => match (true) {
            is_bool($value) => ParameterType::BOOLEAN,
            is_int($value) => ParameterType::INTEGER,
            $value === null => ParameterType::NULL,
            default => ParameterType::STRING,
        }, array_values($row));
        return (int) $this->connection()->fetchOne(
            "INSERT INTO $table ($fields) VALUES ($parameters) RETURNING id", array_values($row), $types,
        );
    }
}
