<?php
include_once "sesion.php";
@acceso();
?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<title>natural-evolTION Team - organizador de WARS</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<link href="css/estilo.css" rel="stylesheet" type="text/css">
</head>

<body>

<table width="768" border="0" align="center">
<tr>
	<td colspan="2">
		<?php
		echo "Bienvenido <b>".$_SESSION['user']."</b>";
		switch($_SESSION['level'])
		{
			case 0: echo ", #Eres administrador#";
					break;
			case 1: echo ", #Eres war arranger#";
					break;
			default: break;
		}
		?>
		| <a class="link_verde2" href="logout.php">Desconectar</a>
		| <a class="link_verde2" href="members.php">evolUTION Team Roster</a>
		| <a class="link_verde2"  href="evolstats.php">evolStats</a>
	</td>
</tr>

<tr>
<td colspan="2" height="50" valign="top">
<?php
//Solicitar una WAR solo lo puede hacer un user de nivel 1 ó 0
if($_SESSION['level'] <= 1) 
{
	echo "<a class=link_verde href=addwar.php>Nueva War</a>";
	echo " | <a class=link_verde  href=delwar.php>Cancelar War</a>";
	if($_SESSION['level'] == 0)
	{
		echo " | <a class=link_verde  href=confirm.php>Confirmar War</a>";
		echo " | <a class=link_verde  href=addresult.php>Insertar resultados</a>";
		echo " | <a class=link_verde  href=adduser.php>Añadir usuario</a>";
		echo " | <a class=link_verde  href=deluser.php>Eliminar usuario</a>";
		echo " | <a class=link_verde  href=alerts.php>Añadir un aviso</a>";
	}
}
?>
</td>
</tr>
</table>


<!-- MOSTRAMOS LA TABLA DE AVISOS BREVES !-->

<table width="100%" border="0" align="center">
<tr>
<?php
//Mostramos las wars confirmadas
$q_avisos = mysql_query("select * from avisos order by fecha asc",$id_connect);

for($i=0;$i<mysql_num_rows($q_avisos);$i++)
{
	$avisoid = mysql_result($q_avisos,$i,"id");
	$usuario = mysql_result($q_avisos,$i,"user");
	$aviso = mysql_result($q_avisos,$i,"aviso");
	$fecha = mysql_result($q_avisos,$i,"fecha");
	$prioridad = mysql_result($q_avisos,$i,"prioridad");
	switch($prioridad)
	{
		case 0: $color = "#990000";
				$pmsg= "AVISO MUY IMPORTANTE";
				break;
		case 1: $color = "#CC6600";
				$pmsg= "AVISO IMPORTANTE";
				break;
		default: $color = "#003366";
				 $pmsg= "AVISO";
	}
	echo "<tr bgcolor=$color>";
	echo "<td>Enviado por $usuario | $fecha | $pmsg";
	if($_SESSION['level'] == 0) echo " | <a class=link_verde href=alerts.php?delete=$avisoid>BORRAR</a>";
	echo "</td>";
	echo "</tr>";
	echo "<tr bgcolor=#006699>";
	echo "<td>$aviso</td>";
	echo "</tr>";
}
mysql_free_result($q_avisos);
?>

</table>
<br>
<hr color="#FFFFFF" size="2">
<br>
<!-- Calculo dinamico de partidos en toda la pagina-->
<?php
		$maxim=12;
		$acum=0;
		$max_rel=0;
?>
<!-- MOSTRAMOS LAS WARS QUE NO SE HAN JUGADO AUN !-->

<table width="100%" border="0" align="center">
<tr align="center">
	<td colspan="8">
	#### Próximos encuentros #### <br> <hr>
	</td>
</tr>
<tr bgcolor="#003366">
	<td width="100">Tipo de WAR</td><td>Dificultad</td><td width="140">Fecha</td><td>Rival</td><td width="100">Server</td><td>Mapa</td><td>Comentarios</td><td>+ INFO</td>
