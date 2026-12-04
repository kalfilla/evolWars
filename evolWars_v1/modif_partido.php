<?php
/*
EVOLWARS - EVOLSTATS
MUESTRA ESTADÍSTICAS CONTENIDAS EN EW_RESULTS Y EW_STATS DE LA BD
*/
include_once "sesion.php";
$pdo = $GLOBALS['pdo'];
@acceso();

$warid = filter_var($_GET['warid'] ?? $_POST['warid'] ?? null, FILTER_VALIDATE_INT);
if ($warid === false || $warid === null || $warid < 1) die("No se ha encontrado la war");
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
include "sesion_scripts.php"; 
if(isset($_POST['update'])) 
{
	$p_fecha = is_string($_POST['fecha'] ?? null) ? trim($_POST['fecha']) : '';
	$p_squad = is_string($_POST['squad'] ?? null) ? trim($_POST['squad']) : '';
	$p_rival = is_string($_POST['rival'] ?? null) ? trim($_POST['rival']) : '';
	$p_mapa = is_string($_POST['mapa'] ?? null) ? trim($_POST['mapa']) : '';
	$p_ganadas = filter_var($_POST['ganadas'] ?? null, FILTER_VALIDATE_INT);
	$p_perdidas = filter_var($_POST['perdidas'] ?? null, FILTER_VALIDATE_INT);
	$p_arranger = is_string($_POST['arranger'] ?? null) ? trim($_POST['arranger']) : '';
	$p_uploader = is_string($_POST['uploader'] ?? null) ? trim($_POST['uploader']) : '';
	$date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $p_fecha);
	if ($date === false || $date->format('Y-m-d H:i:s') !== $p_fecha
		|| $p_ganadas === false || $p_perdidas === false || $p_ganadas < 0 || $p_perdidas < 0) {
		die('Los datos del resultado no son válidos.');
	}
	$p_resultado = $p_ganadas === $p_perdidas ? 0 : ($p_ganadas > $p_perdidas ? 1 : 2);
	$updateResult = $pdo->prepare('UPDATE ew_results SET fecha = :fecha, squad = :squad, rival = :rival, mapa = :mapa, resultado = :resultado, ganadas = :ganadas, perdidas = :perdidas, arranger = :arranger, uploader = :uploader WHERE id = :id');
	$updateResult->execute(['fecha' => $p_fecha, 'squad' => $p_squad, 'rival' => $p_rival, 'mapa' => $p_mapa, 'resultado' => $p_resultado, 'ganadas' => $p_ganadas, 'perdidas' => $p_perdidas, 'arranger' => $p_arranger, 'uploader' => $p_uploader, 'id' => $warid]);
}
?>
<table width="95%" border="0" align="center">
  <tr bgcolor="#003366">
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">ID</div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Fecha</div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Squad</div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Rival</div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos">Mapa</td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Resultado</div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">R. Ganadas </div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos">R. Perdidas </td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos">WA</td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos">Uploader</td>
  </tr>
  <?php
$nombre_user=$_SESSION['user'];
$nivel_user=$_SESSION['level'];
$equipo_user=$_SESSION['equipo'];
$resultStatement = $pdo->prepare('SELECT id, fecha, squad, rival, mapa, resultado, ganadas, perdidas, arranger, uploader FROM ew_results WHERE id = :id');
$resultStatement->execute(['id' => $warid]);
$resultRow = $resultStatement->fetch();
if (!is_array($resultRow)) die('No se encontró el resultado.');
	$id = (int) $resultRow['id'];
	$fecha = (string) $resultRow['fecha'];
	$squad = (string) $resultRow['squad'];
	$rival = (string) $resultRow['rival'];
	$mapa = (string) $resultRow['mapa'];
	$resultado = (int) $resultRow['resultado'];
	$res = $resultado;
	switch($resultado)
	{
		case 0: $resultado = "<b>EMPATADO</b>";
				break;
		case 1:	$resultado = "<b><font color=#00FF00>GANADO</font></b>";
				break;
		case 2: $resultado = "<b><font color=red>PERDIDO</font></b>";
				break;
	}
	$ganadas = (int) $resultRow['ganadas'];
	$perdidas = (int) $resultRow['perdidas'];
	$arranger = (string) $resultRow['arranger'];
	$uploader = (string) $resultRow['uploader'];
	echo "<tr bgcolor=#006699 title='Esta war tiene identificacion: $id' >";
	echo "<td align=center class=letra_tabla_jugados>$id</td>";
	echo "<td align=center class=letra_tabla_jugados><b>$fecha</b></td>";
	echo "<td align=center class=letra_tabla_jugados><b>$squad</b></td>";
	echo "<td align=center class=letra_tabla_jugados>$rival</td>";
	echo "<td align=center class=letra_tabla_jugados>$mapa</td>";
	echo "<td align=center class=letra_tabla_jugados>$resultado</td>";
	echo "<td align=center class=letra_tabla_jugados>$ganadas</td>";
	echo "<td align=center class=letra_tabla_jugados>$perdidas</td>";
	echo "<td align=center class=letra_tabla_jugados>$arranger</td>";
	echo "<td align=center class=letra_tabla_jugados>$uploader</td>";
	echo "</tr>";
?>
</table>
<table width="95%" border="0" align="center">
  <tr>
    <td height="25">&nbsp;</td>
  </tr>
  <tr>
    <td>
	<form method="post" action="modif_partido.php?warid=<?php echo "$warid"; ?>">
	<table width="193" border="0" align="left">
      <tr>
        <td width="66" align="right">Ganadas:</td>
        <td width="50"><input name="ganadas" type="text" size="2" maxlength="2" value="<?php echo "$ganadas"; ?>" onclick="clickclear(this, '<?php echo "$ganadas"; ?>')" onblur="clickrecall(this,'<?php echo "$ganadas"; ?>')"></td>
        <td width="63">&nbsp;</td>
      </tr>
      <tr>
        <td align="right">Perdidas:</td>
        <td><input name="perdidas" type="text" size="2" maxlength="2" value="<?php echo "$perdidas"; ?>" onclick="clickclear(this, '<?php echo "$perdidas"; ?>')" onblur="clickrecall(this,'<?php echo "$perdidas"; ?>')"></td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td align="right">&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td colspan="2" align="center"><input type="submit" value="Actualizar" name="update" id="update"></td><td><input type="button" value="Salir" name="salir" id="salir" onClick="refrescar()"></td>
        </tr>
		 <input type="hidden" name="id" value="<?php echo $id; ?>">
		 <input type="hidden" name="fecha" value="<?php echo $fecha; ?>">
		 <input type="hidden" name="squad" value="<?php echo $squad; ?>">
		 <input type="hidden" name="rival" value="<?php echo $rival; ?>">
		 <input type="hidden" name="mapa" value="<?php echo $mapa; ?>">
		 <input type="hidden" name="resultado" value="<?php echo $res; ?>">
		 <input type="hidden" name="arranger" value="<?php echo $arranger; ?>">
		 <?php $uploader=$_SESSION['user']; ?>
		 <input type="hidden" name="uploader" value="<?php echo $uploader; ?>">
    </table></form></td>
  </tr>
</table>
<p>&nbsp;</p>
<p>&nbsp;</p>
</body>

</html>
