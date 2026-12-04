<?php
if (!defined('IN_MY_SITE')) exit;
require_once 'bd/masters/dao.master.php';
$type = $_GET['type'] ?? null;
$parent = isset($_GET['parent']) ? filter_var($_GET['parent'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;
if (!is_string($type) || $parent === false || $type === '') {
	apiJson(['error' => 'Invalid master selection.'], 400);
	return;
}
$values = (new MasterDAO(databaseConnection()))->children($type, $parent);
apiJson(array_map(fn(MasterValue $value): array => ['id' => $value->id, 'label' => $value->label, 'code' => $value->code], $values));