</tr>
<?php
$fecha_actual = date("Y-m-d H:i:s");
//Mostramos las wars confirmadas
$q_wars = mysql_query("select * from war where aceptado = 1 and fecha > '$fecha_actual' order by fecha desc",$id_connect);

for($i=0;$i<mysql_num_rows($q_wars);$i++)
{
	$id = mysql_result($q_wars,$i,"id");
	$tipo = mysql_result($q_wars,$i,"tipo");
	$dificultad = mysql_result($q_wars,$i,"dificultad");
	$fecha = mysql_result($q_wars,$i,"fecha");
	$rival = mysql_result($q_wars,$i,"rival");
	$server = mysql_result($q_wars,$i,"server");
	$mapa = mysql_result($q_wars,$i,"mapa");
	$comentarios = mysql_result($q_wars,$i,"comentarios");
	
	if($tipo == 'Entreno')
	{
		echo "<tr bgcolor=#009900 title='La identificación de esta war es: $id'>";
	}
	else
	{
		echo "<tr bgcolor=#006699 title='La identificación de esta war es: $id'>";
	}
	echo "<td align=center><b>$tipo</td>";
	echo "<td align=center><b>$dificultad</td>";
	echo "<td align=center><b>$fecha</td>";
	echo "<td align=center><b>$rival</td>";
	echo "<td align=center><b>$server</td>";
	echo "<td align=center><b>$mapa</td>";
	echo "<td align=center>$comentarios</td>";
	if($tipo == 'Entreno')
	{
		echo "<td><a class=link_contraste href=war.php?war=$id>Convocatoria</a></td>";
	}
	else
	{
		echo "<td><a class=link_verde href=war.php?war=$id>Convocatoria</a></td>";
	}
	echo "</tr>";
	$acum++;
}
mysql_free_result($q_wars);
?>

</table>

<!-- MOSTRAMOS LAS WARS QUE SE HAN JUGADO !-->
<br>
<table width="100%" border="0" align="center">
<tr align="center">
	<td colspan="8">
	#### Partidos que se jugaron antes de <?php echo $fecha_actual; ?> #### <br> <hr>
	</td>
</tr>
<tr bgcolor="#333333">
	<td width="100">Tipo de WAR</td><td>Dificultad</td><td width="140">Fecha</td><td>Rival</td><td width="100">Server</td><td>Mapa</td><td>Comentarios</td><td>+INFO</td>
</tr>
<?php
 $max_rel = $maxim-$acum;
//Mostramos las wars confirmadas
$q_wars = mysql_query("select * from war where aceptado = 1 and fecha <= '$fecha_actual' order by fecha desc",$id_connect);

for($i=0;$i<maxim;$i++)
{
	$id = mysql_result($q_wars,$i,"id");
	$tipo = mysql_result($q_wars,$i,"tipo");
	$dificultad = mysql_result($q_wars,$i,"dificultad");
	$fecha = mysql_result($q_wars,$i,"fecha");
	$rival = mysql_result($q_wars,$i,"rival");
	$server = mysql_result($q_wars,$i,"server");
	$mapa = mysql_result($q_wars,$i,"mapa");
	$comentarios = mysql_result($q_wars,$i,"comentarios");
	
	echo "<tr bgcolor=#666666 title='La identificación de esta war es: $id'>";
	echo "<td align=center>$tipo</td>";
	echo "<td align=center>$dificultad</td>";
	echo "<td align=center>$fecha</td>";
	echo "<td align=center>$rival</td>";
	echo "<td align=center>$server</td>";
	echo "<td align=center>$mapa</td>";
	echo "<td align=center>$comentarios</td>";
	echo "<td><a class=link_verde href=war.php?war=$id>Convocatoria</a></td>";
	echo "</tr>";
}
mysql_free_result($q_wars);
?>

</table>
<div align="right"><a href="http://www.natural-evolution.com/evolwars/old_war.php" class="link_verde2">+ Partidos anteriores...</a></div>

<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>

</body>

</html>