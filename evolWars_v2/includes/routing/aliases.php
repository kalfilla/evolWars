<?php
function canonicalRoute(string $path, string $method, array $request): string
{
	$aliases = [
		'' => '/login', '/index.php' => '/login', '/logoff.php' => '/logout',
		'/users' => '/users/list', '/announcements' => '/announcements/list',
		'/squads' => '/squads/list', '/teams' => '/teams/list',
		'/api/users' => '/api/users/create', '/api/squads' => '/api/squads/create', '/api/teams' => '/api/teams/create',
	];
	$action = is_string($request['action'] ?? null) ? $request['action'] : '';
	$sections = [
		'/users.php' => ['users', 'list', ['create', 'edit', 'list', 'remove', 'reactivate']],
		'/announcements.php' => ['announcements', 'list', ['create', 'edit', 'list', 'save', 'delete', 'reset-read']],
		'/squads.php' => ['squads', 'list', ['create', 'list', 'view', 'edit']],
		'/teams.php' => ['teams', 'list', ['create', 'list', 'view', 'edit']],
		'/masters.php' => ['masters', '', []],
	];
	if (isset($sections[$path])) {
		[$section, $default, $allowed] = $sections[$path];
		$selected = in_array($action, $allowed, true) ? $action : $default;
		return rtrim('/'.$section.'/'.$selected, '/');
	}
	if ($path === '/home.php') {
		return $action === 'mark-seen' || ($method === 'POST' && isset($_POST['markAnnouncementSeen']))
			? '/home/mark-seen' : '/home';
	}
	if ($path === '/evolWars_WS.php') {
		$resource = $request['reqCode'] ?? '';
		return match ($resource) {
			'validateLogin' => '/api/auth/login',
			'logoff' => '/api/auth/logout',
			'changelog' => '/legacy/changelog',
			'users' => in_array($action, ['create', 'update'], true) ? '/api/users/'.$action : '',
			'squads', 'teams' => $action === 'create' ? '/api/'.$resource.'/create' : '',
			default => '',
		};
	}
	return $aliases[$path] ?? $path;
}
