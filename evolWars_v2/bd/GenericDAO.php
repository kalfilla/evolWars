<?php
/** Table and column metadata are defined by the DAO, never by request data. */
abstract class GenericDAO
{
	protected const TABLE = '';
	protected const KEY = '';
	protected const MODEL = '';
	protected const FIELDS = [];
	protected const WRITABLE = [];

	private RecordConverter $converter;

	public function __construct(protected PDO $con)
	{
		$this->converter = new RecordConverter(static::MODEL, static::FIELDS);
	}

	protected function execute(string $sql, array $params = []): PDOStatement
	{
		$query = $this->con->prepare($sql);
		$query->execute($params);
		return $query;
	}

	protected function one(string $sql, array $params): ?object
	{
		$row = $this->execute($sql, $params)->fetch();
		return $row === false ? null : $this->converter->hydrate($row);
	}

	protected function many(string $sql, array $params = []): array
	{
		return array_map($this->converter->hydrate(...), $this->execute($sql, $params)->fetchAll());
	}

	public function find(int $id): ?object
	{
		return $this->one('SELECT * FROM '.static::TABLE.' WHERE '.static::KEY.' = ?', [$id]);
	}

	public function save(object $model): object
	{
		$columns = static::WRITABLE;
		$quoted = array_map(fn(string $column): string => '"'.$column.'"', $columns);
		$values = $this->converter->extract($model, $columns);
		if ($model->getId() === null) {
			$sql = 'INSERT INTO '.static::TABLE.' ('.implode(', ', $quoted).') VALUES ('
				.implode(', ', array_fill(0, count($columns), '?')).')';
		} else {
			$sql = 'UPDATE '.static::TABLE.' SET '.implode(', ', array_map(fn(string $column): string => $column.' = ?', $quoted))
				.' WHERE '.static::KEY.' = ?';
			$values[] = $model->getId();
		}
		return $this->one($sql.' RETURNING *', $values) ?? throw new RuntimeException('Record not found.');
	}
}
