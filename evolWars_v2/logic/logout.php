<?php
if (!defined('IN_MY_SITE')) exit;

function logoutUser(): bool
{
	$user = $_SESSION['user'] ?? null;
	$users = new userDAO(databaseConnection());
	if ($user instanceof userM && $user->getId() !== null) $users->setCookie($user->getId(), null);
	$_SESSION = [];
	if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
	return (new cCookies($users))->clear();
}
