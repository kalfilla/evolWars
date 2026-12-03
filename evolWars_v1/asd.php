<?php
include_once "sesion.php";
@acceso();
//Solo usuarios de nivel menor a 3 pueden entrar
if($_SESSION['level'] >= 3)redirigir("index.php");
?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<title>natural-evolUTION Team - organizador de WARS</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<!--Hoja de estilos del calendario -->
<link rel="stylesheet" type="text/css" media="all" href="css/calendar-green.css" title="win2k-cold-1" />
<!-- librería principal del calendario -->
<script type="text/javascript" src="calendario/calendar.js"></script>
<!-- librería para cargar el lenguaje deseado -->
<script type="text/javascript" src="calendario/lang/calendar-es.js"></script>
<!-- librería que declara la función Calendar.setup, que ayuda a generar un calendario en unas pocas líneas de código -->
<script type="text/javascript" src="calendario/calendar-setup.js"></script>
<link href="css/estilo.css" rel="stylesheet" type="text/css">
</head>

<body>

<?php
include "sesion_scripts.php";
//Comprobamos si se ha enviado el formulario. En caso afirmativo se añade la WAR y se redirecciona a evolwars.php
if(isset($_POST['addwar']))
{
	$wa = $_SESSION['user'];
	if(isset($_POST['tipo']))$tipo = $_POST['tipo'];
	if(isset($_POST['dificultad']))$dificultad = $_POST['dificultad'];
	if(isset($_POST['date']))$fecha = $_POST['date'];
	if(isset($_POST['rival']))$rival = $_POST['rival'];
	if(isset($_POST['server']))$server = $_POST['server'];
	if(isset($_POST['mapa']))$mapa = $_POST['mapa'];
	if(isset($_POST['equipo']))$equipo = $_POST['equipo'];
	if(isset($_POST['comentarios']))$comentarios = $_POST['comentarios'];
	//insertamos la solicitud de war
	/*$q_addwar = mysql_query("insert into ew_war (war_arranger,tipo,dificultad,fecha,rival,server,mapa,equipo,comentarios) values ('$wa','$tipo','$dificultad','$fecha','$rival','$server','$mapa','$equipo','$comentarios')",$id_connect);
	if(mysql_affected_rows($id_connect) != 0) Info("War añadida correctamente");
	else Info("Error al añadir la war");
	redirigir("evolwars.php");*/
	echo "<div>$wa</div>";
	echo "<div>$tipo</div>";
	echo "<div>$dificultad</div>";
	echo "<div>$fecha</div>";
	echo "<div>$rival</div>";
	echo "<div>$server</div>";
	echo "<div>$mapa</div>";
	echo "<div>$equipo</div>";
	echo "<div>$comentarios</div>";
}

?>

<form method="post" action="addwar_new.php">

<table width="768" border="0" align="center">
<tr>
	<td colspan="3">Es importante añadir la fecha en formato americano (YYYY-MM-DD HH:MM:SS), gracias</td>
</tr>
<tr>
	<td width="151">Arranger: </td><td colspan="2"><input name="wa" type="text" size="12" disabled value="<?php echo $_SESSION['user']; ?>"></td>
</tr>
<tr>
	<td>Tipo: </td><td colspan="2"><select name="tipo" id="tipo">
	  <option value="Entreno">Entreno</option>
	  <option value="Oficial">Oficial</option>
	</select></td>
</tr>
<tr>
	<td>Skill: </td><td colspan="2"><select name="dificultad" id="dificultad">
	    <option value="Bajo">Bajo</option>
	    <option value="Bajo-Medio">Bajo-Medio</option>
	    <option value="Medio" selected>Medio</option>
	    <option value="Medio-Alto">Medio-Alto</option>
	    <option value="Alto">Alto</option>
                                          </select></td>
</tr>
<tr>
	<td>Hora y Fecha </td>
	<td width="100"><input type="text" name="date" id="f_date_a" /></td>
	<td width="503" align="left" valign="middle"><input type="checkbox" name="extension" value="extension">Extender a toda la semana</td>
</tr>

<tr>
	<td>Rival: </td><td colspan="2"><input name="rival" type="text" size="20" maxlength="20" value="Desconocido" onclick="clickclear(this, 'Desconocido')" onblur="clickrecall(this,'Desconocido')"></td>
</tr>
<tr>
	<td>Server: </td><td colspan="2"><input name="server" type="text" size="20" maxlength="20" value="@IP:Puerto" onclick="clickclear(this, '@IP:Puerto')" onblur="clickrecall(this,'@IP:Puerto')"></td>
</tr>
<tr>
	<td>Mapa: </td><td colspan="2"><input name="mapa" type="text" size="20" maxlength="20" value="Sin definir" onclick="clickclear(this, 'Sin definir')" onblur="clickrecall(this,'Sin definir')"></td>
</tr>
<tr valign="top">
  <td>Squad:</td>
  <td colspan="2"><select name="equipo">
    <option value="A" selected>A</option>
    <option value="B">B</option>
    <option value="DOD">DOD</option>
  </select></td>
</tr>
<tr valign="top">
	<td>Comentarios: </td><td colspan="2"><textarea name="comentarios" rows="5" cols="50" onclick="clickclear(this, 'Sin comentarios')" onblur="clickrecall(this,'Sin comentarios')">Sin comentarios</textarea></td>
</tr>
<tr>
	<td><input type="submit" value="Enviar" name="addwar" id="addwar"><input type="reset" value="Limpiar"></td>
</tr>
</table>

</form>
<script type="text/javascript">
    function catcalc(cal) {
        var date = cal.date;
        var time = date.getTime()
        // use the _other_ field
	}
    Calendar.setup({
        inputField     :    "f_date_a",   // id of the input field
        ifFormat       :    "%Y-%m-%d %H:%M",       // format of the input field
        showsTime      :    true,
        timeFormat     :    "24",
        onUpdate       :    catcalc
    });
</script>
<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>

</body>

</html>