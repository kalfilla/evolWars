<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<?php
$formAction = $isEditForm ? '/api/users/update' : '/api/users';
$formNext = $isEditForm ? '/users/edit?userId='.$user->getId() : '/users/list';
$formFields = static function () use ($isEditForm, $user, $isUserAdmin, $canManageSuperadmin, $activeSquads,
	$selectedSquadId, $birthInputType, $birthDate, $locationPath, $legacyLocation): void { ?>

	<?php if ($isEditForm): ?><input type="hidden" name="userId" value="<?= (int)$user->getId() ?>"><?php endif; ?>
	<table cellpadding="0" cellspacing="1" border="0" class="mainTable borderTable">
		<tr>
			<td style="width: 45%"></td>
			<td style="width: 1%"></td>
			<td style="width: 54%"></td>
		</tr>
		<tr>
			<td style="text-align: right">Username:</td>
			<td></td>
			<td><input id="_login" name="_login" required type="text" class="" maxlength="15" value="<?= encoding($user->getLogin() ?? '') ?>"/></td>
		</tr>
		<tr>
			<td style="text-align: right">Password:</td>
			<td></td>
			<td><input id="_pwd" name="_pwd" minlength="5" <?= $isEditForm ? "" : "required" ?> type="password" class="" maxlength="15" <?php if ($isEditForm): ?>placeholder="Leave blank to keep current password"<?php endif; ?>/></td>
		</tr>
		<tr>
			<td style="text-align: right">Email:</td>
			<td></td>
			<td><input id="_email" name="_email" type="email" class="" maxlength="50" value="<?= encoding($user->getEmail() ?? '') ?>" /></td>
		</tr>
		<tr>
			<td colspan="3"><div class="hDivisor"></div></td>
		</tr>
		<tr>
			<td style="text-align: right">Nick (apodo):</td>
			<td></td>
			<td><input id="_nick" name="_nick" type="text" class="" maxlength="15" value="<?= encoding($user->getNick() ?? '') ?>" /></td>
		</tr>
		<tr>
		<td colspan="3"></td>
		</tr>
		<tr>
			<td style="text-align: right">Nivel (poderes en el eW):</td>
			<td></td>
			<td>
				<?php if ($isUserAdmin): ?>
				<select id="_level" name="_level" >
					<option value="-1" <?= $user->getLevel() === null ? 'selected="selected"' : '' ?>>Select level</option>
					<?php if ($canManageSuperadmin): ?><option value="0" <?= (int)$user->getLevel() === 0 ? 'selected="selected"' : '' ?>>Superadmin</option><?php endif; ?>
					<option value="3" <?= (int)$user->getLevel() === 3 ? 'selected="selected"' : '' ?>>Administrator</option>
					<option value="<?= max(5, $user->getLevel()) ?>" <?= $user->getLevel() >= 5 ? 'selected="selected"' : '' ?>>Member</option>
					<?php if (in_array($user->getLevel(), [1, 2, 4], true)): ?>
						<option value="<?= $user->getLevel() ?>" selected>Level <?= $user->getLevel() ?></option>
					<?php endif; ?>
				</select>
				<?php else: ?>
				<input type="hidden" name="_level" value="<?= (int)$user->getLevel() ?>"><span><?= (int)$user->getLevel() ?></span>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td colspan="3"><div class="hDivisor"></div></td>
		</tr>
		<?php if ($isUserAdmin): ?>
		<tr>
			<td colspan="3" style="text-align: center"><label for="_squad">Equipo del jugador</label>
				<div id="_squadsPanel">
					<table cellpadding="0" cellspacing="1" border="0" style="width: 100%">
						<tr>
							<td style="width: 45%"></td>
							<td style="width: 1%"></td>
							<td style="width: 54%"></td>
						</tr>
						<tr>
							<td style="text-align: right">Squad:</td>
							<td></td>
							<td>
								<select id="_squad" name="_squad"><option value="-1">Seleccionar</option>
									<?php foreach ($activeSquads as $squad): ?>
										<option value="<?= $squad->getId() ?>" <?= $squad->getId() === $selectedSquadId ? 'selected' : '' ?>><?= encoding($squad->getNombre()) ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<td style="text-align: right">Rango (dentro del Squad):</td>
							<td></td>
							<td>
								<select id="_rango" name="_rango" disabled="disabled"><option value="">No disponible</option></select>
							</td>
						</tr>
					</table>
				</div>
			</td>
		</tr>
		<tr>
			<td colspan="3"><div class="hDivisor"></div></td>
		</tr>
		<?php endif; ?>
		<tr>
			<td style="text-align: right">Nombre:</td>
			<td></td>
			<td><input id="_nombre" name="_nombre" required type="text" class="" maxlength="15" value="<?= encoding($user->getNombre() ?? '') ?>" /></td>
		</tr>
		<tr>
			<td style="text-align: right">Primer apellido:</td>
			<td></td>
			<td><input id="_apellido1" name="_apellido1" type="text" class="" maxlength="15" value="<?= encoding($user->getApellido1() ?? '') ?>" /></td>
		</tr>
		<tr>
			<td style="text-align: right">Segundo apellido:</td>
			<td></td>
			<td><input id="_apellido2" name="_apellido2" type="text" class="" maxlength="15" value="<?= encoding($user->getApellido2() ?? '') ?>" /></td>
		</tr>
		<tr>
			<td colspan="3"><div class="espacio"></div></td>
		</tr>
		<tr><td colspan="3">
			<fieldset class="location-picker" data-location-picker data-existing="<?= $user->getLocationId() ?>">
				<legend>Ubicación</legend>
				<?php if ($legacyLocation !== ''): ?><p>Ubicación anterior: <?= encoding($legacyLocation) ?></p><?php endif; ?>
				<input type="hidden" name="_location_id" data-location-value>
				<?php foreach (['country' => 'País', 'region' => 'Comunidad', 'province' => 'Provincia', 'town' => 'Población'] as $type => $label): ?>
					<label><?= $label ?>
						<select data-master="<?= $type ?>" data-selected="<?= $locationPath[$type]->id ?? '' ?>" disabled>
							<option value="">Seleccionar</option>
						</select>
					</label>
				<?php endforeach; ?>
				<p data-location-status role="status"></p>
			</fieldset>
		</td></tr>
		<tr>
			<td colspan="3"><div class="espacio"></div></td>
		</tr>
		<tr>
			<td style="text-align: right">Fecha de nacimiento:</td>
			<td></td>
			<td>
				<table cellpadding="0" cellspacing="0" border="0">
					<tr>
						<td>
							<input id="_nacimiento" name="_nacimiento" type="<?= $birthInputType ?>" value="<?= encoding($birthDate) ?>" />
						</td>
						<td>
						</td>
					</tr>
				</table>
			</td>
		</tr>
		<tr>
			<td colspan="3"><div class="hDivisor"></div></td>
		</tr>
		<tr>
			<td colspan="3">
				<table cellpadding="0" cellspacing="0" border="0" class="centrar">
					<tr>
						<td style="text-align: right">
							<?php if($user->getId() == null) {?>
							<input id="_enviar" name="_enviar" type="submit" class="" value="Crear" />
							<?php } else { ?>
							<input id="_enviar" name="_enviar" type="submit" class="" value="Actualizar" />
							<?php } ?>
						</td>
						<td>&nbsp;</td>
						<td>
							<input id="_restablecer" name="_restablecer" type="reset" class="" value="Limpiar" />
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
<?php }; require 'screen/shared/form.php'; ?>
<?php includeBodyFooter(); ?>
<?php includeEndHtml(); ?>
