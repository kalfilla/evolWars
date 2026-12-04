<?php
// Route tuple: methods, access, logic files, optional view and page title.
return [
	'/login' => [['GET'], 'public', ['logic/auth/login.php'], 'screen/auth/login.php'],
	'/logout' => [['GET'], 'public', ['logic/auth/logout.php'], 'screen/auth/logout.php'],
	'/home' => [['GET'], 'web', ['logic/home/index.php'], 'screen/home/index.php'],
	'/home/mark-seen' => [['POST'], 'web', ['logic/home/mark-seen.php']],
	'/users/create' => [['GET'], 'web', ['logic/users/add.php', 'logic/users/squad-options.php', 'logic/users/location-options.php'], 'screen/users/add.php'],
	'/users/edit' => [['GET'], 'web', ['logic/users/edit.php'], 'screen/users/edit.php'],
	'/users/list' => [['GET'], 'web', ['logic/users/list.php'], 'screen/users/list.php'],
	'/users/remove' => [['POST'], 'web', ['logic/users/change-status.php']],
	'/users/reactivate' => [['POST'], 'web', ['logic/users/change-status.php']],
	'/announcements/create' => [['GET'], 'web', ['logic/announcements/create.php'], 'screen/announcements/form.php'],
	'/announcements/edit' => [['GET'], 'web', ['logic/announcements/edit.php'], 'screen/announcements/form.php'],
	'/announcements/list' => [['GET'], 'web', ['logic/announcements/list.php'], 'screen/announcements/list.php'],
	'/announcements/save' => [['POST'], 'web', ['logic/announcements/save.php'], 'screen/announcements/form.php'],
	'/announcements/delete' => [['POST'], 'web', ['logic/announcements/delete.php']],
	'/announcements/reset-read' => [['POST'], 'web', ['logic/announcements/reset-read.php']],
	'/masters' => [['GET', 'POST'], 'web', ['logic/masters/manage.php'], 'screen/masters/manage.php'],
	'/squads/create' => [['GET'], 'web', ['logic/squads/add.php'], 'screen/squads/add.php'],
	'/teams/create' => [['GET'], 'web', [], 'screen/teams/add.php', 'Teams - Create'],
];
