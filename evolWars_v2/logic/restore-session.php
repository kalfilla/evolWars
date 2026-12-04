<?php
if (!defined('IN_MY_SITE')) exit;
require_once __DIR__.'/session.php';

function restoreWebSession(): bool
{
	$existing = $_SESSION['user'] ?? null;
	$cookie = $_COOKIE['EWCCC'] ?? null;
	$debugSecret = getenv('EVOLWARS_DEBUG_KEY');
	$debugLogin = getenv('EVOLWARS_DEBUG_USER');
	$debugKey = $_SERVER['HTTP_X_EVOLWARS_DEBUG'] ?? null;
	$debug = PHP_SAPI === 'cli-server'
		&& in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
		&& is_string($debugSecret) && strlen($debugSecret) >= 32 && is_string($debugLogin) && $debugLogin !== ''
		&& is_string($debugKey) && hash_equals($debugSecret, $debugKey);

	if (!$existing instanceof userM && !is_string($cookie) && !$debug) return false;
	$users = new userDAO(databaseConnection());
	$user = null;
	if ($debug) {
		$candidate = $users->findByLogin($debugLogin);
		if ($candidate !== null && in_array($candidate->getLevel(), [0, 3], true)) $user = $candidate;
	}
	if ($user === null && $existing instanceof userM && $existing->getId() !== null) {
		$user = $users->find($existing->getId());
		if ($user === null || $user->isDeleted() || !hash_equals($existing->getPass(), $user->getPass())) {
			unset($_SESSION['valid'], $_SESSION['user']);
			return false;
		}
	}
	if ($user === null && is_string($cookie)) {
		$remember = new cCookies($users);
		$user = $remember->restore($cookie);
		if ($user !== null) $remember->remember($user);
	}
	if ($user === null) return false;
	if (!$existing instanceof userM || $existing->getId() !== $user->getId()) openUserSession($user);
	$_SESSION['user'] = $user;
	$_SESSION['valid'] = true;
	return true;
}
