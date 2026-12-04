<?php
final readonly class Master
{
	public function __construct(public string $code, public string $label, public ?string $parentCode, public string $type) {}
}

final readonly class MasterValue
{
	public function __construct(public ?int $id, public string $type, public ?int $parentId, public string $code, public string $label) {}

	public static function fromRow(array $row): self
	{
		return new self((int)$row['id'], $row['master_code'], $row['parent_id'], $row['code'], $row['label']);
	}
}
