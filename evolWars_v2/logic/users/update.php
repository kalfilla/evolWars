<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'includes/auth/authorization.php';
require_once 'logic/model-request.php';
$actor = $_SESSION['user'] ?? null;
$id = filter_var($_POST['userId'] ?? null, FILTER_VALIDATE_INT);
if (!$actor instanceof userM || !$id || ($id !== $actor->getId() && !isSuperAdmin($actor))) {
	http_response_code(403);
	echo '3';
	return;
}
try {
	$dao = new userDAO(databaseConnection());
	$user = $dao->find($id);
	if ($user === null || $user->isDeleted()) {
		http_response_code(404);
		echo '3';
		return;
	}
	$updated = userFromRequest($_POST, $user, isSuperAdmin($actor));
	if ($actor->getLevel() !== 0 && ($user->getLevel() === 0 || $updated->getLevel() === 0)) {
		http_response_code(403);
		echo '3';
		return;
	}
	$saved = $dao->save($updated);
	if ($id === $actor->getId() && session_status() === PHP_SESSION_ACTIVE) $_SESSION['user'] = $saved;
	echo '1';
} catch (PDOException $error) {
	echo $error->getCode() === '23505' ? '2' : '3';
} catch (InvalidArgumentException | RuntimeException $error) {
	echo '3';
}
