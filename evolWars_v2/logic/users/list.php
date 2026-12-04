<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'includes/auth/authorization.php';
require_once 'includes/auth/session.php';
$currentUser = $_SESSION['user'];
$canAdmin = isSuperAdmin($currentUser);
$userDao = new userDAO(databaseConnection());
$filters = [];
foreach (['username', 'nickname', 'email'] as $field) {
	$filters[$field] = is_string($_GET[$field] ?? null) ? trim($_GET[$field]) : '';
}
if (!$canAdmin) $filters['email'] = '';
$users = $userDao->listFiltered($filters, false);
$showDeactivated = $canAdmin && $userDao->hasDeactivated();
$deactivated = $showDeactivated ? $userDao->listFiltered($filters, true) : [];
$message = $_SESSION['userMessage'] ?? '';
unset($_SESSION['userMessage']);
global_variables::$title_section = 'Users - List';
