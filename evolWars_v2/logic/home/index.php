<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once "includes/auth/session.php";
$user = $_SESSION['user'] ?? null;
$announcements = $user instanceof userM ? (new announcementDAO(databaseConnection()))->listActiveForUser((int)$user->getId()) : [];
global_variables::$title_section = 'Home';
