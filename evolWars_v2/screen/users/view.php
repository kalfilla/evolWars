<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<a href="/users/list" class="btn btn-outline-secondary btn-sm mb-3"><i class="bi bi-arrow-left"></i> Users</a>
<article class="card card-body">
	<h1 class="h4"><?= encoding($user->getNick() ?: $user->getLogin()) ?></h1>
	<p class="mb-1"><?= encoding($user->getLogin()) ?></p>
	<p class="text-body-secondary mb-0"><?= encoding(trim($user->getNombre().' '.$user->getApellido1().' '.$user->getApellido2())) ?></p>
</article>
<?php includeBodyFooter(); includeEndHtml(); ?>
