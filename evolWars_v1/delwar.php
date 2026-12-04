<?php
include_once "sesion.php";
$pdo = $GLOBALS['pdo'];
@acceso();
//Solo usuarios de nivel menor a 2 pueden entrar
if($_SESSION['level'] > 2)redirigir("index.php");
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
//Comprobamos si se ha enviado el formulario. En caso afirmativo se elimina la WAR y se redirecciona a evolwars.php
if(isset($_POST['delwar']))
{
	$conditions = [];
	$params = [];
	$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
	if ($id !== false && $id !== null && $id > 0) {
		$conditions[] = 'id = :id';
		$params['id'] = $id;
	}
	$dateInput = is_string($_POST['fecha'] ?? null) ? trim($_POST['fecha']) : '';
	if ($dateInput !== '') {
		$date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateInput);
		if ($date === false || $date->format('Y-m-d') !== $dateInput) {
			Info('La fecha debe tener formato AAAA-MM-DD.');
			redirigir('delwar.php');
		}
		$conditions[] = 'CAST(fecha AS date) = :fecha';
		$params['fecha'] = $dateInput;
	}
	if (isset($_POST['noaceptados'])) {
		$conditions[] = 'aceptado = 0';
	}
	if ($conditions === []) {
		Info('Indica un ID, una fecha o selecciona las wars no aceptadas.');
		redirigir('delwar.php');
	}
	$selectWars = $pdo->prepare('SELECT id FROM ew_war WHERE ' . implode(' OR ', $conditions));
	$selectWars->execute($params);
	$warIds = array_map('intval', $selectWars->fetchAll(PDO::FETCH_COLUMN));
	if ($warIds === []) {
		Info('No se encontraron wars para eliminar.');
		redirigir('evolwars.php');
	}
	$pdo->beginTransaction();
	try {
		$deleteCandidates = $pdo->prepare('DELETE FROM ew_convocados WHERE war = :id');
		$deleteWars = $pdo->prepare('DELETE FROM ew_war WHERE id = :id');
		foreach ($warIds as $warId) {
			$deleteCandidates->execute(['id' => $warId]);
			$deleteWars->execute(['id' => $warId]);
		}
		$pdo->commit();
		Info('War eliminada correctamente');
	} catch (Throwable $exception) {
		$pdo->rollBack();
		throw $exception;
	}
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
