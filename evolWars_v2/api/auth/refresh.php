<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'includes/auth/jwt.php';

$request = json_decode(file_get_contents('php://input'), true);
$token = $request['refresh_token'] ?? $_POST['refresh_token'] ?? null;
$auth = is_string($token) ? Jwt::authenticate($token, 'refresh') : null;
if ($auth === null) {
	apiJson(['error' => 'Invalid or expired refresh token.'], 401);
	return;
}
apiJson(Jwt::pair(...$auth));
