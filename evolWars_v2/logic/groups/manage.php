<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'logic/groups/create.php';
require_once 'includes/auth/session.php';
require_once 'bd/masters/dao.master.php';

[, $scope, $mode] = explode('/', $path, 3);
$url = '/'.$scope;
$isTeam = $scope === 'teams';
$pdo = databaseConnection();
$dao = $isTeam ? new teamDAO($pdo) : new squadDAO($pdo);
$members = new MembershipDAO($pdo);
$actor = $_SESSION['user'];
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$title = $isTeam ? 'Teams' : 'Squads';
global_variables::$title_section = $title;
$message = $_SESSION['groupMessage'] ?? '';
unset($_SESSION['groupMessage']);

$managedTeams = $isTeam ? [] : array_filter((new teamDAO($pdo))->listActive(),
	fn(teamM $team): bool => groupRank($actor, $team, $members) >= 3);
$mayCreate = $isTeam ? isSuperAdmin($actor) : (bool)$managedTeams;
$roleEntries = (new MasterDAO($pdo))->children('scope-role', null);
$roles = array_column($roleEntries, 'label', 'code');
if ($isTeam) unset($roles['war-arranger']);

if ($mode === 'list') {
	$search = is_string($_GET['name'] ?? null) ? trim($_GET['name']) : '';
	$groups = [];
	foreach ($dao->listAll() as $row) {
		$parent = !$isTeam && $row->getTeam() !== null ? (new teamDAO($pdo))->find($row->getTeam()) : null;
		$rank = groupRank($actor, $row, $members);
		if ($parent?->getBaja() && !isSuperAdmin($actor)) continue;
		if ($row->getBaja() && $rank < 3) continue;
		if ($search !== '' && stripos($row->getNombre().' '.($parent?->getNombre() ?? ''), $search) === false) continue;
		$groups[] = ['model' => $row, 'rank' => $rank, 'parent' => $parent?->getNombre() ?? ''];
	}
	return;
}
if ($mode === 'create') {
	$group = null;
	if (!$mayCreate) { http_response_code(403); exit('Permiso insuficiente.'); }
	if ($isPost) {
		requireCsrfToken();
		try {
			$created = createGroup($scope, $actor, $_POST);
			redirect($url.'/edit?id='.$created->getId());
		} catch (InvalidArgumentException | DomainException | PDOException $error) {
			$message = $error instanceof PDOException ? 'No se pudo guardar. Compruebe que el nombre sea único.' : $error->getMessage();
		}
	}
	return;
}

$group = $id > 0 ? $dao->find($id) : null;
if ($group === null) { http_response_code(404); exit('Grupo no encontrado.'); }
$rank = groupRank($actor, $group, $members);
$parent = !$isTeam && $group->getTeam() !== null ? (new teamDAO($pdo))->find($group->getTeam()) : null;
if ($parent?->getBaja() && !isSuperAdmin($actor)) { http_response_code(404); exit('Equipo inactivo.'); }
$canManage = $rank >= 3;
$active = !$group->getBaja() && !$parent?->getBaja();
if (($mode === 'edit' && !$canManage) || (!$canManage && !$active)) {
	http_response_code(403);
	exit('Permiso insuficiente.');
}
if ($isPost) {
	requireCsrfToken();
	$operation = $_POST['operation'] ?? null;
	try {
		if ($operation === 'status' && $canManage) {
			$group->setBaja($group->getBaja() ? 0 : 1);
			$group->setFbaja($group->getBaja() ? time() : null);
			if ($isTeam) $group->setUbaja($group->getBaja() ? $actor->getId() : null);
			$dao->save($group);
			$_SESSION['groupMessage'] = 'Estado actualizado.';
		} elseif ($operation === 'edit' && $canManage && $active) {
			$name = requestText($_POST, '_nombre');
			if ($name === '' || strlen($name) > 100) throw new InvalidArgumentException('Introduzca un nombre válido.');
			$group->setNombre($name);
			if ($isTeam) {
				$group->setUmodif($actor->getId());
				$group->setFmodif(time());
			} elseif (array_key_exists('_team', $_POST)) {
				$destination = filter_var($_POST['_team'], FILTER_VALIDATE_INT);
				if ($destination !== $group->getTeam()) {
					if (!$destination || !array_filter($managedTeams, fn(teamM $team): bool => $team->getId() === $destination)) {
						http_response_code(403);
						exit('No puede mover la escuadra a ese equipo.');
					}
					$group->setTeam($destination);
				}
			}
			$dao->save($group);
			$_SESSION['groupMessage'] = 'Cambios guardados.';
		} elseif ($operation === 'assign' && $canManage && $active) {
			$user = filter_var($_POST['user'] ?? null, FILTER_VALIDATE_INT);
			$role = requestText($_POST, 'role');
			$target = $user > 0 ? (new userDAO($pdo))->find($user) : null;
			if (!$target || $target->isDeleted() || ($role !== '' && !isset($roles[$role]))) {
				throw new InvalidArgumentException('Usuario o permiso no válido.');
			}
			if ($user === $actor->getId() || ($rank < 4 && ($role === 'owner' || $members->role($user, $scope, $id) === 'owner'))) {
				http_response_code(403);
				exit('No puede modificar ese permiso.');
			}
			$members->assign($scope, $id, $user, $role);
			$_SESSION['groupMessage'] = 'Asignación actualizada.';
		} elseif (!$isTeam && $active && $operation === 'event' && $rank >= 2) {
			$name = requestText($_POST, 'title');
			$starts = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', requestText($_POST, 'starts'));
			if ($name === '' || strlen($name) > 160 || !$starts || $starts <= new DateTimeImmutable()) {
				throw new InvalidArgumentException('Indique el título y una fecha futura.');
			}
			$members->addEvent($id, $actor->getId(), $name, $starts->format(DATE_ATOM));
			$_SESSION['groupMessage'] = 'Evento creado.';
		} elseif (!$isTeam && $active && $operation === 'response' && $rank >= 1) {
			$event = filter_var($_POST['event'] ?? null, FILTER_VALIDATE_INT);
			if (!$event) throw new InvalidArgumentException('Evento no válido.');
			$members->respond($id, $event, $actor->getId(), ($_POST['confirmed'] ?? null) === '1');
			$_SESSION['groupMessage'] = 'Respuesta guardada.';
		} else {
			http_response_code(403);
			exit('Permiso insuficiente.');
		}
	} catch (InvalidArgumentException | PDOException $error) {
		$_SESSION['groupMessage'] = $error instanceof PDOException ? 'No se pudo guardar el cambio.' : $error->getMessage();
	}
	redirect($url.'/'.($mode === 'edit' ? 'edit' : 'view').'?id='.$id);
}
$assigned = $members->members($scope, $id);
$mayEditMemberships = $canManage && $active && $mode === 'edit';
$assignedIds = array_fill_keys(array_column($assigned, 'users_id'), true);
$availableUsers = $mayEditMemberships ? array_filter((new userDAO($pdo))->listAll(),
	static fn(userM $user): bool => $user->getId() !== $actor->getId() && !isset($assignedIds[$user->getId()])) : [];
$events = !$isTeam && $rank >= 1 && $active ? $members->events($id, $actor->getId()) : [];
$children = $isTeam && $active ? (new squadDAO($pdo))->listForTeam($id) : [];
