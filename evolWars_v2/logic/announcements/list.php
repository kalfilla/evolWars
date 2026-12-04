<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once('includes/auth/authorization.php');
requireSuperAdmin($_SESSION['user'] ?? null);
require_once "includes/auth/session.php";
$announcementDao = new announcementDAO(databaseConnection());
$announcements = $announcementDao->listAll();
$readersByAnnouncement = [];
foreach ($announcements as $row) $readersByAnnouncement[(int)$row->id] = $announcementDao->listReads((int)$row->id);
$message = $_SESSION['announcementMessage'] ?? '';
unset($_SESSION['announcementMessage']);
global_variables::$title_section = 'Announcements - List';
