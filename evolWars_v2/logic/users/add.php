<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once('logic/authorization.php');
requireSuperAdmin($_SESSION['user'] ?? null);
global_variables::$title_section = 'Users - Create';
$user = new userM();
$isEditForm = false;
$isUserAdmin = true;
$canManageSuperadmin = (int)$_SESSION['user']->getLevel() === 0;
