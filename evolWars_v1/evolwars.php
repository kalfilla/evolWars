<?
include "sesion.php";
if (($_COOKIE['evol_N'] && $_COOKIE['evol_P']) != FALSE) 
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
				$_SESSION['nick']=$row['apodo'];
				$_SESSION['acceso'] = TRUE;
			}
	}

}
$result = mysql_query("select * from ew_users"); //generamos la cookie nuevamente en el navegador v 1.6
$num_results = mysql_num_rows($result);
for ($i=0; $i <$num_results; $i++)
{
	$row = mysql_fetch_array($result);
	if($_SESSION['user'] == $row['user'])
	{	
		$cookiepassword = $row['pass'];
	}
}
$cookienombre = $_SESSION['user'];
//Guardamos las Cookies en el cliente (v 1.6b)
setcookie("evol_N",$cookienombre,time()+60*60*24*30);
setcookie("evol_P",$cookiepassword,time()+60*60*24*30);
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
		echo "Bienvenido <a class=\"link_verde2\" href=\"cuenta.php\"><b>".$_SESSION['nick']."</b></a>";
		switch($_SESSION['level'])
		{
			case 0: echo ", #Eres Super-Admin#";
					break;
			case 1: echo ", #Eres Administrador#";
					break;
			case 2: echo ", #Eres War Arranger#";
					break;
			default: echo ", #Eres Miembro#"; 
					break;
		}
		?>
		| <a class="link_verde2" href="logout.php">Desconectar</a>
		| <a class="link_verde2" href="members.php">evolUTION Team Roster</a>
		| <a class="link_verde2"  href="evolstats.php">evolStats</a>
		| <a class="link_verde2"  href="http://www.natural-evolution.com/foros"><strong>FOROS</strong></a>
	</td>
</tr>

<tr>
<td colspan="2" height="50" valign="top">
<?
if($_SESSION['level'] <= 2) 
{
	echo "<a class=link_verde href=addwar.php>Nueva War</a>";
	echo " | <a class=link_verde  href=confirm.php>Confirmar War</a>";
	echo " | <a class=link_verde  href=delwar.php>Cancelar War</a>";
	echo " | <a class=link_verde  href=addresult.php>Insertar resultados</a>";
	if($_SESSION['level'] == 1 || $_SESSION['level'] == 0)
	{
		
		echo " | <a class=link_verde  href=adduser.php>Añadir usuario</a>";
		echo " | <a class=link_verde  href=deluser.php>Eliminar usuario</a>";
		echo " | <a class=link_verde  href=alerts.php>Añadir un aviso</a>";
	}
}
if($_SESSION['level'] == 3)
{
	echo " <a class=link_verde  href=addresult.php>Insertar resultados</a>";
}
?>
</td>
</tr>
</table>


<!-- MOSTRAMOS LA TABLA DE AVISOS BREVES !-->

<table width="100%" border="0" align="center">
<tr>
<?
//Mostramos las wars confirmadas
$q_avisos = mysql_query("select * from ew_avisos order by prioridad asc,fecha desc",$id_connect);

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
	if($_SESSION['level'] <= 1) echo " | <a class=link_verde href=alerts.php?delete=$avisoid>BORRAR</a>";
	echo "</td>";
	echo "</tr>";
	echo "<tr bgcolor=#006699>";
	echo "<td>$aviso</td>";
	echo "</tr>";
}
mysql_free_result($q_avisos);
?>

</table>
<hr color="#FFFFFF" size="2">
<br>
<!-- Calculo dinamico de partidos en toda la pagina-->
<?
		$maxim=12;
		$acum=0;
		$max_rel=0;
?>
<!-- MOSTRAMOS LAS WARS QUE NO SE HAN JUGADO AUN !-->
<table width="100%" border="0" align="center">
<tr align="center">
	<td colspan="100%">
	#### Próximos encuentros #### <br> <hr>
	</td>
</tr>
<tr bgcolor="#EDAB00">
	<td width="100" class="letra_tabla_nuevos">Tipo de WAR</td>
	<td width="95"class="letra_tabla_nuevos">Dificultad</td>
	<td width="190" class="letra_tabla_nuevos">Fecha</td>
	<td width="100"class="letra_tabla_nuevos">Rival</td>
	<td width="130" class="letra_tabla_nuevos">Server</td>
	<td width="75"class="letra_tabla_nuevos">Mapa</td>
	<td width="75"class="letra_tabla_nuevos">Equipo</td>
	<td width="455"class="letra_tabla_nuevos">Comentarios</td>
	<td width="120"class="letra_tabla_nuevos">+ INFO</td>
