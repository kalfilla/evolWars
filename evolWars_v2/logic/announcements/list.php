<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once('logic/authorization.php');
requireSuperAdmin($_SESSION['user'] ?? null);
$announcementDao = new announcementDAO(databaseConnection());
$announcements = $announcementDao->listAll();
$readersByAnnouncement = [];
foreach ($announcements as $row) $readersByAnnouncement[(int)$row->id] = $announcementDao->listReads((int)$row->id);
$message = $_SESSION['announcementMessage'] ?? '';
unset($_SESSION['announcementMessage']);
global_variables::$title_section = 'Announcements - List';
