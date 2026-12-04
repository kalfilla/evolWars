<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'logic/model-request.php';

try {
	$squad = new squadM();
	$squad->setNombre(requestText($_POST, '_nombre'));
	if ($squad->getNombre() === '') throw new InvalidArgumentException('Name required.');
	$squad->setFalta(requestDate($_POST, '_falta') ?? time());
	$squad->setBaja((int)isset($_POST['_baja']));
	$squad->setFbaja(requestDate($_POST, '_fbaja'));
	$teamId = filter_var($_POST['_team'] ?? null, FILTER_VALIDATE_INT);
	$squad->setTeam($teamId > 0 ? $teamId : null);
	(new squadDAO(databaseConnection()))->save($squad);
	echo '1';
} catch (PDOException $error) {
	echo $error->getCode() === '23505' ? '2' : '3';
} catch (InvalidArgumentException $error) {
	echo '3';
}
