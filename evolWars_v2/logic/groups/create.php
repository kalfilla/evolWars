<?php
require_once 'logic/groups/permissions.php';
require_once 'logic/model-request.php';

function createGroup(string $scope, userM $actor, array $request): teamM|squadM
{
	$name = requestText($request, '_nombre');
	if ($name === '' || strlen($name) > 100) throw new InvalidArgumentException('Introduzca un nombre válido.');
	if ($scope === 'teams') {
		if (!isSuperAdmin($actor)) throw new DomainException('Permiso insuficiente.');
		$team = new teamM();
		$team->setNombre($name);
		$team->setUAlta($actor->getId());
		$team->setFalta(requestDate($request, '_falta') ?? time());
		return (new teamDAO(databaseConnection()))->save($team);
	}

	$teamId = filter_var($request['_team'] ?? null, FILTER_VALIDATE_INT);
	$team = $teamId > 0 ? (new teamDAO(databaseConnection()))->find($teamId) : null;
	if (!$team instanceof teamM || $team->getBaja()) throw new InvalidArgumentException('Seleccione un equipo activo.');
	if (groupRank($actor, $team, new MembershipDAO(databaseConnection())) < 3) throw new DomainException('Permiso insuficiente.');
	$squad = new squadM();
	$squad->setNombre($name);
	$squad->setTeam($teamId);
	$squad->setFalta(requestDate($request, '_falta') ?? time());
	return (new squadDAO(databaseConnection()))->save($squad);
}
