<?php
require_once __DIR__."/read-receipt.php";
/** PostgreSQL access for announcements and per-user read receipts. */
class announcementDAO
{
	public function __construct(private PDO $con) {}

	public function listActiveForUser(int $userId): array
	{
		$sql = 'SELECT a.announcement_id, a.title, a.body, a.priority, a.created_at, a.expires_at,
				COALESCE(u.users_login, \'System\') AS author, r.seen_at
			FROM ew_announcements a
			LEFT JOIN ew_users u ON u.users_id = a.created_by
			LEFT JOIN ew_announcement_reads r
				ON r.announcement_id = a.announcement_id AND r.user_id = ?
			WHERE (a.expires_at IS NULL OR a.expires_at > CURRENT_TIMESTAMP) AND r.hidden_at IS NULL
			ORDER BY a.priority ASC, a.created_at DESC';
		$statement = $this->con->prepare($sql);
		$statement->execute([$userId]);
		return array_map(announcementM::fromRow(...), $statement->fetchAll());
	}

	public function listAll(): array
	{
		return array_map(announcementM::fromRow(...), $this->con->query("SELECT a.announcement_id, a.title, a.body, a.priority, a.created_at,
			a.expires_at, COALESCE(u.users_login, 'System') AS author
			FROM ew_announcements a LEFT JOIN ew_users u ON u.users_id = a.created_by
			ORDER BY a.created_at DESC")->fetchAll());
	}

	public function listReads(int $announcementId): array
	{
		$statement = $this->con->prepare('SELECT u.users_id, u.users_login, r.seen_at, r.hidden_at
			FROM ew_users u LEFT JOIN ew_announcement_reads r
			ON r.user_id = u.users_id AND r.announcement_id = ?
			ORDER BY u.users_login');
		$statement->execute([$announcementId]);
		return array_map(
			fn(array $row): ReadReceipt => new ReadReceipt((int)$row['users_id'], $row['users_login'], $row['seen_at'], $row['hidden_at']),
			$statement->fetchAll(),
		);
	}

	public function listReadEvents(int $announcementId): array
	{
		$statement = $this->con->prepare('SELECT event_type, user_login, actor_login, occurred_at
			FROM ew_announcement_read_events WHERE announcement_id = ? ORDER BY occurred_at DESC');
		$statement->execute([$announcementId]);
		return array_map(
			fn(array $row): ReadEvent => new ReadEvent($row['event_type'], $row['user_login'], $row['actor_login'], $row['occurred_at']),
			$statement->fetchAll(),
		);
	}

	public function save(announcementM $announcement): announcementM
	{
		if ($announcement->id === null) {
			$statement = $this->con->prepare('INSERT INTO ew_announcements (title, body, priority, created_by, created_at, expires_at)
				VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, ?) RETURNING *');
			$statement->execute([$announcement->title, $announcement->body, $announcement->priority, $announcement->createdBy, $announcement->expiresAt]);
			return announcementM::fromRow($statement->fetch());
		}
		$statement = $this->con->prepare('UPDATE ew_announcements SET title = ?, body = ?, priority = ?, expires_at = ? WHERE announcement_id = ? RETURNING *');
		$statement->execute([$announcement->title, $announcement->body, $announcement->priority, $announcement->expiresAt, $announcement->id]);
		$row = $statement->fetch();
		return $row ? announcementM::fromRow($row) : throw new RuntimeException('Announcement not found.');
	}

	public function delete(int $announcementId): bool
	{
		$statement = $this->con->prepare('DELETE FROM ew_announcements WHERE announcement_id = ?');
		$statement->execute([$announcementId]);
		return $statement->rowCount() > 0;
	}

	public function load(int $announcementId): ?announcementM
	{
		$statement = $this->con->prepare('SELECT announcement_id, title, body, priority, expires_at FROM ew_announcements WHERE announcement_id = ?');
		$statement->execute([$announcementId]);
		$row = $statement->fetch(PDO::FETCH_ASSOC);
		return $row ? announcementM::fromRow($row) : null;
	}

	public function markSeen(int $announcementId, int $userId): void
	{
		$statement = $this->con->prepare('INSERT INTO ew_announcement_reads (announcement_id, user_id, seen_at)
			SELECT announcement_id, ?, CURRENT_TIMESTAMP FROM ew_announcements
			WHERE announcement_id = ? AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP)
			ON CONFLICT (announcement_id, user_id) DO NOTHING');
		$statement->execute([$userId, $announcementId]);
		if ($statement->rowCount() > 0) {
			$this->recordReadEvent($announcementId, $userId, 'seen', $userId);
		}
	}

	public function hide(int $announcementId, int $userId): void
	{
		$statement = $this->con->prepare('UPDATE ew_announcement_reads SET hidden_at = CURRENT_TIMESTAMP
			WHERE announcement_id = ? AND user_id = ? AND hidden_at IS NULL');
		$statement->execute([$announcementId, $userId]);
	}

	public function resetRead(int $announcementId, int $userId, int $actorId): bool
	{
		$this->con->beginTransaction();
		try {
			$statement = $this->con->prepare('DELETE FROM ew_announcement_reads WHERE announcement_id = ? AND user_id = ?');
			$statement->execute([$announcementId, $userId]);
			if ($statement->rowCount() === 0) {
				$this->con->commit();
				return false;
			}
			$this->recordReadEvent($announcementId, $userId, 'reset', $actorId);
			$this->con->commit();
			return true;
		} catch (Throwable $error) {
			$this->con->rollBack();
			throw $error;
		}
	}

	private function recordReadEvent(int $announcementId, int $userId, string $eventType, int $actorId): void
	{
		$statement = $this->con->prepare('INSERT INTO ew_announcement_read_events
			(announcement_id, user_id, user_login, event_type, actor_user_id, actor_login, occurred_at)
			SELECT ?, u.users_id, u.users_login, ?, a.users_id, a.users_login, CURRENT_TIMESTAMP
			FROM ew_users u JOIN ew_users a ON a.users_id = ? WHERE u.users_id = ?');
		$statement->execute([$announcementId, $eventType, $actorId, $userId]);
	}
}
