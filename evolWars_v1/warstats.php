<?php
/*
EVOLWARS - EVOLSTATS
MUESTRA ESTADÍSTICAS CONTENIDAS EN EW_RESULTS Y EW_STATS DE LA BD
*/
include_once "sesion.php";
$pdo = $GLOBALS['pdo'];
@acceso();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) die("No se ha encontrado la war");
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

<table align="center">
<tr bgcolor="#003366">
<td width="50" rowspan="2" class="letra_tabla_jugados">Player</td><td colspan="2" class="letra_tabla_jugados">1era PARTE</td><td colspan="2" class="letra_tabla_jugados">2nda PARTE</td><td width="15" bgcolor="#000000" class="letra_tabla_jugados"></td><td colspan="4" class="letra_tabla_jugados">TOTALES</td></tr>
<tr bgcolor="#003366"><td width="50" class="letra_tabla_jugados">Frags</td><td width="50" class="letra_tabla_jugados">Deaths</td><td width="50" class="letra_tabla_jugados">Frags</td><td width="50" class="letra_tabla_jugados">Deaths</td><td bgcolor="#000000" class="letra_tabla_jugados"></td><td width="50" class="letra_tabla_jugados">FRAGS</td><td width="50" class="letra_tabla_jugados">DEATHS</td><td width="35" class="letra_tabla_jugados">Dif</td><td width="35" class="letra_tabla_jugados">Ratio</td></tr>
<?php
//Recojemos la info de la BD
$statsStatement = $pdo->prepare('SELECT player, frags1, frags2, frags, deaths1, deaths2, deaths, dif FROM ew_stats WHERE warid = :warid ORDER BY frags DESC');
$statsStatement->execute(['warid' => $id]);
foreach ($statsStatement->fetchAll() as $row)
{
	$p = (string) $row['player'];
	$f1 = (int) ($row['frags1'] ?? 0);
	$f2 = (int) ($row['frags2'] ?? 0);
	$ft = (int) $row['frags'];
	$d1 = (int) ($row['deaths1'] ?? 0);
	$d2 = (int) ($row['deaths2'] ?? 0);
	$dt = (int) $row['deaths'];
	$dif = (int) $row['dif'];
	if($dt == 0)$ratio = $ft;
	else $ratio = round($ft / $dt,2);
		
	echo "<tr bgcolor=\"#006699\"><td align=\"center\">$p</td><td align=\"center\">$f1</td><td align=\"center\">$d1</td><td align=\"center\">$f2</td><td align=\"center\">$d2</td><td bgcolor=\"#000000\">&nbsp;</td><td class=\"letra_tabla_roja\">$ft</td><td class=\"letra_tabla_roja\">$dt</td><td class=\"letra_tabla_roja\">$dif</td><td class=\"letra_tabla_roja\">$ratio</td></tr>";
}
?>
</table>


</body>

</html>
