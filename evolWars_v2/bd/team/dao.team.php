<?php
require_once __DIR__.'/../GenericDAO.php';
require_once __DIR__.'/../RecordConverter.php';

class teamDAO extends GenericDAO
{
	protected const TABLE = 'ew_teams';
	protected const KEY = 'teams_id';
	protected const MODEL = teamM::class;
	protected const FIELDS = [
		'teams_id' => 'Id',
		'teams_nombre' => 'Nombre',
		'teams_userAlta' => 'UAlta',
		'teams_fechaAlta' => 'Falta',
		'teams_userModi' => 'Umodif',
		'teams_fechaModi' => 'Fmodif',
		'teams_baja' => 'Baja',
		'teams_userBaja' => 'Ubaja',
		'teams_fechaBaja' => 'Fbaja',
	];
	protected const WRITABLE = [
		'teams_nombre',
		'teams_userAlta',
		'teams_fechaAlta',
		'teams_userModi',
		'teams_fechaModi',
		'teams_baja',
		'teams_userBaja',
		'teams_fechaBaja',
	];

	public function listActive(): array
	{
		return $this->many('SELECT * FROM ew_teams WHERE teams_baja = 0 ORDER BY teams_nombre');
	}
	public function listAll(): array
	{
		return $this->many('SELECT * FROM ew_teams ORDER BY teams_baja, teams_nombre');
	}
}
