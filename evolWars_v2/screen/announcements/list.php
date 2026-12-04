<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<?php includeHeadBody(); ?>
<h2>Announcements</h2>
<?php if ($message !== ''): ?><p role="status"><?= encoding($message) ?></p><?php endif; ?>
<p><a class="link_verde" href="/announcements/create">Create announcement</a></p>
<?php if (!$announcements): ?><p>No announcements have been created.</p><?php endif; ?>
<?php foreach ($announcements as $announcement): ?>
	<section style="border:1px solid #999; margin:1em 0; padding:0.75em;">
		<h3><?= encoding($announcement->title) ?></h3>
		<p><?= nl2br(encoding($announcement->body)) ?></p>
		<p><small>By <?= encoding($announcement->author) ?> · Priority <?= (int) $announcement->priority ?> · Created <?= encoding($announcement->createdAt) ?> · Expires <?= encoding($announcement->expiresAt ?? 'Never') ?></small></p>
		<p><a href="/announcements/edit?announcementId=<?= (int) $announcement->id ?>">Edit / read receipts</a></p>
		<form method="post" action="/announcements/delete" style="display:inline" onsubmit="return confirm('Delete this announcement?');"><input type="hidden" name="announcementId" value="<?= (int) $announcement->id ?>"><button type="submit" name="deleteAnnouncement" value="1">Delete</button></form>
		<details><summary>Read status by user (<?= count($readersByAnnouncement[(int)$announcement->id]) ?>)</summary>
			<ul><?php foreach ($readersByAnnouncement[(int)$announcement->id] as $reader): ?><li><?= encoding($reader->username) ?> — <?= $reader->seenAt ? 'Seen ' . encoding($reader->seenAt) : 'Not seen' ?></li><?php endforeach; ?></ul>
		</details>
	</section>
<?php endforeach; ?>
<?php includeBodyFooter(); ?>
<?php includeEndHtml(); ?>
