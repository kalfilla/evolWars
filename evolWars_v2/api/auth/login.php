<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'includes/auth/session.php';
require_once 'includes/auth/jwt.php';

$isJson = str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
$request = $isJson ? json_decode(file_get_contents('php://input'), true) : $_POST;
$request = is_array($request) ? $request : [];
$tokenMode = $isJson || ($request['token'] ?? null) === '1';

if ($tokenMode && !Jwt::enabled()) {
	apiJson(['error' => 'Token authentication is unavailable.'], 503);
	return;
}

$username = $request['username'] ?? $request['_user'] ?? null;
$password = $request['password'] ?? $request['_password'] ?? null;
$digest = $request['_passwordMD5'] ?? (is_string($password) && $password !== '' ? md5($password) : null);
$user = null;
if (is_string($username) && is_string($digest) && preg_match('/^[a-f0-9]{32}$/iD', $digest)) {
	$users = new userDAO(databaseConnection());
	$user = (new cLogin($users))->authenticate($username, $digest);
}
if ($user === null) {
	if ($tokenMode) apiJson(['error' => 'Invalid credentials.'], 401);
	else echo 'false';
	return;
}
if ($tokenMode) {
	apiJson(Jwt::pair($user));
	return;
}
openUserSession($user);
if (($request['_persistance'] ?? null) === 'on' && !(new cCookies($users))->remember($user)) {
	echo 'noCookie';
	return;
}
echo 'true';
