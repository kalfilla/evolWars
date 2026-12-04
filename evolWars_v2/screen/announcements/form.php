<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<h1 class="h3"><?= $announcement?->id !== null ? 'Edit announcement' : 'Create announcement' ?></h1>
<?php if ($message !== ''): ?><div class="alert alert-info py-2" role="status"><?= encoding($message) ?></div><?php endif; ?>
<?php
$formAction = '/announcements/save';
$formFields = static function () use ($announcement, $expiryValue): void { ?>
	<input type="hidden" name="csrf" value="<?= encoding(csrfToken()) ?>">
	<?php if ($announcement?->id !== null): ?><input type="hidden" name="announcementId" value="<?= $announcement->id ?>"><?php endif; ?>
	<label class="form-label w-100">Title <input class="form-control" name="title" maxlength="200" required value="<?= encoding($announcement->title ?? '') ?>"></label>
	<label class="form-label w-100">Message <textarea class="form-control" name="body" rows="3" required><?= encoding($announcement->body ?? '') ?></textarea></label>
	<label class="form-label">Priority <select class="form-select" name="priority">
		<?php foreach (['Very important', 'Important', 'Notice'] as $priority => $label): ?>
			<option value="<?= $priority ?>" <?= ($announcement->priority ?? 2) === $priority ? 'selected' : '' ?>><?= $label ?></option>
		<?php endforeach; ?>
	</select></label>
	<label class="form-label">Expires at <input class="form-control" type="datetime-local" name="expires_at" value="<?= encoding($expiryValue) ?>"></label>
	<button class="btn btn-success" name="saveAnnouncement" value="1">Save</button>
	<a href="/announcements/list" class="btn btn-outline-secondary">Cancel</a>
<?php };
require 'screen/shared/form.php';
if ($announcement?->id !== null) {
	$listTitle = 'Read receipts';
	$columns = ['User', 'Status', 'Seen at'];
	$rows = $reads;
	$rowCells = static fn(ReadReceipt $receipt): array => [$receipt->username, $receipt->hiddenAt ? 'Hidden' : ($receipt->seenAt ? 'Seen' : 'Not seen'), $receipt->seenAt ?? ''];
	$rowActions = static function (ReadReceipt $receipt) use ($announcement): void {
		if ($receipt->seenAt === null) return; ?>
		<form method="post" action="/announcements/reset-read">
			<input type="hidden" name="csrf" value="<?= encoding(csrfToken()) ?>">
			<input type="hidden" name="announcementId" value="<?= $announcement->id ?>">
			<input type="hidden" name="userId" value="<?= $receipt->userId ?>">
			<button class="btn btn-sm btn-outline-secondary" name="resetRead" value="1"><i class="bi bi-arrow-counterclockwise"></i> Mostrar de nuevo</button>
		</form>
	<?php };
	require 'screen/shared/list.php';
	unset($rowActions);
	$listTitle = 'Read history';
	$columns = ['Event', 'User', 'By', 'At'];
	$rows = $readEvents;
	$rowCells = static fn(ReadEvent $event): array => [$event->type, $event->username, $event->actor, $event->occurredAt];
	require 'screen/shared/list.php';
}
includeBodyFooter();
includeEndHtml();
