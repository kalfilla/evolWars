<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<header class="crud-toolbar"><h1 class="h3">Announcements</h1>
	<a class="btn btn-success" href="/announcements/create"><i class="bi bi-plus-lg"></i> Create announcement</a>
</header>
<?php if ($message !== ''): ?><div class="alert alert-info py-2" role="status"><?= encoding($message) ?></div><?php endif; ?>
<?php
$columns = ['Title', 'Author', 'Priority', 'Expires'];
$rows = $announcements;
$listTitle = 'All announcements';
$rowCells = static fn(announcementM $item): array => [$item->title, $item->author, $item->priority, $item->expiresAt ?? 'Never'];
$rowUrl = static fn(announcementM $item): string => '/announcements/edit?announcementId='.$item->id;
$rowActions = static function (announcementM $item) use ($rowUrl): void { ?>
	<a class="btn btn-sm btn-outline-secondary" aria-label="Edit and review receipts" href="<?= encoding($rowUrl($item)) ?>"><i class="bi bi-pencil"></i></a>
	<form class="d-inline" method="post" action="/announcements/delete" data-confirm="Delete this announcement?">
		<input type="hidden" name="announcementId" value="<?= $item->id ?>">
		<input type="hidden" name="csrf" value="<?= encoding(csrfToken()) ?>">
		<button class="btn btn-sm btn-outline-danger" aria-label="Delete" name="deleteAnnouncement" value="1"><i class="bi bi-trash"></i></button>
	</form>
<?php };
require 'screen/shared/list.php';
includeBodyFooter();
includeEndHtml();
