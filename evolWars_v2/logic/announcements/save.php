<?php
if (!defined('IN_MY_SITE')) die('Esta página no es pública');
require_once('includes/auth/authorization.php');
requireSuperAdmin($_SESSION['user'] ?? null);
require_once "includes/auth/session.php";
requireCsrfToken();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Allow: POST');
	http_response_code(405);
	exit;
}
$actor = $_SESSION['user'];
$announcementId = filter_var($_POST['announcementId'] ?? null, FILTER_VALIDATE_INT);
$announcementId = ($announcementId !== false && $announcementId > 0) ? $announcementId : null;
$title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
$body = is_string($_POST['body'] ?? null) ? trim($_POST['body']) : '';
$priority = filter_var($_POST['priority'] ?? null, FILTER_VALIDATE_INT);
$expiresInput = is_string($_POST['expires_at'] ?? null) ? trim($_POST['expires_at']) : '';
$expiresAt = null;
$message = '';
if ($expiresInput !== '') {
	$date = DateTime::createFromFormat('!Y-m-d\\TH:i', $expiresInput);
	if (!$date || $date->format('Y-m-d\\TH:i') !== $expiresInput) $message = 'Invalid expiration date.';
	elseif ($date <= new DateTime()) $message = 'Expiration must be in the future.';
	else $expiresAt = $date->format('Y-m-d H:i:sP');
}
if ($message === '' && ($title === '' || strlen($title) > 200 || $body === '' || $priority === false || !in_array($priority, [0, 1, 2], true))) $message = 'Title, message, or priority is invalid.';
$announcementDao = new announcementDAO(databaseConnection());
$announcement = $announcementId === null ? null : $announcementDao->load($announcementId);
if ($announcementId !== null && !$announcement) { http_response_code(404); exit('Announcement not found.'); }
if ($message === '') {
	$saved = $announcementDao->save(new announcementM($announcementId, $title, $body, $priority, $expiresAt, $actor->getId()));
	$_SESSION['announcementMessage'] = 'Announcement saved.';
	redirect('/announcements/edit?announcementId=' . $saved->id);
}
$announcement = new announcementM($announcementId, $title, $body, $priority === false ? 2 : $priority, $expiresAt);
$expiryValue = $expiresInput;
$reads = $announcementId === null ? [] : $announcementDao->listReads($announcementId);
$readEvents = $announcementId === null ? [] : $announcementDao->listReadEvents($announcementId);
global_variables::$title_section = 'Announcements - ' . ($announcementId === null ? 'Create' : 'Edit');
