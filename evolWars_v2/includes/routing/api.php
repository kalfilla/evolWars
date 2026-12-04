<?php

function apiJson(array $payload, int $status = 200): void
{
	http_response_code($status);
	header('Content-Type: application/json; charset=UTF-8');
	header('Cache-Control: no-store');
	echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}

function authorizeApi(bool $acceptsBearer): bool
{
	require_once 'includes/auth/restore-session.php';
	require_once 'includes/auth/jwt.php';
	$authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
	if ($authorization !== null) {
		$auth = preg_match('/^Bearer ([A-Za-z0-9_.-]+)$/iD', $authorization, $match)
			? Jwt::authenticate($match[1], 'access') : null;
		if ($auth === null) {
			header('WWW-Authenticate: Bearer');
			apiJson(['error' => 'Invalid or expired access token.'], 401);
			return false;
		}
		if (!$acceptsBearer) {
			apiJson(['error' => 'This endpoint closes browser sessions.'], 400);
			return false;
		}
		if (session_status() === PHP_SESSION_ACTIVE) session_abort();
		$_SESSION = ['valid' => true, 'user' => $auth[0]];
	} elseif (!restoreWebSession()) {
		header('WWW-Authenticate: Bearer');
		apiJson(['error' => 'Authentication required.'], 401);
		return false;
	}
	return true;
}
