<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<h1 class="h3 mb-3"><?= $isEditForm ? 'Editar usuario' : 'Añadir usuario' ?></h1>
<?php
$formAction = $isEditForm ? '/api/users/update' : '/api/users';
$formNext = $isEditForm ? '/users/edit?userId='.$user->getId() : '/users/list';
$formFields = static function () use ($isEditForm, $user, $isUserAdmin, $canManageSuperadmin,
	$birthInputType, $birthDate, $locationPath, $legacyLocation): void { ?>
	<?php if ($isEditForm): ?><input type="hidden" name="userId" value="<?= $user->getId() ?>"><?php endif; ?>
	<div class="row g-3 w-100">
		<?php foreach ([
			'login' => ['Usuario', $user->getLogin()], 'nick' => ['Nickname', $user->getNick()],
			'email' => ['Email', $user->getEmail()], 'nombre' => ['Nombre', $user->getNombre()],
			'apellido1' => ['Primer apellido', $user->getApellido1()], 'apellido2' => ['Segundo apellido', $user->getApellido2()],
		] as $key => [$label, $value]): ?>
			<div class="col-md-4"><label class="form-label d-block"><?= $label ?>
				<input class="form-control" name="_<?= $key ?>" type="<?= $key === 'email' ? 'email' : 'text' ?>" value="<?= encoding($value) ?>" <?= $key === 'login' ? 'required autocomplete="username"' : '' ?>>
			</label></div>
		<?php endforeach; ?>
		<div class="col-md-4"><label class="form-label d-block">Contraseña
			<input class="form-control" name="_pwd" type="password" autocomplete="new-password" minlength="5" <?= $isEditForm ? 'placeholder="Dejar vacía para conservarla"' : 'required' ?>>
		</label></div>
		<div class="col-md-4"><label class="form-label d-block">Nacimiento
			<input class="form-control" name="_nacimiento" type="<?= $birthInputType ?>" value="<?= encoding($birthDate) ?>">
		</label></div>
		<?php if ($isUserAdmin): ?>
			<div class="col-md-4"><label class="form-label d-block">Nivel global
				<select class="form-select" name="_level">
					<?php foreach ([0 => 'Superadmin', 3 => 'Administrator', max(5, $user->getLevel()) => 'Member'] as $level => $label):
						if ($level === 0 && !$canManageSuperadmin) continue; ?>
						<option value="<?= $level ?>" <?= $level === $user->getLevel() ? 'selected' : '' ?>><?= $label ?></option>
					<?php endforeach; ?>
					<?php if (in_array($user->getLevel(), [1, 2, 4], true)): ?>
						<option value="<?= $user->getLevel() ?>" selected>Level <?= $user->getLevel() ?></option>
					<?php endif; ?>
				</select>
			</label></div>
		<?php endif; ?>
	</div>
	<fieldset class="location-picker w-100" data-location-picker data-existing="<?= $user->getLocationId() ?>">
		<legend class="h6 mb-1">Ubicación</legend>
		<?php if ($legacyLocation !== ''): ?><p>Ubicación anterior: <?= encoding($legacyLocation) ?></p><?php endif; ?>
		<input type="hidden" name="_location_id" data-location-value>
		<?php foreach (['country' => 'País', 'region' => 'Comunidad', 'province' => 'Provincia', 'town' => 'Población'] as $type => $label): ?>
			<label class="form-label mb-0"><?= $label ?>
				<select class="form-select" data-master="<?= $type ?>" data-selected="<?= $locationPath[$type]->id ?? '' ?>" disabled>
					<option value="">Seleccionar</option>
				</select>
			</label>
		<?php endforeach; ?>
		<p data-location-status role="status"></p>
	</fieldset>
	<button class="btn btn-success">Guardar</button>
<?php };
require 'screen/shared/form.php';
includeBodyFooter();
includeEndHtml();
