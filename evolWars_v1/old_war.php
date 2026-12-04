<?php
include_once "sesion.php";
$pdo = $GLOBALS['pdo'];
@acceso();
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
<br>
<hr color="#FFFFFF" size="2">
<br>
<?php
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

<?php
$from = filter_var($_GET['from'] ?? 0, FILTER_VALIDATE_INT);
$from = $from === false ? 0 : max(0, $from);
$warStatement = $pdo->prepare('SELECT * FROM ew_war WHERE aceptado = 1 AND fecha <= :fecha ORDER BY fecha DESC LIMIT 15 OFFSET :offset');
$warStatement->bindValue(':fecha', $fecha_actual, PDO::PARAM_STR);
$warStatement->bindValue(':offset', $from, PDO::PARAM_INT);
$warStatement->execute();
foreach ($warStatement->fetchAll() as $row) {
	$id = (int) $row['id'];
	$tipo = (string) $row['tipo'];
	$dificultad = (string) $row['dificultad'];
	$fecha = (string) $row['fecha'];
	$rival = (string) $row['rival'];
	$server = (string) $row['server'];
	$mapa = (string) $row['mapa'];
	$comentarios = (string) $row['comentarios'];
	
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
?>

</table>
<div align="right"><a href="old_war.php?from=<?php echo $from+15; ?>" class="link_verde2">[Mostrar más partidos jugados]</a></div>

<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>

</body>
</html>
