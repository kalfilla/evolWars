<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'logic/authorization.php';
require_once 'logic/session.php';
requireSuperAdmin($_SESSION['user'] ?? null);
$currentUser = $_SESSION['user'];
$userDao = new userDAO(databaseConnection());
$filters = [];
foreach (['username', 'nickname', 'email'] as $field) {
	$filters[$field] = is_string($_GET[$field] ?? null) ? trim($_GET[$field]) : '';
}
$users = $userDao->listFiltered($filters, false);
$showDeactivated = $userDao->hasDeactivated();
$deactivated = $showDeactivated ? $userDao->listFiltered($filters, true) : [];
$message = $_SESSION['userMessage'] ?? '';
unset($_SESSION['userMessage']);
global_variables::$title_section = 'Users - List';
