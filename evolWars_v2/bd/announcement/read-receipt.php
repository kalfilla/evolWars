<?php
final readonly class ReadReceipt
{
	public function __construct(public int $userId, public string $username, public ?string $seenAt) {}
}

final readonly class ReadEvent
{
	public function __construct(
		public string $type,
		public string $username,
		public string $actor,
		public string $occurredAt,
	) {}
}
