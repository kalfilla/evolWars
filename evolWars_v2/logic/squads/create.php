<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'logic/groups/create.php';

try {
	createGroup('squads', $_SESSION['user'], $_POST);
	echo '1';
} catch (DomainException $error) {
	http_response_code(403);
	echo '3';
} catch (PDOException $error) {
	echo $error->getCode() === '23505' ? '2' : '3';
} catch (InvalidArgumentException $error) {
	echo '3';
}
