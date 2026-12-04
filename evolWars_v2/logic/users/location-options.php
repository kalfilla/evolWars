<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'bd/masters/dao.master.php';
$locationPath = $user->getLocationId() === null ? [] : (new MasterDAO(databaseConnection()))->path($user->getLocationId());
$legacyLocation = $locationPath ? '' : implode(' / ', array_filter([$user->getComunidad(), $user->getProvincia(), $user->getPoblacion()]));
