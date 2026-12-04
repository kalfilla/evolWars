<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'bd/masters/dao.master.php';
$locationPath = $user->getLocationId() === null ? [] : (new MasterDAO(databaseConnection()))->path($user->getLocationId());
$legacyLocation = $locationPath ? '' : implode(' / ', array_filter([$user->getComunidad(), $user->getProvincia(), $user->getPoblacion()]));

$birthDate = $user->getNacimiento();
$birthInputType = 'date';
if (preg_match('~^(\d{2})/(\d{2})/(\d{4})$~D', $birthDate, $parts)
	&& checkdate((int)$parts[2], (int)$parts[1], (int)$parts[3])) {
	$birthDate = $parts[3].'-'.$parts[2].'-'.$parts[1];
} elseif ($birthDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $birthDate)) {
	$birthInputType = 'text';
}
