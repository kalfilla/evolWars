<?php
final class MembershipDAO
{
	public function __construct(private PDO $pdo) {}

	private function query(string $sql, array $params = []): PDOStatement
	{
		$stmt = $this->pdo->prepare($sql);
		$stmt->execute($params);
		return $stmt;
	}

	private function column(string $scope): string
	{
		return match ($scope) {
			'teams' => 'team_id', 'squads' => 'squad_id',
			default => throw new InvalidArgumentException('Invalid scope'),
		};
	}

	public function role(int $user, string $scope, int $id): ?string
	{
		return $this->query('SELECT r.code FROM ew_memberships m JOIN ew_master_data r ON r.id=m.role_id
			WHERE r.master_code=\'scope-role\' AND m.user_id=? AND m.'.$this->column($scope).'=?', [$user,$id])->fetchColumn() ?: null;
	}

	public function members(string $scope, int $id): array
	{
		return $this->query('SELECT u.users_id, u.users_login, r.code AS role
			FROM ew_memberships m JOIN ew_users u ON u.users_id=m.user_id JOIN ew_master_data r ON r.id=m.role_id
			WHERE u.users_baja=0 AND m.'.$this->column($scope).'=? ORDER BY u.users_login', [$id])->fetchAll();
	}

	public function assign(string $scope, int $id, int $user, string $role): void
	{
		$column = $this->column($scope);
		if ($role === '') {
			$this->query("DELETE FROM ew_memberships WHERE $column=? AND user_id=?", [$id,$user]);
			return;
		}
		$this->query("INSERT INTO ew_memberships (user_id,$column,role_id)
			SELECT ?,?,r.id FROM ew_master_data r WHERE r.master_code='scope-role' AND r.code=?
			ON CONFLICT (user_id,team_id,squad_id) DO UPDATE SET role_id=EXCLUDED.role_id", [$user,$id,$role]);
	}

	public function events(int $squad, int $user): array
	{
		return $this->query('SELECT e.id,e.title,e.starts_at,r.confirmed,
			(SELECT count(*) FROM ew_event_responses c JOIN ew_users u ON c.user_id=u.users_id
			 WHERE c.event_id=e.id AND c.confirmed AND u.users_baja=0) AS confirmations
			FROM ew_squad_events e LEFT JOIN ew_event_responses r ON r.event_id=e.id AND r.user_id=?
			WHERE e.squad_id=? ORDER BY e.starts_at DESC', [$user,$squad])->fetchAll();
	}

	public function addEvent(int $squad, int $actor, string $title, string $starts): void
	{
		$this->query('INSERT INTO ew_squad_events (squad_id,created_by,title,starts_at) VALUES (?,?,?,?)', [$squad,$actor,$title,$starts]);
	}

	public function respond(int $squad, int $event, int $user, bool $confirmed): void
	{
		$this->query('INSERT INTO ew_event_responses (event_id,user_id,confirmed)
			SELECT id,?,CAST(? AS boolean) FROM ew_squad_events WHERE id=? AND squad_id=? AND starts_at>CURRENT_TIMESTAMP
			ON CONFLICT (event_id,user_id) DO UPDATE SET confirmed=EXCLUDED.confirmed',
			[$user,(int)$confirmed,$event,$squad]);
	}
}
