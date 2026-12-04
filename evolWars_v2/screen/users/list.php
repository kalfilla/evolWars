<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<header class="crud-toolbar">
	<h1 class="h3">Users</h1>
	<?php if ($canAdmin): ?><a class="btn btn-success" href="/users/create"><i class="bi bi-plus-lg"></i> Add user</a><?php endif; ?>
</header>
<form class="crud-filters" method="get" action="/users/list">
	<?php foreach (['username' => 'Username', 'nickname' => 'Nickname', 'email' => 'Email'] as $key => $label): if ($key === "email" && !$canAdmin) continue; ?>
		<label class="form-label mb-0"><?= $label ?><input class="form-control" type="search" name="<?= $key ?>" value="<?= encoding($filters[$key]) ?>"></label>
	<?php endforeach; ?>
	<button class="btn btn-success" type="submit">Filtrar</button>
	<a href="/users/list" class="btn btn-outline-secondary" aria-label="Limpiar filtros" title="Limpiar filtros"><i class="bi bi-x-circle" aria-hidden="true"></i></a>
</form>
<?php if ($message !== ''): ?><p role="status"><?= encoding($message) ?></p><?php endif; ?>
<?php
$columns = $canAdmin ? ['Username', 'Nickname', 'Name', 'Email', 'Level'] : ['Username', 'Nickname', 'Name'];
$rowCells = static fn(userM $user): array => [
	$user->getLogin(), $user->getNick(), trim($user->getNombre().' '.$user->getApellido1().' '.$user->getApellido2()),
	...($canAdmin ? [$user->getEmail(), $user->getLevel()] : []),
];
$rowUrl = static fn(userM $user): ?string => $user->isDeleted() ? null : '/users/'.
	($canAdmin && ($user->getLevel() !== 0 || $currentUser->getLevel() === 0) ? 'edit' : 'view').'?userId='.$user->getId();
$rowActions = static function (userM $user) use ($currentUser): void {
	if ($user->isDeleted() && $currentUser->getLevel() !== 0) return;
	if ($user->getLevel() === 0 && $currentUser->getLevel() !== 0) return;
	$id = $user->getId();
	if (!$user->isDeleted()): ?>
		<a class="btn btn-sm btn-outline-secondary" href="/users/edit?userId=<?= $id ?>" aria-label="Editar"><i class="bi bi-pencil"></i></a>
	<?php endif;
	if ($id === $currentUser->getId()) return; ?>
	<form method="post" data-confirm="<?= $user->isDeleted() ? '' : '¿Desactivar este usuario?' ?>" action="<?= $user->isDeleted() ? '/users/reactivate' : '/users/remove' ?>">
		<input type="hidden" name="userId" value="<?= $id ?>">
		<input type="hidden" name="csrf" value="<?= encoding(csrfToken()) ?>">
		<button class="btn btn-sm btn-outline-<?= $user->isDeleted() ? 'success' : 'danger' ?>" aria-label="<?= $user->isDeleted() ? 'Reactivate' : 'Deactivate' ?>">
			<i class="bi bi-<?= $user->isDeleted() ? 'arrow-counterclockwise' : 'trash' ?>"></i>
		</button>
	</form>
<?php };
if (!$canAdmin) unset($rowActions);
$listTitle = 'Active users';
$rows = $users;
require 'screen/shared/list.php';
if ($showDeactivated) {
	$listTitle = 'Deactivated users';
	$rows = $deactivated;
	if ($currentUser->getLevel() !== 0) unset($rowActions);
	require 'screen/shared/list.php';
}
includeBodyFooter();
includeEndHtml();
