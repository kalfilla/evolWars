<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once('includes/auth/authorization.php');
requireSuperAdmin($_SESSION['user'] ?? null);
require_once "includes/auth/session.php";
$announcement = null; $reads = []; $readEvents = []; $message = ''; $expiryValue = '';
global_variables::$title_section = 'Announcements - Create';
