<?php
include "sesion.php";
@acceso();
//Solo usuarios de nivel menor a 3 pueden entrar
if($_SESSION['level'] >= 3)GoTo("index.php");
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
	if(isset($_POST['extension']))$extension = $_POST['extension'];
	if(isset($_POST['rival']))$rival = $_POST['rival'];
	if(isset($_POST['server']))$server = $_POST['server'];
	if(isset($_POST['mapa']))$mapa = $_POST['mapa'];
	if(isset($_POST['equipo']))$equipo = $_POST['equipo'];
	if(isset($_POST['comentarios']))$comentarios = $_POST['comentarios'];
	//insertamos la solicitud de war
	$fechaunix = strtotime ("$fecha"); //pasamos la fecha a formato unix y esta cogera por defecto 00 segundos
	$fecha = date('Y/m/d H:i:s',$fechaunix); //volvemos a recarga la fecha en formato americano y mostrando los segundos (para la BD)
	$q_addwar = mysql_query("insert into ew_war (war_arranger,tipo,dificultad,fecha,rival,server,mapa,equipo,comentarios) values ('$wa','$tipo','$dificultad','$fecha','$rival','$server','$mapa','$equipo','$comentarios')",$id_connect);
	$fechaunix = strtotime ("$fecha"); //volvemos nuevamente a pasar la fecha a formato unix
	$dia = date('l',$fechaunix); //obetenmos el dia de la fecha cogida mediante el $_POST
	if($extension == 1 && strcmp("Monday",$dia) == 0) //comparamos si esta picada la casilla de extension y si el primer dia es lunes
	{
		for($i=1;$i<=3;$i++) //de ser cierto hacemos un bucle
		{
			$suma = strtotime("$fecha + $i days");
			$fecha2 = date('Y/m/d H:i:s',$suma);
			$q_addwar = mysql_query("insert into ew_war (war_arranger,tipo,dificultad,fecha,rival,server,mapa,equipo,comentarios) values ('$wa','$tipo','$dificultad','$fecha2','$rival','$server','$mapa','$equipo','$comentarios')",$id_connect);
		}
	}
	GoTo("confirm.php");
}

?>

<form method="post" action="addwar.php">

<table width="768" border="0" align="center">
<tr>
	<td colspan="2">Es importante añadir la fecha en formato americano (YYYY-MM-DD HH:MM:SS), gracias</td>
</tr>
<tr>
	<td>Arranger: </td><td><input name="wa" type="text" size="12" disabled value="<? echo $_SESSION['user']; ?>"></td>
</tr>
<tr>
	<td>Tipo: </td><td><select name="tipo" id="tipo">
	  <option value="Entreno">Entreno</option>
	  <option value="Oficial">Oficial</option>
	</select></td>
</tr>
<tr>
	<td>Skill: </td><td><select name="dificultad" id="dificultad">
	    <option value="Bajo">Bajo</option>
	    <option value="Bajo-Medio">Bajo-Medio</option>
	    <option value="Medio" selected>Medio</option>
	    <option value="Medio-Alto">Medio-Alto</option>
	    <option value="Alto">Alto</option>
                                          </select></td>
</tr>
<tr>
	<td>Fecha: </td>
	<td><input type="text" name="date" id="f_date_a" value="aaaa-mm-dd 22:00" />
	  <input type="checkbox" name="extension" value="1">
	  Extender a toda la semana</td>
</tr>
<tr>
	<td>Rival: </td><td><input name="rival" type="text" size="20" maxlength="20" value="Desconocido" onclick="clickclear(this, 'Desconocido')" onblur="clickrecall(this,'Desconocido')"></td>
</tr>
<tr>
	<td>Server: </td><td><input name="server" type="text" size="20" maxlength="20" value="@IP:Puerto" onclick="clickclear(this, '@IP:Puerto')" onblur="clickrecall(this,'@IP:Puerto')"></td>
</tr>
<tr>
	<td>Mapa: </td><td><input name="mapa" type="text" size="20" maxlength="20" value="Sin definir" onclick="clickclear(this, 'Sin definir')" onblur="clickrecall(this,'Sin definir')"></td>
</tr>
<tr valign="top">
  <td>Squad:</td>
  <td><select name="equipo" class="tex_input_acc">
    <option value="A" selected>A</option>
    <option value="B">B</option>
    <option value="DOD">DOD</option>
  </select></td>
</tr>
<tr valign="top">
	<td>Comentarios: </td><td><textarea name="comentarios" rows="5" cols="50" onclick="clickclear(this, 'Sin comentarios')" onblur="clickrecall(this,'Sin comentarios')">Sin comentarios</textarea></td>
</tr>
<tr>
	<td><input type="submit" value="Enviar" name="addwar" id="addwar"><input type="reset" value="Limpiar"></td>
</tr>
</table>

</form>

<? include "footer_inicial.php"; ?>
<? include "footer.php"; ?>
<script type="text/javascript">
    function catcalc(cal) {
        var date = cal.date;
        //var time = date.getTime()
        var time = '22:00'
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
</body>

</html>