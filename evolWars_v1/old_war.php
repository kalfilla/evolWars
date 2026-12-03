<?
include_once "sesion.php";
@acceso();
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

<table width="768" border="0" align="center">
<tr>
	<td colspan="2">
		<? 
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
	<?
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
<br>
<hr color="#FFFFFF" size="2">
<br>
<?
$fecha_actual = date("Y-m-d H:i:s");
?>
<!-- MOSTRAMOS LAS WARS QUE SE HAN JUGADO !-->
<br>
<table width="100%" border="0" align="center">
<tr align="center">
	<td colspan="8">
	#### Partidos que se jugaron antes de <?php echo $fecha_actual; ?> #### <br> <hr>
	</td>
</tr>
<tr bgcolor="#333333">
	<td width="100" class="letra_tabla_jugados">Tipo de WAR</td>
	<td class="letra_tabla_jugados">Dificultad</td>
	<td width="140" class="letra_tabla_jugados">Fecha</td>
	<td class="letra_tabla_jugados">Rival</td>
	<td width="100" class="letra_tabla_jugados">Server</td>
	<td class="letra_tabla_jugados">Mapa</td>
	<td class="letra_tabla_jugados">Comentarios</td>
	<td class="letra_tabla_jugados">+INFO</td>
</tr>

<?
if(!isset($_GET['from']))$from = 0;
else $from = $_GET['from'];

$q_wars = mysql_query("select * from ew_war where aceptado = 1 and fecha <= '$fecha_actual' order by fecha desc limit $from,15",$id_connect);

for($i=$max_rel;$i<mysql_num_rows($q_wars);$i++)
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
<div align="right"><a href="http://www.natural-evolution.com/evolwars/old_war.php?from=<?php echo $from+15; ?>" class="link_verde2">[Mostrar más partidos jugados]</a></div>

<? include "footer_inicial.php"; ?>
<? include "footer.php"; ?>

</body>
</html>
