<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<?php includeHeadBody(); ?>
<h2><?= $announcement?->id !== null ? 'Edit announcement' : 'Create announcement' ?></h2>
<?php if ($message !== ''): ?><p role="alert"><?= encoding($message) ?></p><?php endif; ?>
<form method="post" action="/announcements/save">
	<?php if ($announcement?->id !== null): ?><input type="hidden" name="announcementId" value="<?= (int)$announcement->id ?>"><?php endif; ?>
	<table cellpadding="0" cellspacing="1" border="0" class="mainTable borderTable">
		<tr><td>Title</td><td><input type="text" name="title" maxlength="200" required value="<?= encoding($announcement->title ?? ($title ?? '')) ?>"></td></tr>
		<tr><td>Message</td><td><textarea name="body" rows="6" cols="70" required><?= encoding($announcement->body ?? ($body ?? '')) ?></textarea></td></tr>
		<tr><td>Priority</td><td><select name="priority"><option value="0" <?= (int)($announcement->priority ?? ($priority ?? 2)) === 0 ? 'selected' : '' ?>>Very important</option><option value="1" <?= (int)($announcement->priority ?? ($priority ?? 2)) === 1 ? 'selected' : '' ?>>Important</option><option value="2" <?= (int)($announcement->priority ?? ($priority ?? 2)) === 2 ? 'selected' : '' ?>>Notice</option></select></td></tr>
		<tr><td>Expires at (optional)</td><td><input type="datetime-local" name="expires_at" value="<?= encoding($expiryValue) ?>"></td></tr>
		<tr><td colspan="2"><button type="submit" name="saveAnnouncement" value="1">Save</button> <a href="/announcements/list">Cancel</a></td></tr>
	</table>
</form>

<?php if ($announcement?->id !== null): ?>
	<h3>Read receipts</h3>
	<table class="mainTable borderTable" cellpadding="0" cellspacing="1" border="0">
		<thead><tr><th>User</th><th>Status</th><th>Seen at</th><th>Action</th></tr></thead>
		<tbody>
		<?php foreach ($reads as $reader): ?>
			<tr><td><?= encoding($reader->username) ?></td><td><?= $reader->seenAt ? 'Seen' : 'Not seen' ?></td><td><?= encoding($reader->seenAt ?? '') ?></td><td>
			<?php if ($reader->seenAt): ?><form method="post" action="/announcements/reset-read"><input type="hidden" name="announcementId" value="<?= (int) $announcement->id ?>"><input type="hidden" name="userId" value="<?= (int) $reader->userId ?>"><button type="submit" name="resetRead" value="1">Reset for user</button></form><?php endif; ?>
			</td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<h3>Read history</h3>
	<?php if (!$readEvents): ?><p>No read or reset events recorded.</p><?php else: ?>
	<table class="mainTable borderTable" cellpadding="0" cellspacing="1" border="0"><thead><tr><th>Event</th><th>User</th><th>By</th><th>At</th></tr></thead><tbody>
	<?php foreach ($readEvents as $event): ?><tr><td><?= $event->type === 'seen' ? 'Seen' : 'Reset' ?></td><td><?= encoding($event->username) ?></td><td><?= encoding($event->actor) ?></td><td><?= encoding($event->occurredAt) ?></td></tr><?php endforeach; ?>
	</tbody></table>
	<?php endif; ?>
<?php endif; ?>
<?php includeBodyFooter(); ?>
<?php includeEndHtml(); ?>
