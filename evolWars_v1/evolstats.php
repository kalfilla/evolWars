<?php
/*
EVOLWARS - EVOLSTATS
MUESTRA ESTADÍSTICAS CONTENIDAS EN EW_RESULTS Y EW_STATS DE LA BD
*/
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
$totals = $pdo->query('SELECT
    (SELECT COUNT(*) FROM ew_users) AS players,
    COUNT(*) AS matches,
    COUNT(*) FILTER (WHERE resultado = 1) AS won,
    COUNT(*) FILTER (WHERE resultado = 0) AS drew,
    COUNT(*) FILTER (WHERE resultado = 2) AS lost,
    COALESCE(SUM(ganadas), 0) AS rounds_won,
    COALESCE(SUM(perdidas), 0) AS rounds_lost
    FROM ew_results')->fetch();
$roundsPlayed = (int) $totals['rounds_won'] + (int) $totals['rounds_lost'];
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
<?php include "sesion_scripts.php"; ?>
<table align="center" cellspacing="12">
<tr>
<td valign="top">
	<table bgcolor="#000033" border="0">
	<th bgcolor="#003366" colspan="2">TOTALES</th>
	<tr bgcolor=#006699>
		<td>PLAYERS: </td><td align="right" bgcolor="#006699"><?php echo (int) $totals['players']; ?>
	</tr>
	<tr bgcolor=#006699>
		<td>WARS PLAYED: </td><td align="right" bgcolor="#006699"><?php echo (int) $totals['matches']; ?>
	</tr>
	<tr bgcolor=#006699>
		<td>WARS WON: </td><td align="right" bgcolor="#006699"><?php echo (int) $totals['won']; ?>
	</tr>
	<tr bgcolor=#006699>
		<td>WARS DREW: </td><td align="right" bgcolor="#006699"><?php echo (int) $totals['drew']; ?>
	</tr>
	<tr bgcolor=#006699>
		<td>WARS LOST: </td><td align="right" bgcolor="#006699"><?php echo (int) $totals['lost']; ?>
	</tr>
	<tr bgcolor=#006699>
	<td>ROUNDS PLAYED: </td><td align="right" bgcolor="#006699"><?php echo $roundsPlayed; ?>
	</tr>
	<tr bgcolor=#006699>
		<td>WON ROUNDS: </td><td align="right" bgcolor="#006699">
		<?php
			echo (int) $totals['rounds_won'];
		?>
	</tr>
	<tr bgcolor=#006699>
		<td>WON ROUNDS (%): </td><td align="right" bgcolor="#006699">
		<?php
			echo $roundsPlayed === 0 ? '0' : round((int) $totals['rounds_won'] / $roundsPlayed * 100, 2);
		?>
	</tr>
	<tr bgcolor=#006699>
		<td>LOST ROUNDS: </td><td align="right" bgcolor="#006699">
		<?php
			echo (int) $totals['rounds_lost'];
		?>
	</tr>
	<tr bgcolor=#006699>
		<td>LOST ROUNDS (%): </td><td align="right" bgcolor="#006699">
		<?php
			echo $roundsPlayed === 0 ? '0' : round((int) $totals['rounds_lost'] / $roundsPlayed * 100, 2);
		?>
	</tr>
	<tr bgcolor=#006699>
		<td>ROUNDS WIN/LOOSE DIFF: </td><td align="right" bgcolor="#006699"><?php echo (int) $totals['rounds_won'] - (int) $totals['rounds_lost']; ?>
	</tr>
	</table>
</td>
<td valign="top">
	<table border="0">
	<th bgcolor="#003366" colspan="6">RANKING</th>
	<tr bgcolor="#003366"><td>POS</td><td>PLAYER</td><td>FRAGS</td><td>DEATHS</td><td>DIFF</td><td>RATIO</td></tr>
	<?php 
	$maxfpd = 0; //El que mas Frags por Death tenga
	$maxfpdname = "Sin Ganador";
	$minfpd = 100; //El que menos Frags por Death tenga
	$minfpdname = "Sin Ganador";
	$maxdeaths = 0; //El que más Death sufre
	$maxdeathsname = "Sin Ganador";
	$maxfrags = 0; //El que más Frags consigue
	$maxfragsname = "Sin Ganador";
	$ranking = $pdo->query('SELECT player, SUM(frags) AS frags, SUM(deaths) AS deaths, SUM(dif) AS dif FROM ew_stats GROUP BY player ORDER BY frags DESC')->fetchAll();
	foreach ($ranking as $i => $row)
	{
		$player = (string) $row['player'];
		$frags = (int) $row['frags'];
		$deaths = (int) $row['deaths'];
		$fpd = ($deaths == 0 ? $frags : round($frags / $deaths,2));
		if($frags > $maxfrags) //Mas Deaths
		{
			$maxfrags = $frags;
			$maxfragsname = strtoupper($player);
		}
		if($deaths > $maxdeaths) //Mas Deaths
		{
			$maxdeaths = $deaths;
			$maxdeathsname = strtoupper($player);
		}
		if($fpd > $maxfpd) //Mas KD ratio
		{
			$maxfpd = $fpd;
			$maxfpdname = strtoupper($player);
		}
		if($fpd < $minfpd) //Menos KD ratio
		{
			$minfpd = $fpd;
			$minfpdname = strtoupper($player);
		}
		$dif = (int) $row['dif'];
		echo "<tr bgcolor=#006699>
		<td>".($i+1)."</td><td>$player</td><td>$frags</td><td>$deaths</td><td>$dif</td><td>$fpd</td>
		</tr>";
	}
	
	?>
	</table>
</td>
<!--TROFEOS !-->
<td valign="top">
    <table border="0">
	<th bgcolor="#003366">FIRST</th>
	<tr bgcolor="#006699"><td align="center"><img title="MAGICO" alt="WINNER AWARD" src="img/estrella.jpg"></td></tr>
	<tr bgcolor="#006699"><td><?php echo "$maxfragsname ($maxfrags)"; ?></td></tr>
	</table>
    <table border="0">
	<th bgcolor="#003366">MAX K/D</th>
	<tr bgcolor="#006699"><td align="center"><img title="PROCTOLOGO" alt="PROCTOLOGO AWARD" src="img/guante.jpg"></td></tr>
	<tr bgcolor="#006699"><td><?php echo "$maxfpdname ($maxfpd)"; ?></td></tr>
	</table>
</td>

<td valign="top">
	<table border="0">
	<th bgcolor="#003366">KENNY</th>
	<tr bgcolor="#006699"><td align="center"><img title="KENNY" alt="PKENNY AWARD" src="img/kenny.png"></td></tr>
	<tr bgcolor="#006699"><td><?php echo "$maxdeathsname ($maxdeaths)"; ?></td></tr>
	</table>
    <table border="0">
	<th bgcolor="#003366">MIN K/D</th>
	<tr bgcolor="#006699"><td align="center"><img title="PARALITICO" alt="MENOS K/D" src="img/silla.jpg"></td></tr>
	<tr bgcolor="#006699"><td><?php echo "$minfpdname ($minfpd)"; ?></td></tr>
	</table>
</td>
</tr>
</table>

<!-- LISTADO DE WARS JUGADAS !-->
<table width="70%" align="center">
<tr bgcolor="#003366">
	<td align="center">FECHA</td>
	<td align="center">SQUAD</td>
	<td align="center">RIVAL</td><td align="center">MAPA</td><td align="center">RESULTADO</td><td align="center">PLAYERS</td>
<?php //mostraremos las opciones en funcion del nivel del usuario, estas permitiran editar jugadores y partidos
$nivel_user=$_SESSION['level'];
if($nivel_user <= 2)echo "<td align=\"center\">Opciones</td>";
else echo "<td align=\"center\" bgcolor=\"#000000\"></td>";
?>
</tr>
<?php
//Recojemos la info de la BD
$results = $pdo->query('SELECT id, fecha, squad, rival, mapa, resultado, ganadas, perdidas FROM ew_results ORDER BY fecha DESC')->fetchAll();
foreach ($results as $row)
{
	$id = (int) $row['id'];
	$f = (string) $row['fecha'];
	$s = (string) $row['squad'];
	$r = (string) $row['rival'];
	$m = (string) $row['mapa'];
	$g = (int) $row['ganadas'];
	$p = (int) $row['perdidas'];
	$res = (int) $row['resultado'];
	switch($res)
	{
		case 0: $res = "<b>EMPATADO</b>";
				break;
		case 1:	$res = "<b><font color=#00FF00>GANADO</font></b>";
				break;
		case 2: $res = "<b><font color=red>PERDIDO</font></b>";
				break;
	}
?>
<tr bgcolor=#006699><td height="12" align="center"><?php echo "$f"; ?></td><td align="center"><?php echo "$s"; ?></td><td align="center"><?php echo "$r"; ?></td><td align="center"><?php echo "$m"; ?></td><td align="center"><?php echo "$res ($g-$p)"; ?></td>
	<td align="center"><a style='cursor:pointer' class='link_verde2' onclick=window.open('warstats.php?id=<?php echo "$id"; ?>','morestat','height=200,width=400')>Ver</a></td>
	<?php //introducimos un breve codigo para saber si mostrar o no las opciones
	if($nivel_user <= 2)
	{ ?>	
	<td align="center">
	<a style='cursor:pointer' href="addstats.php?warid=<?php echo "$id"; ?>" class="link_nada"><img title="Editar los frags del partido" alt="Editar los frags del partido" src="img/edit.gif" width="13" height="13" border="0" class="link_contraste"></a>
	<a href="#"><img src="img/edit_x.gif" alt="Editar el partido" width="13" height="13" border="0" class="link_contraste" title="Editar el resultado del partido" onClick="<?php ventana("modif_partido.php?warid=$id","Algo","765","200"); ?>"></a>
	<a href="#"><img src="img/del_stats.png" alt="Editar el partido" width="13" height="13" border="0" class="link_contraste" title="Editar el partido" onClick="<?php ventana("confirm_delete.php?warid=$id","Algo","230","144"); ?>"></a></td>
</tr>
	<?php
	} //cerramos el if en caso de q este sea positivo y abriremos el else
	else
	{
	echo "<td bgcolor=\"#000000\"></td></tr>";
	}
} //cerramos el bucle for anterior
?>
</table>


<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>

</body>

</html>
