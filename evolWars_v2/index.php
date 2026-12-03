<?php include('includes/global_security.php'); ?>
<?php includeHead(); ?>
<script src="js/md5-min.js" type="text/javascript" language="javascript"></script>
<script src="js/ew.timing.js" type="text/javascript" language="javascript"></script>
<script type="text/javascript" language="javascript">
	$(document).ready(function(){
		$('#_user').focus();
		$('#Login').submit(function(){
			$('#_passwordMD5').val(hex_md5($('#_password').val()));
			$('#_password').val("contrasena_encriptada".substr(0,$('#_password').val().length));

			//Hacemos la peticion en AJAX y la hacemos syncrona, de manera que no se envie el submit
			$.ajax({type: "POST",
				url: "evolWars_WS.php",
				data: $('#Login').formSerialize()+"&reqCode=validateLogin&Login="+Math.floor(Math.random()*1000)+"<?php echo("&".session_name()."=".session_id())?>",
				beforeSend: function(){
					$.prompt('<div id="validation"><span id="validation_message">Validando</span><span id="validation_load"></span></div>',{ buttons: { },prefix:'loadInfo', focus: 1 });
					validation = true; //variable declarada en la libreria ew.timing.js
					validation_effect(); //función definida en el include ew.timing.js
				},
				success: function(request){
					if(request=="true"){
						//location.href="home.php";
						redirect("home.php");
					} else {
						$.prompt.close();
						validation = false;
						total_time = validation_count = 0;
						$.prompt('<div>No hemos podido validar su cuenta.<br />Vuelva a intentar la conexión y si el problema persiste pongase en contacto con el administrador del sitio<br /><a class=\"link_verde\" id=\"mailto\" href=\"mailto:kalfilla@gmail.com\" title=\"listado de cambios\">Administrador</a></div>',{prefix:'chlog'});
						//$('#validation_message').html("No hemos podido validar su cuenta.<br />Vuelva a intentar la conexión y si el problema persiste pongase en contacto con el administrador del sitio<br /><a class=\"link_verde\" id=\"mailto\" href=\"mailto:kalfilla@gmail.com\" title=\"listado de cambios\">administración</a><br />Esta ventana se cerraró sola.");
						$('#Login').clearForm();
					}
				}
			});
			//Paramos la ejecución normal del formulario para que no lance la petición
			//El workflow de la petición de login, se realizaró a traves de los eventos AJAX.
			return false;
		});
	});
</script>
<?php includeHeadBodyLogin(); ?>
		<div id="head_index">
			<div><img src="images/logo_portada.png" alt="natural-evolUTION Team" /></div>
		</div>
		<div id="formLogin">
			<div class="hDivisor"></div>
			<form id="Login" name="Login" method="post">
				<table cellpadding="0" cellspacing="1" border="0" class="mainTable">
					<tr>
						<td style="width: 45%"></td>
						<td style="width: 1%"></td>
						<td style="width: 54%"></td>
					</tr>
					<tr>
						<td style="text-align: right">Username:</td>
						<td></td>
						<td><input id="_user" name="_user" type="text" class="" maxlength="15" /></td>
					</tr>
					<tr>
						<td style="text-align: right">Password:</td>
						<td></td>
						<td><input id="_password" name="_password" type="password" class="" maxlength="15" /></td>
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
					<input id="_passwordMD5" name="_passwordMD5" type="hidden" class="" maxlength="50" />
				</div>
			</form>
		</div>
		<?php includeBodyFooter(); ?>
	<!-- Todo el contenido que pongamos aqui dentro estara oculto en la pagina pues se escondera dentro de un div oculto-->
	<?php includeEndHtml(); ?>