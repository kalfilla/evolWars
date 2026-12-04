<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once('includes/auth/authorization.php');
requireSuperAdmin($_SESSION['user'] ?? null);
require_once "includes/auth/session.php";
$announcementId = filter_var($_REQUEST['announcementId'] ?? null, FILTER_VALIDATE_INT);
$announcementDao = new announcementDAO(databaseConnection());
$announcement = ($announcementId !== false && $announcementId > 0) ? $announcementDao->load($announcementId) : null;
if (!$announcement) { http_response_code(404); exit('Announcement not found.'); }
$reads = $announcementDao->listReads((int)$announcement->id);
$readEvents = $announcementDao->listReadEvents((int)$announcement->id);
$message = $_SESSION['announcementMessage'] ?? '';
unset($_SESSION['announcementMessage']);
$expiryValue = $announcement->expiresAt ? date('Y-m-d\\TH:i', strtotime($announcement->expiresAt)) : '';
global_variables::$title_section = 'Announcements - Edit';
