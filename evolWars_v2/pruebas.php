<?php include('includes/global_variables.php'); ?>
<?php include('includes/global_functions.php'); ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es" dir="ltr">
<head lang="es" dir="ltr">
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>
<?php 
	echo $title;
	if(strlen($title_section)>0){
		print(" - ");
		echo $title_section;
	}
?>
</title>
<link href="css/mainLayout.css" rel="stylesheet" type="text/css" />
<link href="css/plugins.css" rel="stylesheet" type="text/css" />
<link type="text/css" rel="stylesheet" href="css/jscal2.css" />
<link type="text/css" rel="stylesheet" href="css/border-radius.css" />	
<script language="javascript" type="text/javascript" src="js/jquery-1.3.2.js"></script>
<script language="javascript" type="text/javascript" src="js/jquery-ui-1.7.2.custom.min.js"></script>
<script language="javascript" type="text/javascript" src="js/jquery-impromptu.2.7.min.js"></script>
<script language="javascript" type="text/javascript" src="js/ui.selectmenu.js"></script>
<script src="js/jscal2.js"></script>
<script src="js/lang/en.js"></script>
<script language="javascript" type="text/javascript">
	$(document).ready(function(){
		$('#changelog').click(function(){
			//var txt = $('#div_changelog').html();
			//$.prompt(txt,{prefix:'chlog'});
			$.prompt('<div id="div_changelog_show"><p>Cargando datos...</p></div>',{prefix:'chlog'});
			$.ajax({
				type: "POST",
				url: "evolWars_WS.php",
				data: "reqCode=changelog",
				cache: false,
				success: function(msg){
					//$.prompt('<div id="div_changelog_show"><p>'+msg+'</p></div>',{prefix:'chlog'});
					$('#div_changelog_show').html('<p>'+msg+'</p>');
				},
				error: function(XMLHttpRequest, textStatus, errorThrown){
				}                
			});
		});
		$('select').selectmenu();
		Calendar.setup({
			inputField : "_nacimiento",
			trigger    : "_calNacimiento",
			bottomBar: false,
			dateFormat : "%d/%m/%Y",
			onSelect   : function() { this.hide() }
		});

	});
	
</script>
<!--[if IE]>
<style type="text/css"> 
/* coloque las reparaciones de css para todas las versiones de IE en este comentario condicional */
.bodyClass #mainContent { zoom: 1; padding-top: 15px; }
/* la propiedad zoom propia que se indica mÃ¡s arriba proporciona a IE el hasLayout que necesita para evitar diversos errores */
</style>
<![endif]-->
</head>
<body class="bodyClass">
<div id="container">
	<!-- inicio #header -->
	<div id="header">
		<div>
			<img src="images/evolwars.png" alt="evolWars 2.0b" />
			<div id="dadesUsuari">
				<span>Welcome home: </span><b><?php echo $_SESSION['username']; ?></b>
			</div>
		</div>
		<div class="hDivisor"></div>
	</div>
	<!-- end #header -->
	<!-- inicio #mainContainer -->
	<div id="mainContent">
		<form >
			<table cellpadding="0" cellspacing="1" border="0" style="margin:0 auto 0 auto; width: 60%; border: 3px solid #B1B1AD; padding: 10px">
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
					<td><input id="_pwd" name="_pwd" type="text" class="" maxlength="15" /></td>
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
					<td style="text-align: right">Squad (equipo):</td>
					<td></td>
					<td>
						<select id="_squad" name="_squad" >
							<option value="-1">Seleccionar</option>
							<option value="0">A</option>
							<option value="1">B</option>
						</select>
					</td>
				</tr>
				<tr>
					<td style="text-align: right">Rango (dentro del squad):</td>
					<td></td>
					<td>
						<select id="_rango" name="_rango" >
							<option value="-1">Seleccionar</option>
							<option value="0">Capitán</option>
							<option value="1">Sub-Capitán</option>
							<option value="2">War Arranger</option>
							<option value="3">Member</option>
						</select>
					</td>
				</tr>
				<tr>
					<td style="text-align: right">Nivel (poderes en el eW):</td>
					<td></td>
					<td>
						<select id="_level" name="_level" >
							<option value="-1">Seleccionar</option>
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
						<input id="_nacimiento" name="_nacimiento" type="text" class="" maxlength="15" />
						<img src="images/calendar.png" alt="calendario" class="calendario" id="_calNacimiento"/>
					</td>
				</tr>
				<tr>
					<td colspan="3"><div class="hDivisor"></div></td>
				</tr>
			</table>
				
		</form>
		<!-- end #mainContent -->
	</div>
	<!-- Este elemento de eliminaciÃ³n siempre debe ir inmediatamente despuÃ©s del div #mainContent para forzar al div #container a que contenga todos los elementos flotantes hijos -->
	<!-- inicio #footer -->
	<div id="footer">
		<div class="hDivisor"></div>
		<div align="center">Organizador de Wars: <a class="link_verde" id="changelog" href="#?changelog" title="listado de cambios">evolWARS (ver 2.0b)</a> - by evol.Team</div>
		<div align="center">natural-evolUTION Team 2005-2009 | <a class="link_verde" href="http://www.natural-evolution.es" title="natural-evolUTION Team">http://www.natural-evolution.es</a></div>
		<div align="center">Basado en la versión 1.x realizada por <span class="negrita">Hr0d1C</span></div>
		<br />
	</div>
	<!-- end #footer -->
</div>
<!-- end #container -->
<!-- inicio #parte oculta -->
<div id="div_ocult" style="display: none">

</div>
<!-- end #parte oculta -->
</body>
</html>
