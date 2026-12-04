<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBody(); ?>
<form id="formCreateTeam" data-api="/api/teams" name="formCreateTeam" method="post" accept-charset="UTF-8">
	<table cellpadding="0" cellspacing="1" border="0" class="mainTable borderTable">
		<tr>
			<td style="width: 45%"></td>
			<td style="width: 1%"></td>
			<td style="width: 54%"></td>
		</tr>
		<tr>
			<td style="text-align: right">Nombre equipo:</td>
			<td></td>
			<td><input id="_nombre" name="_nombre" required type="text" class="" maxlength="15"/></td>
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
