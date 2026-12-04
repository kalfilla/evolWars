<?php
//VERSIÓN REVISADA Y CORREGIDA BY HR0D1C A 5 DE MARZO DE 2007

include_once "sesion.php";
$pdo = $GLOBALS['pdo'];
@acceso();
?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<title>natural-evolUTION Team - organizador de WARS</title>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<link href="css/estilo.css" rel="stylesheet" type="text/css">
</head>

<body>

<?php
//Primero recogemos la información del ADDME
if(isset($_POST['addme']))
{
	$war = filter_var($_POST['war'] ?? null, FILTER_VALIDATE_INT);
	$estado = is_string($_POST['estado'] ?? null) ? strtolower($_POST['estado']) : '';
	if ($war === false || $war < 1 || !in_array($estado, ['disponible', 'nodisponible'], true)) {
		Info('Los datos de inscripción no son válidos.');
		redirigir('evolwars.php');
	}
	$candidato = (string) $_SESSION['user'];
	$cuando = date('Y-m-d H:i:s');
	//Me añado a la lista de candidatos disponibles para jugar la war
	$insertCandidate = $pdo->prepare('INSERT INTO ew_convocados ("user", war, joined, status) VALUES (:user, :war, :joined, :status) ON CONFLICT ("user", war) DO UPDATE SET joined = EXCLUDED.joined, status = EXCLUDED.status');
	$insertCandidate->execute(['user' => $candidato, 'war' => $war, 'joined' => $cuando, 'status' => $estado]);
	if($insertCandidate->rowCount() > 0) Info("Has sido añadido a la lista de candidatos");
	else Info("Error al añadirte a la lista de candidatos");
	redirigir("evolwars.php");
}

//Mostramos información del a WAR
 $war = filter_var($_GET['war'] ?? null, FILTER_VALIDATE_INT);
if ($war === false || $war === null || $war < 1)
{
	Info("Esta war no existe o no ha sido aceptada todavía");
	redirigir("evolwars.php");
}
$warInfoStatement = $pdo->prepare('SELECT fecha, rival FROM ew_war WHERE id = :id AND aceptado = 1');
$warInfoStatement->execute(['id' => $war]);
$warInfo = $warInfoStatement->fetch();
if (!is_array($warInfo)) {
	Info("Esta war no existe o no ha sido aceptada todavía");
	redirigir("evolwars.php");
}
$cuando = (string) $warInfo['fecha'];
$rival = (string) $warInfo['rival'];
?>

<table bgcolor="#003366" width="100%" border="0" align="center">
<tr height="50" valign="middle">
	<td colspan="5">Listado de jugadores disponibles / no disponibles para la WAR - Rival: <?php echo $rival; ?> - Fecha: <?php echo $cuando; ?></td>
</tr>
<tr>
	<td>User Name</td><td>Nick Name</td><td>Team Position</td><td>Fecha de adición</td><td>Estado</td>
</tr>

<?php
$candidateStatement = $pdo->prepare('SELECT "user", joined, status FROM ew_convocados WHERE war = :war ORDER BY joined DESC');
$candidateStatement->execute(['war' => $war]);
$flag=0;
foreach ($candidateStatement->fetchAll() as $candidate) {
	$usuario = (string) $candidate['user'];
	$fecha = (string) $candidate['joined'];
	$estado = (string) $candidate['status'];
	$userInfoStatement = $pdo->prepare('SELECT apodo, rango FROM ew_users WHERE "user" = :user');
	$userInfoStatement->execute(['user' => $usuario]);
	$userInfo = $userInfoStatement->fetch() ?: ['apodo' => '', 'rango' => ''];
	$apodo = (string) $userInfo['apodo'];
	$rango = (string) $userInfo['rango'];
	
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
}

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
