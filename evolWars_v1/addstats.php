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
$warid = filter_var($_GET['warid'] ?? $_POST['warid'] ?? null, FILTER_VALIDATE_INT);
if ($warid === false || $warid === null || $warid < 1) redirigir('evolwars.php');
?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<title>natural-evolUTION Team - organizador de WARS</title>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<link href="css/estilo.css" rel="stylesheet" type="text/css">
<style type="text/css">
<!--
.Estilo1 {color: #000000}
-->
</style>
</head>

<body>

<?php
include "sesion_scripts.php";
//comprobamos que accion se esta llevando a cabo
if(isset($_GET['del']))
{
	$nombre = is_string($_GET['nombre'] ?? null) ? trim($_GET['nombre']) : '';
	$deleteStats = $pdo->prepare('DELETE FROM ew_stats WHERE warid = :warid AND player = :player');
	$deleteStats->execute(['warid' => $warid, 'player' => $nombre]);
	if($deleteStats->rowCount() === 0) Info("Error al borrar las Stats");
	redirigir("addstats.php?warid=$warid");
	
}
//Comprobamos si se ha enviado el formulario. En caso afirmativo se añade el resultado.
if(isset($_POST['addstats']))
{
	$postWarId = filter_var($_POST['warid'] ?? null, FILTER_VALIDATE_INT);
	$jugador = is_string($_POST['jugador'] ?? null) ? trim($_POST['jugador']) : '';
	$frags1 = filter_var($_POST['frags'] ?? null, FILTER_VALIDATE_INT);
	$deaths1 = filter_var($_POST['deaths'] ?? null, FILTER_VALIDATE_INT);
	$frags2 = filter_var($_POST['frags2'] ?? null, FILTER_VALIDATE_INT);
	$deaths2 = filter_var($_POST['deaths2'] ?? null, FILTER_VALIDATE_INT);
	if ($postWarId !== $warid || $jugador === '' || in_array(false, [$frags1, $deaths1, $frags2, $deaths2], true)
		|| min($frags1, $deaths1, $frags2, $deaths2) < 0 || max($frags1, $deaths1, $frags2, $deaths2) > 99) {
		Info('Los datos de estadísticas no son válidos.');
		redirigir("addstats.php?warid=$warid");
	}
	$frags_t = $frags1 + $frags2;
	$deaths_t = $deaths1 + $deaths2;
	$diferencia = $frags_t-$deaths_t;
	Info("$jugador -> Frags: $frags_t || Deaths: $deaths_t || $diferencia");

	//insertamos los datos
	$insertStats = $pdo->prepare('INSERT INTO ew_stats (warid, player, frags, frags1, frags2, deaths, deaths1, deaths2, dif) VALUES (:warid, :player, :frags, :frags1, :frags2, :deaths, :deaths1, :deaths2, :dif)');
	$insertStats->execute(['warid' => $warid, 'player' => $jugador, 'frags' => $frags_t, 'frags1' => $frags1, 'frags2' => $frags2, 'deaths' => $deaths_t, 'deaths1' => $deaths1, 'deaths2' => $deaths2, 'dif' => $diferencia]);
	redirigir("addstats.php?warid=$warid");
}
//Si no ha enviado el formulario y no se dispone del ID del partido, se expulsa del script al usuario
if(!isset($warid))redirigir("evolwars.php");

//Información de la war
$warInfoStatement = $pdo->prepare('SELECT fecha, rival FROM ew_results WHERE id = :id');
$warInfoStatement->execute(['id' => $warid]);
$warInfo = $warInfoStatement->fetch();
if (!is_array($warInfo)) redirigir('evolwars.php');
$fecha = (string) $warInfo['fecha'];
$rival = (string) $warInfo['rival'];
?>
<table width="768" border="0" align="center">
  <tr bgcolor="#666666">
    <td height="20" colspan="7" bgcolor="#EDAB00" class="letra_tabla_nuevos">Jugadores introducidos  (Fecha: <?php echo $fecha ?> | Rival: <?php echo $rival ?>)</td>
  </tr>
  <tr>
    <td width="250" class="letra_tabla_jugados">JUGADOR</td>
    <td colspan="2" class="letra_tabla_jugados"><div align="center">1era PARTE </div></td>
    <td width="15" class="letra_tabla_jugados">&nbsp;</td>
    <td colspan="2" class="letra_tabla_jugados"><div align="center">2nda PARTE </div></td>
    <td width="15">&nbsp;</td>
  </tr>
  <tr>
    <td class="letra_tabla_jugados">&nbsp;</td>
    <td align="center" class="letra_tabla_jugados">FRAGS</td>
    <td align="center" class="letra_tabla_jugados">DEATHS</td>
    <td align="center" class="letra_tabla_jugados">&nbsp;</td>
    <td align="center" class="letra_tabla_jugados">FRAGS</td>
    <td align="center" class="letra_tabla_jugados">DEATHS</td>
    <td>&nbsp;</td>
  </tr><form method="post" action="addstats.php">
  <tr>
  	<td><input type="hidden" name="warid" value="<?php echo $warid; ?>">
        <select name="jugador">
          <?php
	$playerList = $pdo->query('SELECT "user", apodo FROM ew_users ORDER BY apodo')->fetchAll();
	foreach ($playerList as $playerRow) {
		$usuario = (string) $playerRow['user'];
		$apodo = (string) $playerRow['apodo'];
		echo "<option value='$usuario'>$apodo ($usuario)</option>";
	}
	?>
        </select>    </td>
    <td align="center"><input name="frags" type="text" size="2" maxlength="2" value="0" onclick="clickclear(this, '0')" onblur="clickrecall(this,'0')"></td>
    <td align="center"><input name="deaths" type="text" size="2" maxlength="2" value="0" onclick="clickclear(this, '0')" onblur="clickrecall(this,'0')">    </td>
    <td align="center">&nbsp;</td>
    <td align="center"><input name="frags2" type="text" size="2" maxlength="2" value="0" onclick="clickclear(this, '0')" onblur="clickrecall(this,'0')"></td>
    <td align="center"><input name="deaths2" type="text" size="2" maxlength="2" value="0" onclick="clickclear(this, '0')" onblur="clickrecall(this,'0')"></td>
    <td align="center">&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
  <td><input type="submit" value="Enviar" name="addstats" id="addstats">
    <input name="reset" type="reset" value="Limpiar"></td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
  </tr> </form>	
</table>
<?php
$statsStatement = $pdo->prepare('SELECT player, frags1, frags2, deaths1, deaths2, dif FROM ew_stats WHERE warid = :warid');
$statsStatement->execute(['warid' => $warid]);
$statsRows = $statsStatement->fetchAll();
if($statsRows !== [])
{ //en caso afirmativo mostramos la tabla auxiliar con los jugadores que han participado en la war
?>
<table width="768" border="0" align="center">
  <tr>
    <td colspan="7">&nbsp;</td>
  </tr>
  <tr>
    <td width="250">&nbsp;</td>
    <td colspan="2">&nbsp;</td>
    <td width="15">&nbsp;</td>
    <td colspan="2">&nbsp;</td>
    <td width="15">&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
</table>
<table width="768" border="0" align="center">
  <tr bgcolor="#3366CC">
    <td height="20" colspan="7" class="letra_tabla_jugados">Jugadores introducidos  (Fecha: <?php echo $fecha ?> | Rival: <?php echo $rival ?>)</td>
  </tr>
  <tr>
    <td width="250" class="letra_tabla_jugados">JUGADOR</td>
    <td colspan="2" class="letra_tabla_jugados"><div align="center">1era PARTE </div></td>
    <td width="15" class="letra_tabla_jugados">&nbsp;</td>
    <td colspan="2" class="letra_tabla_jugados"><div align="center">2nda PARTE </div></td>
    <td width="15">&nbsp;</td>
  </tr>
  <tr>
    <td class="letra_tabla_jugados">&nbsp;</td>
    <td align="center" class="letra_tabla_jugados">FRAGS</td>
    <td align="center" class="letra_tabla_jugados">DEATHS</td>
    <td class="letra_tabla_jugados">&nbsp;</td>
    <td align="center" class="letra_tabla_jugados">FRAGS</td>
    <td align="center" class="letra_tabla_jugados">DEATHS</td>
    <td></td>
  </tr>
<?php
foreach ($statsRows as $statsRow) {
	$jugador = (string) $statsRow['player'];
	$frags1 = (int) ($statsRow['frags1'] ?? 0);
	$frags2 = (int) ($statsRow['frags2'] ?? 0);
	$deaths1 = (int) ($statsRow['deaths1'] ?? 0);
	$deaths2 = (int) ($statsRow['deaths2'] ?? 0);
	echo "<tr title=\"Eliminar el registro del jugador: $jugador\"><td class=\"letra_tabla_jugados\">$jugador</td><td align=\"center\" class=\"letra_tabla_jugados\">$frags1</td><td align=\"center\" class=\"letra_tabla_jugados\">$deaths1</td><td>&nbsp;</td><td align=\"center\" class=\"letra_tabla_jugados\">$frags2</td><td align=\"center\" class=\"letra_tabla_jugados\">$deaths2</td>";
?>
<td><a href="addstats.php?warid=<?php echo "$warid"; ?>&nombre=<?php echo "$jugador"; ?>&del=1" class="link_nada"><img src="img/delete.gif" width="12" height="12" border="0" class="link_contraste"></a></td></tr>
<?php
} //cerramos el bucle for que nos rellena la tabla auxiliar
?>
</table>
<table width="768" border="0" align="center">
  <tr>
    <td colspan="7">&nbsp;</td>
  </tr>
  <tr>
    <td width="250">&nbsp;</td>
    <td colspan="2">&nbsp;</td>
    <td width="15">&nbsp;</td>
    <td colspan="2">&nbsp;</td>
    <td width="15">&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
</table>
<?php
} //cerramos el if que muestra o no la tabla auxiliar
include "footer_stats.php";
include "footer.php"; ?>
</body>

</html>
