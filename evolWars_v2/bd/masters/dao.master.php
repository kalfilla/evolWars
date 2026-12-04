<?php
require_once __DIR__.'/model.master.php';

final class MasterDAO
{
	public function __construct(private PDO $pdo) {}

	private function query(string $sql, array $params = []): PDOStatement
	{
		$stmt = $this->pdo->prepare($sql);
		$stmt->execute($params);
		return $stmt;
	}

	public function types(): array
	{
		$sql = 'WITH RECURSIVE hierarchy AS (
			SELECT m.*, ARRAY[m.code] AS sort_path FROM ew_masters m WHERE m.parent_code IS NULL
			UNION ALL
			SELECT m.*, h.sort_path || m.code FROM ew_masters m JOIN hierarchy h ON m.parent_code = h.code
		) SELECT * FROM hierarchy ORDER BY type, sort_path';
		return array_map(
			fn(array $row): Master => new Master($row['code'], $row['label'], $row['parent_code'], $row['type']),
			$this->query($sql)->fetchAll(),
		);
	}

	public function children(string $type, ?int $parentId): array
	{
		return array_map(MasterValue::fromRow(...), $this->query(
			'SELECT * FROM ew_master_data WHERE master_code = ? AND parent_id IS NOT DISTINCT FROM CAST(? AS integer) ORDER BY label',
			[$type, $parentId]
		)->fetchAll());
	}

	public function values(string $type): array
	{
		return array_map(MasterValue::fromRow(...), $this->query(
			'SELECT * FROM ew_master_data WHERE master_code = ? ORDER BY label, id', [$type]
		)->fetchAll());
	}

	public function path(int $id): array
	{
		$rows = $this->query('WITH RECURSIVE path AS (
			SELECT * FROM ew_master_data WHERE id = ?
			UNION
			SELECT d.* FROM ew_master_data d JOIN path p ON p.parent_id = d.id
		) SELECT * FROM path', [$id])->fetchAll();
		$path = [];
		foreach ($rows as $row) $path[$row['master_code']] = MasterValue::fromRow($row);
		return $path;
	}

	public function save(MasterValue $value): void
	{
		if ($value->id !== null) {
			$this->query('UPDATE ew_master_data SET label = ? WHERE id = ? AND master_code = ?', [$value->label, $value->id, $value->type]);
			return;
		}
		$stmt = $this->query('INSERT INTO ew_master_data (master_code, parent_id, code, label)
			SELECT m.code, d.id, ?, ? FROM ew_masters m LEFT JOIN ew_master_data d ON d.id = ?
			WHERE m.code = ? AND ((m.parent_code IS NULL AND d.id IS NULL) OR d.master_code = m.parent_code)',
			[$value->code, $value->label, $value->parentId, $value->type]);
		if ($stmt->rowCount() !== 1) throw new InvalidArgumentException('Parent does not match the master.');
	}

	public function delete(MasterValue $value): void
	{
		$this->query("DELETE FROM ew_master_data WHERE id = ? AND master_code = ? AND NOT (master_code = 'country' AND code = 'ES')",
			[$value->id, $value->type]);
	}
}
