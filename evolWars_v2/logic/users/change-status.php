<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'includes/auth/authorization.php';

$actor = $_SESSION['user'] ?? null;
requireSuperAdmin($actor);
$deactivate = $path === '/users/remove';
if (!$deactivate && $actor->getLevel() !== 0) {
	http_response_code(403);
	exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Allow: POST');
	http_response_code(405);
	exit;
}
requireCsrfToken();
$id = filter_var($_POST['userId'] ?? null, FILTER_VALIDATE_INT);
$dao = new userDAO(databaseConnection());
$user = $id > 0 ? $dao->find($id) : null;
if ($user === null || $id === $actor->getId() || ($user->getLevel() === 0 && $actor->getLevel() !== 0)) {
	$_SESSION['userMessage'] = 'This account cannot be changed.';
} elseif ($dao->setDeleted($user, $actor, $deactivate)) {
	$_SESSION['userMessage'] = $deactivate ? 'User deactivated.' : 'User reactivated.';
} else {
	$_SESSION['userMessage'] = 'The account status was already changed.';
}
redirect('/users/list');
