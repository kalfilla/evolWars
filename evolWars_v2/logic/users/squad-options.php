<?php
if (!defined('IN_MY_SITE')) exit;

$squadDao = new squadDAO(databaseConnection());
$activeSquads = $isUserAdmin ? $squadDao->listActive() : [];
$selectedSquadId = $user->getSquad();
if ($isUserAdmin && $selectedSquadId !== null) {
	$selectedSquad = $squadDao->find($selectedSquadId);
	if ($selectedSquad !== null && $selectedSquad->getBaja() !== 0) $activeSquads[] = $selectedSquad;
}

$birthDate = $user->getNacimiento();
$birthInputType = 'date';
if (preg_match('~^(\d{2})/(\d{2})/(\d{4})$~D', $birthDate, $parts)
	&& checkdate((int)$parts[2], (int)$parts[1], (int)$parts[3])) {
	$birthDate = $parts[3].'-'.$parts[2].'-'.$parts[1];
} elseif ($birthDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $birthDate)) {
	$birthInputType = 'text';
}
