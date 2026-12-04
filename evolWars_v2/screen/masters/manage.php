<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<header class="crud-toolbar"><h1 class="h3">Maestros</h1><?php if ($type !== "scope-role"): ?><a class="btn btn-success" href="<?= encoding($url) ?>&amp;add=1">Añadir valor</a><?php endif; ?></header>
<?php foreach ($masterGroups as $group => $options): ?>
	<fieldset class="master-group">
		<legend><?= encoding($group === 'address' ? 'Dirección' : ucfirst($group)) ?></legend>
		<nav class="crud-filters" aria-label="<?= encoding($group === 'address' ? 'Maestros de dirección' : ucfirst($group)) ?>">
			<?php foreach ($options as $option): ?>
				<a class="btn btn-sm btn-outline-secondary" href="/masters?type=<?= encoding($option->code) ?>" <?= $option->code === $type ? 'aria-current="page"' : '' ?>><?= encoding($option->label) ?></a>
			<?php endforeach; ?>
		</nav>
	</fieldset>
<?php endforeach; ?>
<?php if ($message !== ''): ?><p role="status"><?= encoding($message) ?></p><?php endif; ?>
<?php if ($showForm): ?>
	<h2><?= $edit ? 'Editar valor' : 'Añadir valor' ?></h2>
	<?php
	$formAction = $url;
	$formFields = static function () use ($edit, $master, $parents, $url): void { ?>
		<input type="hidden" name="csrf" value="<?= encoding(csrfToken()) ?>">
		<?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit->id ?>"><?php endif; ?>
		<label class="form-label">Código <input class="form-control" name="code" maxlength="32" pattern="[a-zA-Z0-9_-]+" value="<?= encoding($edit->code ?? '') ?>" <?= $edit ? 'readonly' : 'required' ?>></label>
		<label class="form-label">Nombre <input class="form-control" name="label" maxlength="160" required value="<?= encoding($edit->label ?? '') ?>"></label>
		<?php if (!$edit && $master->parentCode !== null): ?>
			<label class="form-label">Valor padre <select class="form-select" name="parent" required>
				<option value="">Seleccionar</option>
				<?php foreach ($parents as $parent): ?><option value="<?= $parent->id ?>"><?= encoding($parent->label) ?></option><?php endforeach; ?>
			</select></label>
		<?php endif; ?>
		<button class="btn btn-success" type="submit">Guardar</button>
		<a href="<?= encoding($url) ?>">Cancelar</a>
	<?php };
	require 'screen/shared/form.php';
endif;
$listTitle = $master->label;
$columns = ['Código', 'Nombre', 'Padre'];
$rowCells = static fn(MasterValue $value): array => [$value->code, $value->label, $parents[$value->parentId]->label ?? '—'];
$rowActions = static function (MasterValue $value) use ($url): void { ?>
	<a href="<?= encoding($url) ?>&amp;edit=<?= $value->id ?>" class="btn btn-sm btn-outline-secondary" aria-label="Editar"><i class="bi bi-pencil"></i></a>
	<?php if ($value->type !== 'country' || $value->code !== 'ES'): ?>
		<form method="post" action="<?= encoding($url) ?>" data-confirm="¿Eliminar este valor?">
			<input type="hidden" name="csrf" value="<?= encoding(csrfToken()) ?>">
			<input type="hidden" name="id" value="<?= $value->id ?>">
			<button class="btn btn-sm btn-outline-danger" aria-label="Eliminar" name="delete" value="1"><i class="bi bi-trash"></i></button>
		</form>
	<?php endif;
};
if ($type === 'scope-role') unset($rowActions);
else $rowUrl = static fn(MasterValue $value): string => $url.'&edit='.$value->id;
require 'screen/shared/list.php';
includeBodyFooter();
includeEndHtml();
