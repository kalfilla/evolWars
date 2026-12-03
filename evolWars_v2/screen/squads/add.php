<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<?php includeHead(); ?>
<!-- Estamos en medio del HEAD, esto a de servir para declarar classes y scripts que luego referenciara esta pagina-->
<link type="text/css" rel="stylesheet" href="css/jscal2.css" />
<link type="text/css" rel="stylesheet" href="css/border-radius.css" />
<script src="js/md5-min.js" type="text/javascript" language="javascript"></script>
<script src="js/ew.timing.js" type="text/javascript" language="javascript"></script>
<script src="js/jscal2.js"></script>
<script src="js/lang/es.js"></script>
<script language="javascript" type="text/javascript">
	$(document).ready(function(){
		Calendar.setup({
			inputField : "_falta",
			trigger    : "_calFalta",
			bottomBar: false,
			dateFormat : "%d/%m/%Y",
			onSelect   : function() { this.hide(); }
		});
		$('#formCreateSquad').submit(function(){
			//Hacemos la peticion en AJAX y la hacemos syncrona, de manera que no se envie el submit
			$.ajax({type: "POST",
				url: "evolWars_WS.php",
				data: $('#formCreateSquad').formSerialize()+"&reqCode=squads&action=create&formCreateSquad="+Math.floor(Math.random()*1000)+"<?php echo("&".session_name()."=".session_id())?>",
				beforeSend: function(){
					$.prompt('<div id="validation"><span id="validation_message">Creando squad</span><span id="validation_load"></span></div>',{ buttons: { },prefix:'loadInfo', focus: 1 });
					validation = true; //variable declarada en la libreria ew.timing.js
					validation_effect(); //función definida en el include ew.timing.js
				},
				success: function(request){
					/* @Out: 1 -> El proceso de creación a funcionado correctamente
					*  @Out: 2 -> El squad ya existe en la base de datos
					*  @Out: 3 -> Error */
					$.prompt.close();
					validation = false;
					total_time = validation_count = 0;
					switch (request) {
						case "1": //El proceso de creación a funcionado correctamente
							redirect("home.php");
							break;
						case "2": //El squad ya existe en la base de datos
							$.prompt('<div>El squad ya existe en la base de datos.<br />Por favor escoja otro nombre de squad.</div>',{prefix:'chlog'});
							break;
						case "3": //Error
							$.prompt('<div>No se a podido crear el squad.<br />Vuelva a intentar la acción y si el problema persiste pongase en contacto con el administrador del sitio<br /><a class=\"link_verde\" id=\"mailto\" href=\"mailto:kalfilla@gmail.com\" title=\"listado de cambios\">Administrador</a></div>',{prefix:'chlog'});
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
	function selectFechaAlta(){
		//hacemos esta validación porque sino no se muestran correctamente los desplegables "chulos"
		if($('#_teamsPanel').css('visibility')=="hidden"){
			$('#_teamsPanel').css('height','auto').css('display','none').css('visibility','visible');
		}
		//controlamos el espacio al mostrar las squads y el enlace para mostrarlos
		if($('#_teamsPanel').css('display')=="none"){ $('#_squadsPanel').css('padding-top','10px'); }
		$('#_teamsPanel').slideToggle('',function(){
			if($(this).css('display')=="none"){ $(this).css('padding-top','0'); }
		});
	}
</script>
<?php includeHeadBody(); ?>
<form id="formCreateSquad" name="formCreateSquad" method="post" autocomplete="off">
	<table cellpadding="0" cellspacing="1" border="0" class="mainTable borderTable">
		<tr>
			<td style="width: 45%"></td>
			<td style="width: 1%"></td>
			<td style="width: 54%"></td>
		</tr>
		<tr>
			<td style="text-align: right">Nombre squad:</td>
			<td></td>
			<td><input id="_nombre" name="_nombre" type="text" class="" maxlength="15" /></td>
		</tr>
		<tr>
			<td colspan="3"><div class="espacio"></div></td>
		</tr>
		<tr>
			<td colspan="3" style="text-align: center"><a class="link_verde" onclick="selectFechaAlta()">Seleccionar fecha de alta</a>
				<div id="_teamsPanel" style="visibility: hidden; height: 0px">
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
											<input id="_falta" name="_falta" type="text" class="" maxlength="15" />
										</td>
										<td>
											<img src="images/calendar.png" alt="calendario" class="calendario" id="_calFalta"/>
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
				<?php print(global_functions::pintarSelect("select `teams_id` as `id`,`teams_nombre` as `nombre` from `ew_teams` where `teams_baja` = 0","_team","","","",true,"")); ?>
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
