<?php
include_once "sesion.php";
$pdo = $GLOBALS['pdo'];
@acceso();
//Solo usuarios de nivel war arranger o admin pueden entrar
if($_SESSION['level'] > 1)redirigir("index.php");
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
if(isset($_GET['delete']))
{
	$avisoid = filter_var($_GET['delete'], FILTER_VALIDATE_INT);
	if ($avisoid === false) {
		Info('El identificador del aviso no es válido.');
		redirigir('evolwars.php');
	}
	$deleteAlert = $pdo->prepare('DELETE FROM ew_avisos WHERE id = :id');
	$deleteAlert->execute(['id' => $avisoid]);
	if($deleteAlert->rowCount() > 0) Info("Aviso borrado");
	else Info("Error al borrar el aviso");
	redirigir("evolwars.php");
}

if(isset($_POST['add']))
{
	$aviso = is_string($_POST['aviso'] ?? null) ? trim($_POST['aviso']) : '';
	$prioridad = filter_var($_POST['prioridad'] ?? null, FILTER_VALIDATE_INT);
	if ($aviso === '' || $prioridad === false || !in_array($prioridad, [0, 1, 2], true)) {
		Info('Los datos del aviso no son válidos.');
		redirigir('alerts.php');
	}
	$insertAlert = $pdo->prepare('INSERT INTO ew_avisos ("user", aviso, fecha, prioridad) VALUES (:user, :aviso, :fecha, :prioridad)');
	$insertAlert->execute(['user' => (string) $_SESSION['user'], 'aviso' => $aviso, 'fecha' => date('Y-m-d H:i:s'), 'prioridad' => $prioridad]);
	if($insertAlert->rowCount() > 0) Info("Aviso añadido correctamente");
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
