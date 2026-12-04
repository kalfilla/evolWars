<?php
/*
EVOLWARS - EVOLSTATS
MUESTRA ESTADÍSTICAS CONTENIDAS EN EW_RESULTS Y EW_STATS DE LA BD
*/
include_once "sesion.php";
$pdo = $GLOBALS['pdo'];
@acceso();

if(isset($_GET['warid']))$warid = $_GET['warid'];
else if(isset($_POST['warid']))$warid = $_POST['warid'];
else die("No se ha encontrado la war");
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
<?php //Acciones de comprobacion
if(isset($_POST['eliminar']))
{
	$id_war = filter_var($warid, FILTER_VALIDATE_INT);
	if ($id_war === false || $id_war < 1) redirigir('evolstats.php');
	$pdo->beginTransaction();
	try {
		$deleteStats = $pdo->prepare('DELETE FROM ew_stats WHERE warid = :id');
		$deleteStats->execute(['id' => $id_war]);
		$deleteResult = $pdo->prepare('DELETE FROM ew_results WHERE id = :id');
		$deleteResult->execute(['id' => $id_war]);
		$resetWar = $pdo->prepare('UPDATE ew_war SET stats = 0 WHERE id = :id');
		$resetWar->execute(['id' => $id_war]);
		$pdo->commit();
	} catch (Throwable $exception) {
		$pdo->rollBack();
		throw $exception;
	}
	?>
	<script language=JavaScript>
	opener.location.reload(true);
	self.close();
	</script>
	<?php
}
if(isset($_POST['descartar']))
{ ?>
	<script language=JavaScript>
	self.close();
	</script>
<?php 
}
?>
<form method="post" action="confirm_delete.php?warid=<?php echo "$warid"; ?>">
<table align="center">
<tr bgcolor="#003366">
<td bgcolor="#000000" class="letra_tabla_jugados">&nbsp;</td>
</tr>
<tr bgcolor="#003366">
  <td height="30" class="letra_tabla_jugados">Estas seguro que deseas eliminar las stats de este partido?</td>
  </tr>
<tr bgcolor="#003366">
  <td bordercolor="#003366" bgcolor="#000000" class="letra_tabla_jugados">&nbsp;</td>
  </tr>
</table>
<table align="center">

<tr bgcolor="#003366">
  <td height="30" align="center" bgcolor="#000000" class="letra_tabla_jugados">&nbsp;</td>
  <td width="30" align="center" bgcolor="#000000" class="letra_tabla_jugados">&nbsp;</td>
  <td width="30" align="center" bgcolor="#000000" class="letra_tabla_jugados">&nbsp;</td>
</tr>
<tr bgcolor="#003366">
  <td width="100" align="center" bgcolor="#000000" class="letra_tabla_jugados"><input type="submit" value="Eliminar" name="eliminar" id="eliminar"></td>
  <td width="50" align="center" bgcolor="#000000" class="letra_tabla_jugados">&nbsp;</td>
  <td width="100" align="center" bgcolor="#000000" class="letra_tabla_jugados"><input type="submit" value="Descartar" name="descartar" id="descartar"></td>
  <input type="hidden" name="warid" value="<?php echo $warid; ?>">
  </tr>
</table>
</form>
</body>

</html>
