<?php
return [
	'/api/auth/login' => [['POST'], 'public', ['api/auth/login.php']],
	'/api/auth/refresh' => [['POST'], 'public', ['api/auth/refresh.php']],
	'/api/auth/me' => [['GET'], 'api', ['api/auth/me.php']],
	'/api/auth/logout' => [['POST'], 'cookie-api', ['api/auth/logout.php']],
	'/api/changelog' => [['GET'], 'public', ['api/changelog/list.php']],
	'/api/masters/children' => [['GET'], 'api', ['api/masters/children.php']],
	'/api/users/create' => [['POST'], 'api', ['api/users/create.php']],
	'/api/users/update' => [['POST'], 'api', ['api/users/update.php']],
	'/api/squads/create' => [['POST'], 'api', ['api/squads/create.php']],
	'/api/teams/create' => [['POST'], 'api', ['api/teams/create.php']],
	'/legacy/changelog' => [['GET', 'POST'], 'public', ['api/changelog/legacy.php']],
];
