<?php
if (!defined('IN_MY_SITE')) exit;

// Administrative access includes both the administrator and superadmin roles.
function isSuperAdmin(?userM $user): bool
{
	return $user instanceof userM && in_array($user->getLevel(), [0, 3], true);
}

function requireSuperAdmin(?userM $user): void
{
	if (!isSuperAdmin($user)) {
		http_response_code(403);
		exit('You are not allowed to perform this action.');
	}
}
