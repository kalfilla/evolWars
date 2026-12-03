<?php
include_once "sesion.php";
@acceso();
//Solo usuarios de nivel war arranger o admin pueden entrar
if($_SESSION['level'] > 1)redirigir("index.php");
?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<title>natural-evolUTION Team - organizador de WARS</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<link href="css/estilo.css" rel="stylesheet" type="text/css">
</head>

<body>

<?php
if(isset($_GET['delete']))
{
	$avisoid = $_GET['delete'];
	echo "$avisoid";
 	mysql_query("delete from ew_avisos where id = $avisoid",$id_connect);
	if(mysql_affected_rows($id_connect) != 0) Info("Aviso borrado");
	else Info("Error al borrar el aviso");
	redirigir("evolwars.php");
}

if(isset($_POST['add']))
{
	if(isset($_POST['aviso']))$aviso = $_POST['aviso'];
	if(isset($_POST['prioridad']))$prioridad = $_POST['prioridad'];
	$fecha = date("Y-m-d H:i:s");
	$usuario = $_SESSION['user'];
	mysql_query("insert into ew_avisos (user,aviso,fecha,prioridad) values ('$usuario','$aviso','$fecha',$prioridad)",$id_connect);
	if(mysql_affected_rows($id_connect) != 0) Info("Aviso añadido correctamente");
	else Info("Error al añadir el aviso");
	redirigir("evolwars.php");
}
?>

<form method="post" action="alerts.php">

<table width="768" border="0" align="center">
<tr valign="top">
	<td>Aviso: </td><td><textarea name="aviso" cols="70" rows="5">Aviso de ejemplo</textarea></td>
</tr>
<tr>
	<td>Prioridad: </td>
	<td><select name="prioridad">
		<option value="2">Normal</option>
		<option value="1">Alta</option>
		<option value="0">Muy alta</option>
	</select></td>
</tr>
<tr>
	<td><input type="submit" value="Enviar" name="add" id="add"></td>
</tr>
</table>

</form>

<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>

</body>

</html>