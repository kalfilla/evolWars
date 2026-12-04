<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once('includes/auth/authorization.php');
requireSuperAdmin($_SESSION['user'] ?? null);
require_once "includes/auth/session.php";
requireCsrfToken();
$announcementId = filter_var($_POST['announcementId'] ?? null, FILTER_VALIDATE_INT);
$userId = filter_var($_POST['userId'] ?? null, FILTER_VALIDATE_INT);
$announcementDao = new announcementDAO(databaseConnection());
$actor = $_SESSION['user'];
$reset = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resetRead']) && $announcementId !== false && $announcementId > 0 && $userId !== false && $userId > 0 && $announcementDao->resetRead($announcementId, $userId, (int)$actor->getId());
$_SESSION['announcementMessage'] = $reset ? 'Read status reset for that user.' : 'No read status was recorded for that user.';
redirect('/announcements/edit?announcementId=' . (int)($announcementId ?: 0));
