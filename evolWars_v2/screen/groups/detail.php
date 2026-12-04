<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<a href="<?= $url ?>/list" class="btn btn-outline-secondary btn-sm mb-3"><i class="bi bi-arrow-left"></i> <?= encoding($title) ?></a>
<?php if ($group !== null): ?><h1 class="h3"><?= encoding($group->getNombre()) ?></h1><?php endif; ?>
<?php if ($mode === 'create'): ?><h1 class="h3">Añadir <?= $isTeam ? 'equipo' : 'escuadra' ?></h1><?php endif; ?>
<?php if ($message !== ''): ?><div class="alert alert-info py-2" role="status"><?= encoding($message) ?></div><?php endif; ?>
<?php if ($mode !== 'create' && !$active): ?><p class="badge text-bg-secondary">Inactivo</p><?php endif; ?>
<?php
$csrf = encoding(csrfToken());
if ($mode === 'create' || ($mode === 'edit' && $active)):
	$formAction = $mode === 'create' ? $url.'/create' : $url.'/edit?id='.$id;
	$formFields = static function () use ($csrf, $mode, $isTeam, $managedTeams, $group): void { ?>
		<input type="hidden" name="csrf" value="<?= $csrf ?>">
		<input type="hidden" name="operation" value="edit">
		<label class="form-label">Nombre <input class="form-control" name="_nombre" maxlength="100" required value="<?= encoding($group?->getNombre() ?? '') ?>"></label>
		<?php if (!$isTeam && ($mode === 'create' || $managedTeams)): ?>
			<label class="form-label">Equipo <select class="form-select" name="_team" required>
				<?php if ($mode === 'edit' && $group->getTeam() !== null): ?>
					<option value="<?= $group->getTeam() ?>">Equipo actual</option>
				<?php else: ?><option value="">Seleccionar</option><?php endif; ?>
				<?php foreach ($managedTeams as $candidate):
					if ($candidate->getId() === $group?->getTeam()) continue; ?>
					<option value="<?= $candidate->getId() ?>"><?= encoding($candidate->getNombre()) ?></option>
				<?php endforeach; ?>
			</select></label>
		<?php endif; ?>
		<button class="btn btn-success">Guardar</button>
	<?php };
	require 'screen/shared/form.php';
endif;
if ($mode !== 'create'): ?>
	<?php if ($canManage && $mode === 'edit'): ?>
		<form method="post" class="my-3" data-confirm="<?= $group->getBaja() ? '' : '¿Desactivar este registro?' ?>">
			<input type="hidden" name="csrf" value="<?= $csrf ?>">
			<button class="btn btn-sm btn-outline-danger" name="operation" value="status" aria-label="<?= $group->getBaja() ? 'Reactivar' : 'Desactivar' ?>">
				<i class="bi bi-<?= $group->getBaja() ? 'arrow-counterclockwise' : 'trash' ?>"></i>
			</button>
		</form>
	<?php endif; ?>
	<?php if ($children): ?>
		<h2 class="h5 mt-4">Squads</h2>
		<div class="list-group mb-3">
			<?php foreach ($children as $child): ?><a class="list-group-item list-group-item-action" href="/squads/view?id=<?= $child->getId() ?>"><?= encoding($child->getNombre()) ?></a><?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php if ($rank >= 1) require 'screen/groups/members.php'; ?>
	<?php if (!$isTeam && $rank >= 1 && $active): ?>
		<h2 class="h5 mt-4">Eventos</h2>
		<?php if ($rank >= 2): ?>
			<form class="crud-form mb-3" method="post">
				<input type="hidden" name="csrf" value="<?= $csrf ?>">
				<label class="form-label">Título <input class="form-control" name="title" maxlength="160" required></label>
				<label class="form-label">Fecha <input class="form-control" type="datetime-local" name="starts" required></label>
				<button class="btn btn-success" name="operation" value="event">Crear evento</button>
			</form>
		<?php endif; ?>
		<?php foreach ($events as $event): ?>
			<article class="card card-body mb-2">
				<h3 class="h6"><?= encoding($event['title']) ?></h3>
				<p class="text-body-secondary mb-2"><?= encoding($event['starts_at']) ?> · <?= (int)$event['confirmations'] ?> confirmados</p>
				<?php if (strtotime($event['starts_at']) > time()): ?>
					<form method="post" class="d-flex gap-2">
						<input type="hidden" name="csrf" value="<?= $csrf ?>">
						<input type="hidden" name="operation" value="response">
						<input type="hidden" name="event" value="<?= (int)$event['id'] ?>">
						<button class="btn btn-sm <?= $event['confirmed'] === true ? 'btn-success' : 'btn-outline-success' ?>" name="confirmed" value="1">Confirmar asistencia</button>
						<button class="btn btn-sm <?= $event['confirmed'] === false ? 'btn-secondary' : 'btn-outline-secondary' ?>" name="confirmed" value="0">No asistiré</button>
					</form>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	<?php endif; ?>
<?php endif; ?>
<?php includeBodyFooter(); includeEndHtml(); ?>
