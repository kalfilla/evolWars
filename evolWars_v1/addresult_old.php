<?php
include_once "sesion.php";
@acceso();
//Solo usuarios de nivel igual a 0 pueden entrar
if($_SESSION['level'] != 0)redirigir("index.php");
?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<title>natural-evolTION Team - organizador de WARS</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<link href="css/estilo.css" rel="stylesheet" type="text/css">
</head>

<body>

<?php
//Comprobamos si se ha enviado el formulario. En caso afirmativo se añade el resultado.
if(isset($_POST['addresult']))
{
	if(isset($_POST['fecha']))$fecha = $_POST['fecha'];
	if(isset($_POST['rival']))$rival = $_POST['rival'];
	if(isset($_POST['mapa']))$mapa = $_POST['mapa'];
	if(isset($_POST['ganadas']))$ganadas = $_POST['ganadas'];
	if(isset($_POST['perdidas']))$perdidas = $_POST['perdidas'];
	$resultado = $ganadas-$perdidas;
	switch($resultado)
	{
		case 0:	$resultado = 0; //empate
				break;
		case $resultado>0:	$resultado = 1; //victoria
							break;
		case $resultado<0:	$resultado = 2; //derrota
							break;
	}

	//insertamos los datos
	$q = mysql_query("insert into ew_results (fecha,rival,mapa,resultado,ganadas,perdidas) values ('$fecha','$rival','$mapa',$resultado,$ganadas,$perdidas)",$id_connect);
	$warid = mysql_insert_id($id_connect);
	if(mysql_affected_rows($id_connect) != 0) Info("Resultado añadido correctamente");
	else Info("Error al añadir el resultado");
	redirigir("addstats.php?warid=$warid");
}
?>

<form method="post" action="addresult.php" method="post">

<table width="768" border="0" align="center">
<tr bgcolor="#666666">
	<td colspan="2">RESULTADO DEL PARTIDO</td>
</tr>
<tr>
	<td>Fecha: </td><td><input name="fecha" type="text" size="20" maxlength="19" value="aaaa-mm-dd hh:mm:ss"></td>
</tr>
<tr>
	<td>Rival: </td><td><input name="rival" type="text" size="20" maxlength="20" value="UNDEFINED"></td>
</tr>
<tr>
	<td>Mapa: </td><td><input name="mapa" type="text" size="20" maxlength="20" value="UNDEFINED"></td>
</tr>
<tr>
	<td>Rondas a favor: </td><td><input name="ganadas" type="text" size="2" maxlength="2" value="0"></td>
</tr>
<tr>
	<td>Rondas en contra: </td><td><input name="perdidas" type="text" size="2" maxlength="2" value="0"></td>
</tr>
<tr height="50">
	<td><input type="submit" value="Enviar" name="addresult" id="addresult"><input type="reset" value="Limpiar"></td>
</tr>
</table>

</form>

<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>

</body>

</html>