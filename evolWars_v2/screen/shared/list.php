<?php if (!defined('IN_MY_SITE')) exit; ?>
<section class="crud-section">
	<h2><?= encoding($listTitle) ?></h2>
	<div class="table-scroll">
		<table class="crud-list">
			<thead><tr><?php foreach ($columns as $heading): ?><th scope="col"><?= encoding($heading) ?></th><?php endforeach; ?>
				<?php if (isset($rowActions)): ?><th scope="col">Acciones</th><?php endif; ?>
			</tr></thead>
			<tbody>
			<?php if (!$rows): ?>
				<tr><td colspan="<?= count($columns) + (int)isset($rowActions) ?>">Sin resultados.</td></tr>
			<?php endif; ?>
			<?php foreach ($rows as $item): ?>
				<tr><?php foreach ($rowCells($item) as $cell): ?><td><?= encoding((string)$cell) ?></td><?php endforeach; ?>
				<?php if (isset($rowActions)): ?><td class="crud-actions"><?php $rowActions($item); ?></td><?php endif; ?></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
