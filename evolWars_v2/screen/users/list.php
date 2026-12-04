<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<header class="crud-toolbar">
	<h1>Users</h1>
	<a class="action-link" href="/users/create">Add user</a>
</header>
<form class="crud-filters" method="get" action="/users/list">
	<?php foreach (['username' => 'Username', 'nickname' => 'Nickname', 'email' => 'Email'] as $key => $label): ?>
		<label><?= $label ?><input type="search" name="<?= $key ?>" value="<?= encoding($filters[$key]) ?>"></label>
	<?php endforeach; ?>
	<button type="submit">Filtrar</button>
	<a href="/users/list">Limpiar</a>
</form>
<?php if ($message !== ''): ?><p role="status"><?= encoding($message) ?></p><?php endif; ?>
<?php
$columns = ['Username', 'Nickname', 'Name', 'Email', 'Level'];
$rowCells = static fn(userM $user): array => [
	$user->getLogin(), $user->getNick(), trim($user->getNombre().' '.$user->getApellido1().' '.$user->getApellido2()),
	$user->getEmail(), $user->getLevel(),
];
$rowActions = static function (userM $user) use ($currentUser): void {
	if ($user->isDeleted() && $currentUser->getLevel() !== 0) return;
	if ($user->getLevel() === 0 && $currentUser->getLevel() !== 0) return;
	$id = $user->getId();
	if (!$user->isDeleted()): ?>
		<a href="/users/edit?userId=<?= $id ?>">Edit</a>
	<?php endif;
	if ($id === $currentUser->getId()) return; ?>
	<form method="post" action="<?= $user->isDeleted() ? '/users/reactivate' : '/users/remove' ?>">
		<input type="hidden" name="userId" value="<?= $id ?>">
		<input type="hidden" name="csrf" value="<?= encoding(csrfToken()) ?>">
		<button type="submit"><?= $user->isDeleted() ? 'Reactivate' : 'Deactivate' ?></button>
	</form>
<?php };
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
