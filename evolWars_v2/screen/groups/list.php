<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<header class="d-flex justify-content-between align-items-center mb-3">
	<h1 class="h3"><?= encoding($title) ?></h1>
	<?php if ($mayCreate): ?><a href="<?= $url ?>/create" class="btn btn-success"><i class="bi bi-plus-lg"></i> Añadir</a><?php endif; ?>
</header>
<form class="crud-filters" method="get" action="<?= $url ?>/list">
	<label class="form-label mb-0">Buscar <input class="form-control" type="search" name="name" value="<?= encoding($search) ?>"></label>
	<button class="btn btn-success">Filtrar</button>
	<a href="<?= $url ?>/list" class="btn btn-outline-secondary">Limpiar</a>
</form>
<?php
$columns = $isTeam ? ['Nombre', 'Estado'] : ['Nombre', 'Equipo', 'Estado'];
$rowCells = static function (array $entry) use ($isTeam): array {
	$row = [$entry['model']->getNombre()];
	if (!$isTeam) $row[] = $entry['parent'];
	$row[] = $entry['model']->getBaja() ? 'Inactivo' : 'Activo';
	return $row;
};
$rowUrl = static fn(array $entry): string => $url.'/'.($entry['rank'] >= 3 ? 'edit' : 'view').'?id='.$entry['model']->getId();
$rowActions = static function (array $entry) use ($rowUrl): void { ?>
	<a class="btn btn-sm btn-outline-secondary" href="<?= encoding($rowUrl($entry)) ?>" aria-label="<?= $entry['rank'] >= 3 ? 'Editar' : 'Ver' ?>">
		<i class="bi bi-<?= $entry['rank'] >= 3 ? 'pencil' : 'eye' ?>"></i>
	</a>
<?php };
$listTitle = '';
foreach ([false => 'Activos', true => 'Inactivos'] as $inactive => $label) {
	$rows = array_values(array_filter($groups, static fn(array $entry): bool => (int)(bool)$entry['model']->getBaja() === $inactive));
	if ($inactive && !$rows) continue;
	$listTitle = $label;
	require 'screen/shared/list.php';
}
includeBodyFooter();
includeEndHtml();
