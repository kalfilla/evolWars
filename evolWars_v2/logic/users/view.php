<?php
if (!defined('IN_MY_SITE')) exit;
$id = filter_var($_GET['userId'] ?? null, FILTER_VALIDATE_INT);
$user = $id > 0 ? (new userDAO(databaseConnection()))->find($id) : null;
if ($user === null || $user->isDeleted()) { http_response_code(404); exit('Usuario no encontrado.'); }
global_variables::$title_section = 'Users';
