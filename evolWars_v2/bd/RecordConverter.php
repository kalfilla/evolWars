<?php
final class RecordConverter
{
	/** @param array<string,string> $fields Database column to model accessor suffix. */
	public function __construct(private string $model, private array $fields) {}

	public function hydrate(array $row): object
	{
		$model = new ($this->model)();
		foreach ($this->fields as $column => $accessor) {
			if (array_key_exists($column, $row)) $model->{'set'.$accessor}($row[$column]);
		}
		return $model;
	}

	public function extract(object $model, array $columns): array
	{
		if (!$model instanceof ($this->model)) throw new InvalidArgumentException('Unexpected model type.');
		return array_map(fn(string $column) => $model->{'get'.$this->fields[$column]}(), $columns);
	}
}
