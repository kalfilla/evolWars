<?php
require_once __DIR__.'/../GenericDAO.php';
require_once __DIR__.'/../RecordConverter.php';

class squadDAO extends GenericDAO
{
	protected const TABLE = 'ew_squads';
	protected const KEY = 'squads_id';
	protected const MODEL = squadM::class;
	protected const FIELDS = [
		'squads_id' => 'Id',
		'squads_nombre' => 'Nombre',
		'squads_teams_id' => 'Team',
		'squads_fechaAlta' => 'Falta',
		'squads_baja' => 'Baja',
		'squads_fechaBaja' => 'Fbaja',
	];
	protected const WRITABLE = [
		'squads_nombre',
		'squads_teams_id',
		'squads_fechaAlta',
		'squads_baja',
		'squads_fechaBaja',
	];

	public function listActive(): array
	{
		return $this->many('SELECT * FROM ew_squads WHERE squads_baja = 0 ORDER BY squads_nombre');
	}
	public function listAll(): array
	{
		return $this->many('SELECT * FROM ew_squads ORDER BY squads_baja, squads_nombre');
	}

	public function listForTeam(int $teamId): array
	{
		return $this->many('SELECT * FROM ew_squads WHERE squads_teams_id=? AND squads_baja=0 ORDER BY squads_nombre', [$teamId]);
	}
}
