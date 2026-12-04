<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once "includes/auth/session.php";
requireCsrfToken();
$user = $_SESSION['user'] ?? null;
$announcementId = filter_var($_POST['announcementId'] ?? null, FILTER_VALIDATE_INT);
if ($user instanceof userM && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['markAnnouncementSeen']) && $announcementId !== false && $announcementId > 0) {
	(new announcementDAO(databaseConnection()))->markSeen($announcementId, (int)$user->getId());
}
redirect('/home');
