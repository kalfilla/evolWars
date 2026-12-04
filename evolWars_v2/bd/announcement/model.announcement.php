<?php
final class announcementM
{
	public function __construct(
		public ?int $id = null,
		public string $title = '',
		public string $body = '',
		public int $priority = 2,
		public ?string $expiresAt = null,
		public ?int $createdBy = null,
		public string $createdAt = '',
		public string $author = '',
		public ?string $seenAt = null,
	) {}

	public static function fromRow(array $row): self
	{
		return new self(
			(int)$row['announcement_id'], $row['title'], $row['body'], (int)$row['priority'],
			$row['expires_at'], isset($row['created_by']) ? (int)$row['created_by'] : null,
			$row['created_at'] ?? '', $row['author'] ?? '', $row['seen_at'] ?? null,
		);
	}
}
