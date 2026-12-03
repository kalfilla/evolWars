<?php
/*
EVOLWARS - EVOLSTATS
MUESTRA ESTADÍSTICAS CONTENIDAS EN EW_RESULTS Y EW_STATS DE LA BD
*/
include_once "sesion.php";
if ((!empty($_COOKIE['evol_N']) && !empty($_COOKIE['evol_P'])) != FALSE)
{//volvemos a coger la cookie que el navegador tiene generado en el usuario, si el usuario no tiene cookies pasa directamente esta parte y se le genera una nueva.
	$query = "select * from ew_users";
	$result = mysql_query($query);
	$num_results = mysql_num_rows($result);
	for ($i=0; $i <$num_results; $i++)
	{
		$row = mysql_fetch_array($result);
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
//Retorna el numero de jugadores que están participando en las STATS
function getTotalPlayers($id_connect){
	$q = mysql_query("select count(`user`) as total from `ew_users`",$id_connect);
	return (mysql_result($q,0,"total"));
}
//Retorna el numero de partidos jugados
function getTotalMatches($id_connect){
	$q = mysql_query("select count(`id`) as total from `ew_results`",$id_connect);
	return (mysql_result($q,0,"total"));
}
//Retorna el numero de partidos ganados
function getTotalWon($id_connect){
	$q = mysql_query("select count(`id`) as total from `ew_results` where resultado = 1",$id_connect);
	return (mysql_result($q,0,"total"));
}
//Retorna el numero de partidos empatados
function getTotalDrew($id_connect){
	$q = mysql_query("select count(`id`) as total from `ew_results` where resultado = 0",$id_connect);
	return (mysql_result($q,0,"total"));
}
//Retorna el numero de partidos perdidos
function getTotalLost($id_connect){
	$q = mysql_query("select count(`id`) as total from `ew_results` where resultado = 2",$id_connect);
	return (mysql_result($q,0,"total"));
}
//Retorna el total de rondas ganadas
function getTotalWonRounds($id_connect){
	$q = mysql_query("select sum(`ganadas`) as total from `ew_results`",$id_connect);
	return (mysql_result($q,0,"total"));
}
//Retorna el total de rondas perdidas
function getTotalLostRounds($id_connect){
	$q = mysql_query("select sum(`perdidas`) as total from `ew_results`",$id_connect);
	return (mysql_result($q,0,"total"));
}
//Retorna el numero de rondas jugadas
function getTotalRounds($id_connect){
	return (getTotalWonRounds($id_connect)+getTotalLostRounds($id_connect));
}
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
<?php include "sesion_scripts.php"; ?>
<table align="center" cellspacing="12">
<tr>
<td valign="top">
	<table bgcolor="#000033" border="0">
	<th bgcolor="#003366" colspan="2">TOTALES</th>
	<tr bgcolor=#006699>
		<td>PLAYERS: </td><td align="right" bgcolor="#006699"><?php echo getTotalPlayers($id_connect); ?>
	</tr>
	<tr bgcolor=#006699>
		<td>WARS PLAYED: </td><td align="right" bgcolor="#006699"><?php echo getTotalMatches($id_connect); ?>
	</tr>
	<tr bgcolor=#006699>
		<td>WARS WON: </td><td align="right" bgcolor="#006699"><?php echo getTotalWon($id_connect); ?>
	</tr>
	<tr bgcolor=#006699>
		<td>WARS DREW: </td><td align="right" bgcolor="#006699"><?php echo getTotalDrew($id_connect); ?>
	</tr>
	<tr bgcolor=#006699>
		<td>WARS LOST: </td><td align="right" bgcolor="#006699"><?php echo getTotalLost($id_connect); ?>
	</tr>
	<tr bgcolor=#006699>
	<td>ROUNDS PLAYED: </td><td align="right" bgcolor="#006699"><?php echo getTotalRounds($id_connect); ?>
	</tr>
	<tr bgcolor=#006699>
		<td>WON ROUNDS: </td><td align="right" bgcolor="#006699">
		<?php
			if(getTotalWonRounds($id_connect) == '0') echo "0";
			else echo getTotalWonRounds($id_connect);
		?>
	</tr>
	<tr bgcolor=#006699>
		<td>WON ROUNDS (%): </td><td align="right" bgcolor="#006699">
		<?php
			if(getTotalRounds($id_connect) == '0') echo "0";
			else echo (round(getTotalWonRounds($id_connect)/getTotalRounds($id_connect)*100,2));
		?>
	</tr>
	<tr bgcolor=#006699>
		<td>LOST ROUNDS: </td><td align="right" bgcolor="#006699">
		<?php
			if(getTotalLostRounds($id_connect) == '0') echo "0";
			else echo getTotalLostRounds($id_connect);
		?>
	</tr>
	<tr bgcolor=#006699>
		<td>LOST ROUNDS (%): </td><td align="right" bgcolor="#006699">
		<?php
			if(getTotalRounds($id_connect) == '0') echo "0";
			else echo (round(getTotalLostRounds($id_connect)/getTotalRounds($id_connect)*100,2));
		?>
	</tr>
	<tr bgcolor=#006699>
		<td>ROUNDS WIN/LOOSE DIFF: </td><td align="right" bgcolor="#006699"><?php echo (getTotalWonRounds($id_connect)-getTotalLostRounds($id_connect)); ?>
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
	$q = mysql_query("select player,sum(`frags`) as frags, sum(`deaths`) as deaths, sum(`dif`) as dif from `ew_stats` group by `player` order by `frags` desc",$id_connect);
	for($i=0;$i<mysql_num_rows($q);$i++)
	{
		$player = mysql_result($q,$i,"player");
		$frags = mysql_result($q,$i,"frags");
		$deaths = mysql_result($q,$i,"deaths");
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
		$dif = mysql_result($q,$i,"dif");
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
$q = mysql_query("select id,fecha,squad,rival,mapa,resultado,ganadas,perdidas from `ew_results` order by fecha desc",$id_connect);
for($i=0;$i<mysql_num_rows($q);$i++)
{
	$id = mysql_result($q,$i,"id");
	$f = mysql_result($q,$i,"fecha");
	$s = mysql_result($q,$i,"squad");
	$r = mysql_result($q,$i,"rival");
	$m = mysql_result($q,$i,"mapa");
	$g = mysql_result($q,$i,"ganadas");
	$p = mysql_result($q,$i,"perdidas");
	$res = mysql_result($q,$i,"resultado");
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