</tr>

<?
$fecha_actual = date("Y-m-d H:i:s");
//Establecemos unos valores a la hora de hacer las querys, nos ara las selec en base al nivel del usuario 0, o sino en base al euipo que pertenece
$nivel=$_SESSION['level'];
$usuario=$_SESSION['user'];
$equipo_user=$_SESSION['equipo'];
if($nivel == 0)
{
	$q_wars = mysql_query("select * from ew_war where aceptado = 1 and fecha > '$fecha_actual' order by equipo,fecha desc",$id_connect);
}
if($nivel >= 1)
{
	$q_wars = mysql_query("select * from ew_war where aceptado = 1 and fecha > '$fecha_actual' and equipo = '$equipo_user' order by fecha desc",$id_connect);
}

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
	$equipo = mysql_result($q_wars,$i,"equipo");
	
	if($equipo == 'A' || $equipo == 'a' || $equipo == 'A-teAm') //Introducir los valores condicionales para los diferentes squads
	{
		if($tipo == 'Entreno')
		{ 
			echo "<tr bgcolor=#0e8a01 title='La identificación de esta war es: $id'>"; //Pinta verde entreno
		}
		else
		{
			echo "<tr bgcolor=#a31616 title='La identificación de esta war es: $id'>"; //Pinta Rojo
		}
	}
	if($equipo == 'B' || $equipo == 'b' || $equipo == 'B.BoyZ') //Introducir los valores condicionales para los diferentes squads
	{
		if($tipo == 'Entreno')
		{ 
			echo "<tr bgcolor=#0e8a01 title='La identificación de esta war es: $id'>"; //Pinta verde entreno
		}
		else
		{
			echo "<tr bgcolor=#041c72 title='La identificación de esta war es: $id'>"; //Pinta Azul Fuerte
		}
	}
	if($equipo == 'DOD' || $equipo == 'dod') //Introducir los valores condicionales para los diferentes squads
	{
		if($tipo == 'Entreno')
		{ 
			echo "<tr bgcolor=#0e8a01 title='La identificación de esta war es: $id'>"; //Pinta verde entreno
		}
		else
		{
			echo "<tr bgcolor=#000000 title='La identificación de esta war es: $id'>"; //Pinta Rojo
		}
	}
	echo "<td align=center><b>$tipo</td>";
	echo "<td align=center><b>$dificultad</td>";
	echo "<td align=center><b>$fecha</td>";
	echo "<td align=center><b>$rival</td>";
	echo "<td align=center><b>$server</td>";
	echo "<td align=center><b>$mapa</td>";
	echo "<td align=center><b>$equipo</td>";
	echo "<td align=center>$comentarios</td>";
	echo "<td align=center><a class=link_verde href=war.php?war=$id>Convocatoria</a></td>";
	echo "</tr>";
	$acum++;
}
mysql_free_result($q_wars);
?>

</table>

<div align="right">
<a href="http://www.natural-evolution.com/evolwars/old_war.php" class="link_verde2">[Mostrar los partidos jugados]</a>
</div>
<table align="center" width="125" height="125" border="0" cellpadding="0" cellspacing="0">
	<tr>
		<td colspan="5">
			<img src="img/pollito_01.png" width="125" height="11" alt=""></td>
	</tr>
	<tr>
		<td rowspan="4">
			<img src="img/pollito_02.png" width="10" height="114" alt=""></td>
		<td colspan="3">
			<img src="img/pollito_03.png" width="105" height="9" alt=""></td>
		<td rowspan="4">
			<img src="img/pollito_04.png" width="10" height="114" alt=""></td>
	</tr>
	<tr>
		<td rowspan="2">
			<img src="img/pollito_05.png" width="10" height="94" alt=""></td>
		<td>
			<img src="img/pollo.gif" width="85" height="85" alt=""></td>
		<td rowspan="2">
			<img src="img/pollito_07.png" width="10" height="94" alt=""></td>
	</tr>
	<tr>
		<td>
			<img src="img/pollito_08.png" width="85" height="9" alt=""></td>
	</tr>
	<tr>
		<td colspan="3">
			<img src="img/pollito_09.png" width="105" height="11" alt=""></td>
	</tr>
</table>
<? include "footer_inicial.php"; ?>
<? include "footer.php"; ?>

</body>

</html>