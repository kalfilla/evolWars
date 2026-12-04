<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<h2>Announcements</h2>
<?php if (!$announcements): ?><p>There are no current announcements.</p><?php endif; ?>
<?php foreach ($announcements as $announcement): ?>
	<?php $priorityColors = [0 => '#990000', 1 => '#CC6600', 2 => '#003366']; $priorityLabels = [0 => 'Very important', 1 => 'Important', 2 => 'Notice']; $priority = (int)$announcement->priority; ?>
	<section class="announcement" style="border-left:6px solid <?= $priorityColors[$priority] ?? $priorityColors[2] ?>; margin:1em 0; padding:0.5em 1em;">
		<h3><?= encoding($announcement->title) ?> — <?= encoding($priorityLabels[$priority] ?? 'Notice') ?></h3>
		<p><?= nl2br(encoding($announcement->body)) ?></p>
		<p><small>Posted by <?= encoding($announcement->author) ?> on <?= encoding($announcement->createdAt) ?><?php if (!empty($announcement->expiresAt)): ?> · Expires <?= encoding($announcement->expiresAt) ?><?php endif; ?></small></p>
		<?php if (!empty($announcement->seenAt)): ?><p><strong>Seen on <?= encoding($announcement->seenAt) ?></strong></p><?php else: ?>
		<form method="post" action="/home/mark-seen"><input type="hidden" name="announcementId" value="<?= (int)$announcement->id ?>"><button type="submit" name="markAnnouncementSeen" value="1">Mark as read</button></form><?php endif; ?>
	</section>
<?php endforeach; ?>
