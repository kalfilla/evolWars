<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'includes/auth/authorization.php';

$menuUser = $_SESSION['user'] ?? null;
$menuLevel = $menuUser instanceof userM ? (int) $menuUser->getLevel() : null;
$userMenuAdmin = isSuperAdmin($menuUser);
$menuRole = match ($menuLevel) {
	0 => 'Superadmin',
	3 => 'Administrator',
	null => 'Unknown',
	default => $menuLevel >= 5 ? 'Member' : 'Unassigned',
};
