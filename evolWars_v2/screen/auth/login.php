<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBodyLogin(); ?>
		<div id="head_index">
			<div><img src="images/logo_portada.png" alt="natural-evolUTION Team" /></div>
		</div>
		<div id="formLogin">
			<div class="hDivisor"></div>
			<form id="Login" data-api="/api/auth/login" name="Login" method="post" accept-charset="UTF-8">
				<table cellpadding="0" cellspacing="1" border="0" class="mainTable">
					<tr>
						<td style="width: 45%"></td>
						<td style="width: 1%"></td>
						<td style="width: 54%"></td>
					</tr>
					<tr>
						<td style="text-align: right">Username:</td>
						<td></td>
						<td><input id="_user" name="_user" required autocomplete="username" type="text" class="" maxlength="15" /></td>
					</tr>
					<tr>
						<td style="text-align: right">Password:</td>
						<td></td>
						<td><input id="_password" name="_password" required autocomplete="current-password" type="password" class="" maxlength="15" /></td>
					</tr>
					<tr>
						<td style="text-align: right">Recordarme en este equipo:</td>
						<td></td>
						<td class="checkbox"><input id="_persistance" name="_persistance" type="checkbox" class=""/></td>
					</tr>
					<tr>
						<td colspan="3"><div class="hDivisor"></div></td>
					</tr>
					<tr>
						<td colspan="3">
							<table cellpadding="0" cellspacing="0" border="0" class="centrar">
								<tr>
									<td style="text-align: right"><input id="_enviar" name="_enviar" type="submit" class="" value="Enviar" /></td>
									<td>&nbsp;</td>
									<td><input id="_restablecer" name="_restablecer" type="reset" class="" value="Limpiar" /></td>
								</tr>
							</table>
						</td>
					</tr>
				</table>
				<div>
				</div>
			</form>
		</div>
		<?php includeBodyFooter(); ?>
	<!-- Todo el contenido que pongamos aqui dentro estara oculto en la pagina pues se escondera dentro de un div oculto-->
	<?php includeEndHtml(); ?>