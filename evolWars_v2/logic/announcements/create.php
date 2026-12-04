<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once('logic/authorization.php');
requireSuperAdmin($_SESSION['user'] ?? null);
$announcement = null; $reads = []; $readEvents = []; $message = ''; $expiryValue = '';
global_variables::$title_section = 'Announcements - Create';
