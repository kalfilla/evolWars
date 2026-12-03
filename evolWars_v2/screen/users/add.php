<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<!-- Estamos en medio del HEAD, esto a de servir para declarar classes y scripts que luego referenciara esta pagina-->
<link type="text/css" rel="stylesheet" href="css/jscal2.css" />
<link type="text/css" rel="stylesheet" href="css/border-radius.css" />
<script src="js/md5-min.js" type="text/javascript" language="javascript"></script>
<script src="js/ew.timing.js" type="text/javascript" language="javascript"></script>
<script src="js/jquery.validate.js" type="text/javascript"></script>

<script src="js/jscal2.js"></script>
<script src="js/lang/es.js"></script>
<script language="javascript" type="text/javascript">
	$(document).ready(function(){
		Calendar.setup({
			inputField : "_nacimiento",
			trigger    : "_calNacimiento",
			bottomBar: false,
			dateFormat : "%d/%m/%Y",
			onSelect   : function() { this.hide(); }
		});
		// validate signup form on keyup and submit
		$("#formCreateUser").validate({
			rules: {
				_login: "required",
				_pwd: {
					required: true,
					minlength: 5
				},
				_nombre: "required",
				_apellido1: "required",
				_email: {
					required: true,
					email: true
				}
			}
		});
		$('#formCreateUser').submit(function(){
			$('#_passwordMD5').val(hex_md5($('#_pwd').val()));
			$('#_pwd').val("contrasena_encriptada".substr(0,$('#_pwd').val().length));

			//Hacemos la peticion en AJAX y la hacemos syncrona, de manera que no se envie el submit
			$.ajax({type: "POST",
				url: "evolWars_WS.php",
				data: $('#formCreateUser').formSerialize()+"&reqCode=users&action=create&formCreateUser="+Math.floor(Math.random()*1000)+"<?php echo("&".session_name()."=".session_id())?>",
				beforeSend: function(){
					$.prompt('<div id="validation"><span id="validation_message">Creando usuario</span><span id="validation_load"></span></div>',{ buttons: { },prefix:'loadInfo', focus: 1 });
					validation = true; //variable declarada en la libreria ew.timing.js
					validation_effect(); //función definida en el include ew.timing.js
				},
				success: function(request){
					/* @Out: 1 -> El proceso de creación a funcionado correctamente
					*  @Out: 2 -> El usuario ya existe en la base de datos
					*  @Out: 3 -> Error */
					$.prompt.close();
					validation = false;
					total_time = validation_count = 0;
					switch (request) {
						case "1": //El proceso de creación a funcionado correctamente
							redirect("home.php");
							break;
						case "2": //El usuario ya existe en la base de datos
							$.prompt('<div>El usuario ya existe en la base de datos.<br />Por favor escoja otro nombre de usuario.</div>',{prefix:'chlog'});
							$('#_login').addClass('error').select();
							$('#_pwd').val('');
							break;
						case "3": //Error
							$.prompt('<div>No se a podido crear el usuario.<br />Vuelva a intentar la acción y si el problema persiste pongase en contacto con el administrador del sitio<br /><a class=\"link_verde\" id=\"mailto\" href=\"mailto:kalfilla@gmail.com\" title=\"listado de cambios\">Administrador</a></div>',{prefix:'chlog'});
							$('#Login').clearForm();
							break;
						default:
							break;
					}
				}
			});
			//Paramos la ejecución normal del formulario para que no lance la petición
			//El workflow de la petición de login, se realizaró a traves de los eventos AJAX.
			return false;
		});
	});
	function addSquad(){
		//hacemos esta validación porque sino no se muestran correctamente los desplegables "chulos"
		if($('#_squadsPanel').css('visibility')=="hidden"){
			$('#_squadsPanel').css('height','auto').css('display','none').css('visibility','visible');
		}
		//controlamos el espacio al mostrar las squads y el enlace para mostrarlos
		if($('#_squadsPanel').css('display')=="none"){ $('#_squadsPanel').css('padding-top','10px'); }
		$('#_squadsPanel').slideToggle('',function(){
			if($(this).css('display')=="none"){ $(this).css('padding-top','0'); }
		});
	}
