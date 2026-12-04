<?php
function openUserSession(userM $user): void
{
	session_regenerate_id(true);
	$_SESSION = ['valid' => true, 'user' => $user];
}

function csrfToken(): string
{
	return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function requireCsrfToken(): void
{
	$provided = $_POST['csrf'] ?? null;
	if (!is_string($provided) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $provided)) {
		http_response_code(403);
		exit('Invalid form token.');
	}
}
