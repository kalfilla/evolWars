<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'logic/model-request.php';

try {
	$team = new teamM();
	$team->setNombre(requestText($_POST, '_nombre'));
	if ($team->getNombre() === '') throw new InvalidArgumentException('Name required.');
	$team->setUAlta($_SESSION['user']->getId());
	$team->setFalta(requestDate($_POST, '_falta') ?? time());
	(new teamDAO(databaseConnection()))->save($team);
	echo '1';
} catch (PDOException $error) {
	echo $error->getCode() === '23505' ? '2' : '3';
} catch (InvalidArgumentException $error) {
	echo '3';
}
