<?php
//VERSIÓN REVISADA Y CORREGIDA BY HR0D1C A 5 DE MARZO DE 2007

include_once "sesion.php";
@acceso();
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
//Primero recogemos la información del ADDME
if(isset($_POST['addme']))
{
	if(isset($_POST['war']))$war = $_POST['war'];
	if(isset($_POST['candidato']))$candidato = $_POST['candidato'];
	$cuando = date("Y-m-d h:i:s");
	$estado = strtolower($_POST['estado']);
	//Me añado a la lista de candidatos disponibles para jugar la war
	$q_convocados = mysql_query("insert into ew_convocados (user,war,joined,status) values ('$candidato',$war,'$cuando','$estado')",$id_connect);
	if(mysql_affected_rows($id_connect) != 0) Info("Has sido añadido a la lista de candidatos");
	else Info("Error al añadirte a la lista de candidatos");
	redirigir("evolwars.php");
}

//Mostramos información del a WAR
if(isset($_GET['war']))$war = @$_GET['war'];

$q_comprueba = mysql_query("select `id` from `ew_war` where `id` = '$war' and aceptado = 1",$id_connect);
if(mysql_num_rows($q_comprueba) == 0)
{
	mysql_free_result($q_comprueba);
	Info("Esta war no existe o no ha sido aceptada todavía");
	redirigir("evolwars.php");
}
mysql_free_result($q_comprueba);

$q_infowar = mysql_query("select fecha,rival from ew_war where id = '$war'",$id_connect);
$cuando = mysql_result($q_infowar,0,"fecha");
$rival = mysql_result($q_infowar,0,"rival");
mysql_free_result($q_infowar);
?>

<table bgcolor="#003366" width="100%" border="0" align="center">
<tr height="50" valign="middle">
	<td colspan="5">Listado de jugadores disponibles / no disponibles para la WAR - Rival: <?php echo $rival; ?> - Fecha: <?php echo $cuando; ?></td>
</tr>
<tr>
	<td>User Name</td><td>Nick Name</td><td>Team Position</td><td>Fecha de adición</td><td>Estado</td>
</tr>

<?php
$q_convocados = mysql_query("select `user`,`joined`,`status` from ew_convocados where war = $war order by `joined` desc",$id_connect);
$flag=0;
for($i=0;$i<mysql_num_rows($q_convocados);$i++)
{
	$usuario = mysql_result($q_convocados,$i,"user");
	$fecha = mysql_result($q_convocados,$i,"joined");
	$estado = mysql_result($q_convocados,$i,"status");
	$q_infouser = mysql_query("select apodo,rango from ew_users where user = '$usuario'",$id_connect);
	$apodo = mysql_result($q_infouser,0,"apodo");
	$rango = mysql_result($q_infouser,0,"rango");
	
	echo "<tr bgcolor=#00000C>";
	echo "<td>$usuario</td>";
	echo "<td>$apodo</td>";
	echo "<td>$rango</td>";
	echo "<td>$fecha</td>";
	switch($estado)
	{
		case 'disponible': 	echo "<td><font color=#00FF00>DISPONIBLE</font></td>";
							break;
		default: 			echo "<td><font color=#FF0000>NO DISPONIBLE</font></td>";
	}
	echo "</tr>";
	if($usuario == $_SESSION['user'])$flag=1; //no saldra el botón de ser candidato
	mysql_free_result($q_infouser);
}

mysql_free_result($q_convocados);

//Si la war ha expirado no es posible inscribirse
$fecha_actual = time();
$substr1 = substr($cuando,0,10); //Cojemos año, mes, dia
$substr1 = explode("-",$substr1,3);
$substr2 = substr($cuando,11,9); //Cojemos hora, minuto, segundo
$substr2 = explode(":",$substr2,3);
$fecha = gmmktime ($substr2[0],$substr2[1],$substr2[2],$substr1[1],$substr1[2],$substr1[0]);

if ($fecha_actual >= $fecha)
{
	echo "<tr><td colspan=5 align=center><font color=red># ESTE PARTIDO HA EXPIRADO #</font></td></tr>";
}
else
{
	if($flag==1)Info("Ya estás en la lista");
	else
	{
		?>
		
		</table>
		
		<form method="post" action="war.php">
		
		<table width="100%" border="0" align="center">
		<tr height="100" valign="middle">
			<td>
			Por favor, indica tu disponibilidad para jugar el partido seleccionado: 
			<input type="hidden" value="<?php echo $_SESSION['user']; ?>" name="candidato" id="candidato">
			<input type="hidden" value="<?php echo $war; ?>" name="war" id="war">
			</td>
			<td><select name="estado"><option value="disponible">Disponible</option><option value="nodisponible">No disponible</select></td>
			<td><input type="submit" name="addme" value="Aceptar"></td>
		</tr>
		</table>
		
		</form>
		
		<?php
	}
}
?>
<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>


</body>

</html>