</script>
<?php includeHeadBody(); ?>
<form id="formCreateUser" name="formCreateUser" method="post">
	<table cellpadding="0" cellspacing="1" border="0" class="mainTable borderTable">
		<tr>
			<td style="width: 45%"></td>
			<td style="width: 1%"></td>
			<td style="width: 54%"></td>
		</tr>
		<tr>
			<td style="text-align: right">Username:</td>
			<td></td>
			<td><input id="_login" name="_login" type="text" class="" maxlength="15" value="<?= $user->getLogin(); ?>"/></td>
		</tr>
		<tr>
			<td style="text-align: right">Password:</td>
			<td></td>
			<td><input id="_pwd" name="_pwd" type="password" class="" maxlength="15"/></td>
		</tr>
		<tr>
			<td style="text-align: right">Email:</td>
			<td></td>
			<td><input id="_email" name="_email" type="text" class="" maxlength="50" /></td>
		</tr>
		<tr>
			<td colspan="3"><div class="hDivisor"></div></td>
		</tr>
		<tr>
			<td style="text-align: right">Nick (apodo):</td>
			<td></td>
			<td><input id="_nick" name="_nick" type="text" class="" maxlength="15" /></td>
		</tr>
		<tr>
			<td colspan="3">Sóc Admin: <? echo($_SESSION["user"]->getEmail()) ?></td>
		</tr>
		<tr>
			<td style="text-align: right">Nivel (poderes en el eW):</td>
			<td></td>
			<td>
				<select id="_level" name="_level" >
					<option value="-1" selected="selected">Seleccionar</option>
					<option value="0">Adminitrador</option>
					<option value="1">Capitan</option>
					<option value="2">War Arranger</option>
					<option value="3">Member</option>
				</select>
			</td>
		</tr>
		<tr>
			<td colspan="3"><div class="hDivisor"></div></td>
		</tr>
		<tr>
			<td colspan="3" style="text-align: center"><a class="link_verde" onclick="addSquad()">Añadir el jugador a un equipo</a>
				<div id="_squadsPanel" style="visibility: hidden; height: 0px">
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
								<?php print(global_functions::pintarSelect("select `squads_id` as `id`, `squads_nombre` as `nombre` from `ew_squads` where `squads_baja` = 0","_squad","","","",true,"")); ?>
							</td>
						</tr>
						<tr>
							<td style="text-align: right">Rango (dentro del Squad):</td>
							<td></td>
							<td>
								<?php print(global_functions::pintarSelect("select `rango_id` as `id`, `rango_nombre` as `nombre` from `ew_rango`","_squad","","","",true,"")); ?>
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
			<td style="text-align: right">Nombre:</td>
			<td></td>
			<td><input id="_nombre" name="_nombre" type="text" class="" maxlength="15" /></td>
		</tr>
		<tr>
			<td style="text-align: right">Primer apellido:</td>
			<td></td>
			<td><input id="_apellido1" name="_apellido1" type="text" class="" maxlength="15" /></td>
		</tr>
		<tr>
			<td style="text-align: right">Segundo apellido:</td>
			<td></td>
			<td><input id="_apellido2" name="_apellido2" type="text" class="" maxlength="15" /></td>
		</tr>
		<tr>
			<td colspan="3"><div class="espacio"></div></td>
		</tr>
		<tr>
			<td style="text-align: right">Comunidad:</td>
			<td></td>
			<td><input id="_comunidad" name="_comunidad" type="text" class="" maxlength="15" /></td>
		</tr>
		<tr>
			<td style="text-align: right">Provincia:</td>
			<td></td>
			<td><input id="_provincia" name="_provincia" type="text" class="" maxlength="15" /></td>
		</tr>
		<tr>
			<td style="text-align: right">Población:</td>
			<td></td>
			<td><input id="_poblacion" name="_poblacion" type="text" class="" maxlength="15" /></td>
		</tr>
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
							<input id="_nacimiento" name="_nacimiento" type="text" class="" maxlength="15" />
						</td>
						<td>
							<img src="images/calendar.png" alt="calendario" class="calendario" id="_calNacimiento"/>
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
	<input id="_passwordMD5" name="_passwordMD5" type="hidden" class="" maxlength="255" />
	<input id="_userId" name="_userId" type="hidden" class="" maxlength="255" value="<?= $user->getId(); ?>" />
</form>
<?php includeBodyFooter(); ?>
<?php includeEndHtml(); ?>