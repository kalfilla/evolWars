<?php
include_once "sesion.php";
@acceso();
//Solo usuarios de nivel menor a 2 pueden entrar
if($_SESSION['level'] > 2)redirigir("index.php");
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
//Comprobamos si se ha enviado el formulario. En caso afirmativo se elimina la WAR y se redirecciona a evolwars.php
if(isset($_POST['delwar']))
{
	if(isset($_POST['id']))$id = $_POST['id'];
	if($id != "") $q_delwar = mysql_query("delete from ew_war where id = $id",$id_connect);
	if(isset($_POST['fecha']))$fecha = $_POST['fecha'];
	if($fecha != "") $q_delwar = mysql_query("delete from ew_war where CAST(fecha AS text) like '%$fecha%'",$id_connect);
	$noaceptados = $_POST['noaceptados'] ?? '';
	if($noaceptados == "on") $q_delwar = mysql_query("delete from ew_war where aceptado = 0",$id_connect);

	if(mysql_affected_rows($id_connect) != 0) 
	{
		$q_delwar = mysql_query("delete from ew_convocados where war = $id",$id_connect);
		Info("War eliminada correctamente");
	}
	else Info("Error al eliminar la war");
	redirigir("evolwars.php");
}
?>

<form method="post" action="delwar.php">

<table width="768" border="0" align="center">
<tr>
	<td>Borrar por ID: </td><td><input name="id" type="text" size="11" maxlength="12"></td>
</tr>
<tr>
	<td>Borrar por Fecha: </td><td><input name="fecha" type="text" size="11" maxlength="12"></td>
</tr>
<tr>
	<td>Borrar NO aceptados: </td><td><input name="noaceptados" type="checkbox"></td>
</tr>
<tr>
	<td><input type="submit" value="Enviar" name="delwar" id="delwar"><input type="reset" value="Limpiar"></td>
</tr>
</table>

</form>

<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>

</body>

</html>