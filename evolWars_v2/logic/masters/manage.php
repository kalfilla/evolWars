<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'includes/auth/authorization.php';
require_once 'includes/auth/session.php';
require_once 'bd/masters/dao.master.php';
requireSuperAdmin($_SESSION['user'] ?? null);

$dao = new MasterDAO(databaseConnection());
$types = array_column($dao->types(), null, 'code');
$masterGroups = [];
foreach ($types as $option) $masterGroups[$option->type][] = $option;
$type = $_GET['type'] ?? 'country';
if (!is_string($type) || !isset($types[$type])) {
	http_response_code(404);
	exit('Maestro desconocido.');
}
$master = $types[$type];
$url = '/masters?type='.rawurlencode($type);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if ($type === "scope-role") { http_response_code(403); exit("Los roles de sistema son fijos."); }
	requireCsrfToken();
	$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
	$parent = filter_var($_POST['parent'] ?? null, FILTER_VALIDATE_INT);
	$label = is_string($_POST['label'] ?? null) ? trim($_POST['label']) : '';
	$code = is_string($_POST['code'] ?? null) ? trim($_POST['code']) : '';
	$value = new MasterValue($id > 0 ? $id : null, $type, $parent > 0 ? $parent : null, $code, $label);
	try {
		if (isset($_POST['delete']) && $value->id !== null) {
			$dao->delete($value);
		} elseif ($label !== '' && strlen($label) <= 160 && ($value->id !== null || preg_match('/^[a-z0-9_-]{1,32}$/iD', $code))) {
			$dao->save($value);
		} else {
			throw new InvalidArgumentException('Datos del maestro no válidos.');
		}
		$_SESSION['masterMessage'] = 'Cambios guardados.';
	} catch (InvalidArgumentException $error) {
		$_SESSION['masterMessage'] = $error->getMessage();
	} catch (PDOException $error) {
		$_SESSION['masterMessage'] = match ($error->getCode()) {
			'23503' => 'El valor está en uso y no se puede eliminar.',
			'23505' => 'Ya existe ese código para el mismo padre.',
			default => 'No se pudieron guardar los cambios.',
		};
	}
	redirect($url);
}
$rows = $dao->values($type);
$parents = $master->parentCode === null ? [] : array_column($dao->values($master->parentCode), null, 'id');
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
$edit = $editId > 0 ? (array_column($rows, null, 'id')[$editId] ?? null) : null;
$showForm = $type !== "scope-role" && (isset($_GET['add']) || $edit !== null);
$message = $_SESSION['masterMessage'] ?? '';
unset($_SESSION['masterMessage']);
global_variables::$title_section = 'Maestros';
