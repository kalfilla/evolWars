<?php
require_once __DIR__.'/../GenericDAO.php';
require_once __DIR__.'/../RecordConverter.php';

class userDAO extends GenericDAO
{
	protected const TABLE = 'ew_users';
	protected const KEY = 'users_id';
	protected const MODEL = userM::class;
	protected const FIELDS = [
		'users_id' => 'Id',
		'users_login' => 'Login',
		'users_password' => 'Pass',
		'users_email' => 'Email',
		'users_level' => 'Level',
		'users_nick' => 'Nick',
		'users_nombre' => 'Nombre',
		'users_apellido1' => 'Apellido1',
		'users_apellido2' => 'Apellido2',
		'users_comunidad' => 'Comunidad',
		'users_provincia' => 'Provincia',
		'users_poblacion' => 'Poblacion',
		'users_nacimiento' => 'Nacimiento',
		'users_baja' => 'Baja',
		'users_fechaBaja' => 'DeactivatedAt',
		'users_squad' => 'Squad',
		'users_location_id' => 'LocationId',
	];
	protected const WRITABLE = [
		'users_login',
		'users_password',
		'users_email',
		'users_level',
		'users_nick',
		'users_nombre',
		'users_apellido1',
		'users_apellido2',
		'users_comunidad',
		'users_provincia',
		'users_poblacion',
		'users_nacimiento',
		'users_squad',
		'users_location_id',
	];

	public function find(int $id): ?userM
	{
		return parent::find($id);
	}

	public function findByLogin(string $login): ?userM
	{
		return $this->one('SELECT * FROM ew_users WHERE users_login = ? AND users_baja = 0', [$login]);
	}

	public function findByCookie(string $cookie): ?userM
	{
		return $this->one('SELECT * FROM ew_users WHERE users_cookie = ? AND users_baja = 0', [$cookie]);
	}

	public function listAll(bool $includeDeleted = false): array
	{
		$where = $includeDeleted ? '' : ' WHERE users_baja = 0';
		return $this->many('SELECT * FROM ew_users'.$where.' ORDER BY users_login');
	}

	public function hasDeactivated(): bool
	{
		return (bool)$this->execute('SELECT EXISTS (SELECT 1 FROM ew_users WHERE users_baja <> 0)')->fetchColumn();
	}

	public function listFiltered(array $filters, bool $deactivated): array
	{
		$clauses = [$deactivated ? 'users_baja <> 0' : 'users_baja = 0'];
		$params = [];
		foreach (['username' => 'users_login', 'nickname' => 'users_nick', 'email' => 'users_email'] as $key => $column) {
			if ($filters[$key] === '') continue;
			$clauses[] = "strpos(lower($column), lower(?)) > 0";
			$params[] = $filters[$key];
		}
		return $this->many('SELECT * FROM ew_users WHERE '.implode(' AND ', $clauses).' ORDER BY users_login', $params);
	}

	public function setDeleted(userM $user, userM $actor, bool $deleted): bool
	{
		$sql = 'UPDATE ew_users SET users_baja = ?, "users_userBaja" = ?, "users_fechaBaja" = ?, users_cookie = NULL
			WHERE users_id = ? AND users_baja = ? AND (users_level <> 0 OR ? = 0)';
		return $this->execute($sql, [
			(int)$deleted, $deleted ? $actor->getId() : null, $deleted ? time() : $user->getDeactivatedAt(),
			$user->getId(), (int)!$deleted, $actor->getLevel(),
		])->rowCount() === 1;
	}

	public function setCookie(int $id, ?string $cookie): void
	{
		$this->execute('UPDATE ew_users SET users_cookie = ? WHERE users_id = ?', [$cookie, $id]);
	}
}
