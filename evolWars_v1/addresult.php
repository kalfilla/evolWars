<?php
include_once "sesion.php";
$pdo = $GLOBALS['pdo'];
if ((!empty($_COOKIE['evol_N']) && !empty($_COOKIE['evol_P'])) != FALSE)
{//volvemos a coger la cookie que el navegador tiene generado en el usuario, si el usuario no tiene cookies pasa directamente esta parte y se le genera una nueva.
	$users = $pdo->query('SELECT "user", "pass", "level", "equipo" FROM ew_users')->fetchAll();
	foreach ($users as $row) {
		if(($row['user'] == $_COOKIE['evol_N']) && ($row['pass'] == $_COOKIE['evol_P']))
			{	
				$_SESSION['user']=$row['user'];
				$_SESSION['level']=$row['level'];
				$_SESSION['equipo']=$row['equipo'];
				$_SESSION['acceso'] = TRUE;
			}
	}

}
@acceso();
//Solo usuarios de nivel igual a 0 pueden entrar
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
//cargamos el nivel y el ekipo del individuo
//Comprobamos si se ha enviado el formulario. En caso afirmativo se añade el resultado.
if(isset($_POST['addresult']))
{
	$id_war = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
	$ganadas = filter_var($_POST['ganadas'] ?? null, FILTER_VALIDATE_INT);
	$perdidas = filter_var($_POST['perdidas'] ?? null, FILTER_VALIDATE_INT);
	if ($id_war === false || $id_war < 1 || $ganadas === false || $perdidas === false || $ganadas < 0 || $perdidas < 0) {
		Info('Los datos del resultado no son válidos.');
		redirigir('addresult.php');
	}
	$warStatement = $pdo->prepare('SELECT war_arranger, fecha, equipo, rival, mapa FROM ew_war WHERE id = :id AND aceptado = 1 AND tipo = :tipo');
	$warStatement->execute(['id' => $id_war, 'tipo' => 'Oficial']);
	$war = $warStatement->fetch();
	if (!is_array($war)) {
		Info('La war indicada no está disponible para introducir resultados.');
		redirigir('addresult.php');
	}
	$resultado = $ganadas === $perdidas ? 0 : ($ganadas > $perdidas ? 1 : 2);
	$insertResult = $pdo->prepare('INSERT INTO ew_results (id, fecha, squad, rival, mapa, resultado, ganadas, perdidas, arranger, uploader) VALUES (:id, :fecha, :squad, :rival, :mapa, :resultado, :ganadas, :perdidas, :arranger, :uploader)');
	$updateWar = $pdo->prepare('UPDATE ew_war SET stats = 1 WHERE id = :id');
	$pdo->beginTransaction();
	try {
		$insertResult->execute([
			'id' => $id_war,
			'fecha' => $war['fecha'],
			'squad' => $war['equipo'],
			'rival' => $war['rival'],
			'mapa' => $war['mapa'],
			'resultado' => $resultado,
			'ganadas' => $ganadas,
			'perdidas' => $perdidas,
			'arranger' => $war['war_arranger'],
			'uploader' => (string) $_SESSION['user'],
		]);
		$updateWar->execute(['id' => $id_war]);
		$pdo->commit();
		Info('Resultado añadido correctamente');
	} catch (Throwable $exception) {
		$pdo->rollBack();
		throw $exception;
	}
	$warid = $id_war;
	redirigir("addstats.php?warid=$warid");
}
?>
<form method="post" action="addresult.php">
  <table width="80%" border="0" align="center">
    <tr bgcolor="#003366">
      <td width="36" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">ID</div></td>
	  <td width="36" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Squad</div></td>
      <td width="179" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Rival</div></td>
      <td width="171" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Fecha</div></td>
      <td width="155" bgcolor="#FF9900" class="letra_tabla_nuevos">Tipo</td>
      <td width="91" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Nivel</div></td>
      <td width="122" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Servidor</div></td>
    </tr>
 <?php
$nombre_user=$_SESSION['user'];
$nivel_user=$_SESSION['level'];
$equipo_user=$_SESSION['equipo'];
if($nivel_user == 0)
{
	$warList = $pdo->query("SELECT * FROM ew_war WHERE stats = 0 AND tipo = 'Oficial' AND aceptado = 1 ORDER BY equipo, fecha DESC")->fetchAll();
}
else
{
	$warListStatement = $pdo->prepare("SELECT * FROM ew_war WHERE stats = 0 AND tipo = 'Oficial' AND aceptado = 1 AND equipo = :equipo ORDER BY equipo, fecha DESC");
	$warListStatement->execute(['equipo' => (string) $equipo_user]);
	$warList = $warListStatement->fetchAll();
}

foreach ($warList as $row) {
	$id = (int) $row['id'];
	$tipo = (string) $row['tipo'];
	$dificultad = (string) $row['dificultad'];
	$fecha = (string) $row['fecha'];
	$rival = (string) $row['rival'];
	$server = (string) $row['server'];
	$equipo = (string) $row['equipo'];
	$comentarios = (string) $row['comentarios'];
	echo "<tr bgcolor=#006699 title='Esta war tiene identificacion: $id'>";
	echo "<td align=center class=letra_tabla_jugados><b>$id</b></td>";
	echo "<td align=center class=letra_tabla_jugados><b>$equipo</b></td>";
	echo "<td align=center class=letra_tabla_jugados>$rival</td>";
	echo "<td align=center class=letra_tabla_jugados>$fecha</td>";
	echo "<td align=center class=letra_tabla_jugados>$tipo</td>";
	echo "<td align=center class=letra_tabla_jugados>$dificultad</td>";
	echo "<td align=center class=letra_tabla_jugados>$server</td>";
	echo "</tr>";
}
?>
    <tr height="80" valign="middle">
      <td colspan="4">Introducir resultado de la WAR con ID:
        <input name="id" type="text" id="id"></td>
      <td rowspan="100%" valign="middle"><div align="center">
        <input type="submit" value="Seleccionar" name="addresult" id="addresult">
      </div></td>
    </tr>
    <tr valign="middle">
      <td colspan="3">Rondas a favor: </td>
      <td><input name="ganadas" type="text" size="2" maxlength="2" value="0"></td>
    </tr>
    <tr valign="middle">
      <td colspan="3">Rondas en contra: </td>
      <td><input name="perdidas" type="text" size="2" maxlength="2" value="0"></td>
    </tr>
  </table>
</form>
<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>
</body>

</html>
