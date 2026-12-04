<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'includes/auth/authorization.php';
require_once 'logic/model-request.php';
$actor = $_SESSION['user'] ?? null;
if (!isSuperAdmin($actor)) {
	http_response_code(403);
	echo '3';
	return;
}
try {
	$user = userFromRequest($_POST);
	if ($user->getLevel() === 0 && $actor->getLevel() !== 0) {
		http_response_code(403);
		echo '3';
		return;
	}
	(new userDAO(databaseConnection()))->save($user);
	echo '1';
} catch (PDOException $error) {
	echo $error->getCode() === '23505' ? '2' : '3';
} catch (InvalidArgumentException $error) {
	echo '3';
}
