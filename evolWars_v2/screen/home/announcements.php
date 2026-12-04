<?php if (!defined('IN_MY_SITE')) exit; ?>
<h2 class="h5">Announcements</h2>
<?php if (!$announcements): ?><p class="text-body-secondary">No hay avisos pendientes.</p><?php endif; ?>
<?php foreach ($announcements as $announcement): ?>
	<div class="alert alert-<?= [0 => 'danger', 1 => 'warning', 2 => 'info'][$announcement->priority] ?? 'info' ?> py-2 mb-2">
		<div class="d-flex flex-wrap gap-2 justify-content-between align-items-start">
			<div>
				<h3 class="h6 mb-1"><?= encoding($announcement->title) ?></h3>
				<p class="mb-1"><?= nl2br(encoding($announcement->body)) ?></p>
				<small><?= encoding($announcement->author) ?> · <?= encoding($announcement->createdAt) ?></small>
			</div>
			<form method="post" action="<?= $announcement->seenAt ? '/home/hide-announcement' : '/home/mark-seen' ?>">
				<input type="hidden" name="csrf" value="<?= encoding(csrfToken()) ?>">
				<input type="hidden" name="announcementId" value="<?= $announcement->id ?>">
				<?php $label = $announcement->seenAt ? 'No volver a mostrar' : 'Marcar como leído'; ?>
				<button class="btn btn-outline-secondary btn-sm" name="markAnnouncementSeen" value="1"
					aria-label="<?= $label ?>" title="<?= $label ?>">
					<i class="bi bi-<?= $announcement->seenAt ? 'eye-slash' : 'check-lg' ?>" aria-hidden="true"></i>
				</button>
			</form>
		</div>
	</div>
<?php endforeach; ?>
