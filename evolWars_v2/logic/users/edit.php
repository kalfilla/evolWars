<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once('logic/authorization.php');
$currentUser = $_SESSION['user'] ?? null;
$userId = filter_var($_REQUEST['userId'] ?? ($currentUser instanceof userM ? $currentUser->getId() : null), FILTER_VALIDATE_INT);
if (!($currentUser instanceof userM) || ($userId === false ? !isSuperAdmin($currentUser) : ($userId !== (int)$currentUser->getId() && !isSuperAdmin($currentUser)))) {
    http_response_code(403);
    exit('You are not allowed to edit this user.');
}
$userDao = new userDAO(databaseConnection());
$user = $userId > 0 ? $userDao->find($userId) : null;
$isUser = $user !== null && !$user->isDeleted();
if ($isUser && (int)$user->getLevel() === 0 && (int)$currentUser->getLevel() !== 0) { http_response_code(403); exit('Only a superadmin can manage a superadmin account.'); }
$isEditForm = true;
$isUserAdmin = isSuperAdmin($currentUser);
$canManageSuperadmin = (int)$currentUser->getLevel() === 0;
global_variables::$title_section = 'Users - Edit';

if ($isUser) {
	require 'logic/users/squad-options.php';
	require 'logic/users/location-options.php';
}
