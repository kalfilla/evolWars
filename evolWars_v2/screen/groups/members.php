<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php
$assignableRoles = $roles;
if ($rank < 4) unset($assignableRoles['owner']);
$canChangeMember = static fn(array $member): bool => $mayEditMemberships
	&& (int)$member['users_id'] !== $actor->getId()
	&& ($rank >= 4 || $member['role'] !== 'owner');
?>
<?php if ($availableUsers): ?>
	<h2 class="h5 mt-4">Añadir miembro</h2>
	<form class="crud-form mb-3" method="post">
		<input type="hidden" name="csrf" value="<?= $csrf ?>">
		<label class="form-label">Usuario <select class="form-select" name="user" required>
			<option value="">Seleccionar</option>
			<?php foreach ($availableUsers as $candidate): ?>
				<option value="<?= $candidate->getId() ?>"><?= encoding($candidate->getLogin()) ?></option>
			<?php endforeach; ?>
		</select></label>
		<label class="form-label">Permiso <select class="form-select" name="role">
			<?php foreach ($assignableRoles as $code => $label): ?>
				<option value="<?= encoding($code) ?>" <?= $code === 'member' ? 'selected' : '' ?>><?= encoding($label) ?></option>
			<?php endforeach; ?>
		</select></label>
		<button class="btn btn-success" name="operation" value="assign">Aplicar</button>
	</form>
<?php endif; ?>
<?php
$listTitle = 'Miembros';
$columns = ['Usuario', 'Permiso'];
$rows = $assigned;
$rowCells = static fn(array $member): array => [$member['users_login'], $roles[$member['role']] ?? $member['role']];
if ($mayEditMemberships) {
	$cellRenderers[1] = static function (array $member, string $label) use ($canChangeMember, $assignableRoles): void {
		if (!$canChangeMember($member)) {
			echo encoding($label);
			return;
		} ?>
		<select class="form-select form-select-sm member-role-select" name="role" form="member-role-<?= (int)$member['users_id'] ?>"
			aria-label="Permiso de <?= encoding($member['users_login']) ?>">
			<?php foreach ($assignableRoles as $code => $option): ?>
				<option value="<?= encoding($code) ?>" <?= $code === $member['role'] ? 'selected' : '' ?>><?= encoding($option) ?></option>
			<?php endforeach; ?>
		</select>
	<?php };
	$rowActions = static function (array $member) use ($csrf, $canChangeMember): void {
		if (!$canChangeMember($member)) return;
		$userId = (int)$member['users_id']; ?>
		<form id="member-role-<?= $userId ?>" method="post">
			<input type="hidden" name="csrf" value="<?= $csrf ?>">
			<input type="hidden" name="user" value="<?= $userId ?>">
			<button class="btn btn-sm btn-outline-secondary" name="operation" value="assign" aria-label="Guardar permiso" title="Guardar permiso">
				<i class="bi bi-check-lg" aria-hidden="true"></i>
			</button>
		</form>
		<form method="post" data-confirm="¿Quitar este miembro?">
			<input type="hidden" name="csrf" value="<?= $csrf ?>">
			<input type="hidden" name="user" value="<?= $userId ?>">
			<input type="hidden" name="role" value="">
			<button class="btn btn-sm btn-outline-danger" name="operation" value="assign" aria-label="Quitar miembro" title="Quitar miembro">
				<i class="bi bi-trash" aria-hidden="true"></i>
			</button>
		</form>
	<?php };
}
require 'screen/shared/list.php';
unset($cellRenderers, $rowActions);
