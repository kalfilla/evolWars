<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once('includes/auth/authorization.php');
requireSuperAdmin($_SESSION['user'] ?? null);
require_once "includes/auth/session.php";
requireCsrfToken();
$announcementId = filter_var($_POST['announcementId'] ?? null, FILTER_VALIDATE_INT);
$announcementDao = new announcementDAO(databaseConnection());
$deleted = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deleteAnnouncement']) && $announcementId !== false && $announcementId > 0 && $announcementDao->delete($announcementId);
$_SESSION['announcementMessage'] = $deleted ? 'Announcement deleted.' : 'Announcement not found.';
redirect('/announcements/list');
