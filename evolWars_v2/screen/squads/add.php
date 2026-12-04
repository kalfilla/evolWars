<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<form id="formCreateSquad" data-api="/api/squads" name="formCreateSquad" method="post" autocomplete="off" accept-charset="UTF-8">
	<table cellpadding="0" cellspacing="1" border="0" class="mainTable borderTable">
		<tr>
			<td style="width: 45%"></td>
			<td style="width: 1%"></td>
			<td style="width: 54%"></td>
		</tr>
		<tr>
			<td style="text-align: right">Nombre squad:</td>
			<td></td>
			<td><input id="_nombre" name="_nombre" required type="text" class="" maxlength="15" /></td>
		</tr>
		<tr>
			<td colspan="3"><div class="espacio"></div></td>
		</tr>
		<tr>
			<td colspan="3" style="text-align: center"><a class="link_verde" href="#_falta">Seleccionar fecha de alta</a>
				<div id="_teamsPanel">
					<table cellpadding="0" cellspacing="1" border="0" style="width: 100%">
						<tr>
							<td style="width: 45%"></td>
							<td style="width: 1%"></td>
							<td style="width: 54%"></td>
						</tr>
						<tr>
							<td style="text-align: right">Fecha de alta:</td>
							<td></td>
							<td>
								<table cellpadding="0" cellspacing="0" border="0">
									<tr>
										<td>
											<input id="_falta" name="_falta" type="date" class="" maxlength="15" />
										</td>
										<td>
										</td>
									</tr>
								</table>
							</td>
						</tr>
					</table>
				</div>
			</td>
		</tr>
		<tr>
			<td colspan="3"><div class="hDivisor"></div></td>
		</tr>
		<tr>
			<td style="text-align: right">Team:</td>
			<td></td>
			<td>
				<select id="_team" name="_team"><option value="-1">Seleccionar</option>
					<?php foreach ($activeTeams as $team): ?>
						<option value="<?= (int)$team->getId() ?>"><?= encoding($team->getNombre()) ?></option>
					<?php endforeach; ?>
				</select>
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
							<input id="_enviar" name="_enviar" type="submit" class="" value="Crear" />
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
</form>
<?php includeBodyFooter(); ?>
<?php includeEndHtml(); ?><?php
