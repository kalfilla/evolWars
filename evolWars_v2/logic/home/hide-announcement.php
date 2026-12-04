<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'includes/auth/session.php';
requireCsrfToken();
$id = filter_var($_POST['announcementId'] ?? null, FILTER_VALIDATE_INT);
if ($id > 0) (new announcementDAO(databaseConnection()))->hide($id, $_SESSION['user']->getId());
redirect('/home');
