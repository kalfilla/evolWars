<?php if (!defined('IN_MY_SITE')) exit; ?>
<section class="crud-section">
	<h2 class="h5"><?= encoding($listTitle) ?></h2>
	<div class="table-responsive border rounded">
		<table class="table table-hover table-striped table-sm align-middle crud-list mb-0">
			<thead><tr><?php foreach ($columns as $heading): ?><th scope="col"><?= encoding($heading) ?></th><?php endforeach; ?>
				<?php if (isset($rowActions)): ?><th scope="col">Acciones</th><?php endif; ?>
			</tr></thead>
			<tbody>
			<?php if (!$rows): ?>
				<tr><td colspan="<?= count($columns) + (int)isset($rowActions) ?>">Sin resultados.</td></tr>
			<?php endif; ?>
			<?php foreach ($rows as $item): $target = isset($rowUrl) ? $rowUrl($item) : null; ?>
				<tr<?= $target ? ' data-row-url="'.encoding($target).'"' : '' ?>>
					<?php foreach ($rowCells($item) as $index => $cell): ?><td>
						<?php if (isset($cellRenderers[$index])): $cellRenderers[$index]($item, $cell); ?>
						<?php elseif ($target && $index === 0): ?><a href="<?= encoding($target) ?>"><?= encoding((string)$cell) ?></a>
						<?php else: ?><?= encoding((string)$cell) ?><?php endif; ?>
					</td><?php endforeach; ?>
					<?php if (isset($rowActions)): ?><td class="crud-actions"><?php $rowActions($item); ?></td><?php endif; ?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
