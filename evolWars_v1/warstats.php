<?php
/*
EVOLWARS - EVOLSTATS
MUESTRA ESTADÍSTICAS CONTENIDAS EN EW_RESULTS Y EW_STATS DE LA BD
*/
include_once "sesion.php";
@acceso();

if(isset($_GET['id']))$id = $_GET['id'];
else die("No se ha encontrado la war");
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

<table align="center">
<tr bgcolor="#003366">
<td width="50" rowspan="2" class="letra_tabla_jugados">Player</td><td colspan="2" class="letra_tabla_jugados">1era PARTE</td><td colspan="2" class="letra_tabla_jugados">2nda PARTE</td><td width="15" bgcolor="#000000" class="letra_tabla_jugados"></td><td colspan="4" class="letra_tabla_jugados">TOTALES</td></tr>
<tr bgcolor="#003366"><td width="50" class="letra_tabla_jugados">Frags</td><td width="50" class="letra_tabla_jugados">Deaths</td><td width="50" class="letra_tabla_jugados">Frags</td><td width="50" class="letra_tabla_jugados">Deaths</td><td bgcolor="#000000" class="letra_tabla_jugados"></td><td width="50" class="letra_tabla_jugados">FRAGS</td><td width="50" class="letra_tabla_jugados">DEATHS</td><td width="35" class="letra_tabla_jugados">Dif</td><td width="35" class="letra_tabla_jugados">Ratio</td></tr>
<?php
//Recojemos la info de la BD
$q = mysql_query("select * from `ew_stats` where `warid` = '$id' order by `frags` desc",$id_connect);
if(!$q) die('Invalid query: ' . mysql_error($id_connect));
for($i=0;$i<mysql_num_rows($q);$i++)
{
	$p = mysql_result($q,$i,"player");
	$f1 = mysql_result($q,$i,"frags1");
	$f2 = mysql_result($q,$i,"frags2");
	$ft = mysql_result($q,$i,"frags");
	$d1 = mysql_result($q,$i,"deaths1");
	$d2 = mysql_result($q,$i,"deaths2");
	$dt = mysql_result($q,$i,"deaths");
	$dif = mysql_result($q,$i,"dif");
	if($dt == 0)$ratio = $ft;
	else $ratio = round($ft / $dt,2);
		
	echo "<tr bgcolor=\"#006699\"><td align=\"center\">$p</td><td align=\"center\">$f1</td><td align=\"center\">$d1</td><td align=\"center\">$f2</td><td align=\"center\">$d2</td><td bgcolor=\"#000000\">&nbsp;</td><td class=\"letra_tabla_roja\">$ft</td><td class=\"letra_tabla_roja\">$dt</td><td class=\"letra_tabla_roja\">$dif</td><td class=\"letra_tabla_roja\">$ratio</td></tr>";
}
?>
</table>


</body>

</html>