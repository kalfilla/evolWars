<?php
include_once "sesion.php";
@acceso();
//Solo usuarios de nivel igual a 0 pueden confirmar una war
if($_SESSION['level'] != 0)redirigir("index.php");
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

<?php
if(isset($_POST['confirm']))
{
	if(isset($_POST['id']))$id = $_POST['id'];
	//Se confirma la war
	$q_confirm = mysql_query("update war set aceptado=1 where id=$id",$id_connect);
	if(mysql_affected_rows($id_connect) != 0) 
	{
		Info("War/Entreno Confirmado correctamente. Gracias.");
		//Se envia un email de información a todos los miembros del clan
		$q_mailing = mysql_query("select email from users where email is not null",$id_connect);
		$q_warinfo = mysql_query("select tipo,fecha,rival,server,mapa,comentarios from war where id = $id",$id_connect);
		$tipo = mysql_result($q_warinfo,0,"tipo");
		$fecha = mysql_result($q_warinfo,0,"fecha");
		$rival = mysql_result($q_warinfo,0,"rival");
		$server = mysql_result($q_warinfo,0,"server");
		$mapa = mysql_result($q_warinfo,0,"mapa");
		$comen = mysql_result($q_warinfo,0,"comentarios");
		$asunto = "evolWARS AUTOMENSAJE - NUEVO PARTIDO/ENTRENO AÑADIDO";
		$mensaje  ="<html>
<head>
<title>mail_form</title>
<meta http-equiv=Content-Type content=text/html; charset=iso-8859-1>
</head>
<body bgcolor=#FFFFFF leftmargin=0 topmargin=0 marginwidth=0 marginheight=0>
<table align=center id=Tabla_01 width=500 height=491 border=0 cellpadding=0 cellspacing=0>
	<tr>
		<td colspan=7>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/mail_form_01.png width=500 height=8 alt=></td>
	</tr>
	<tr>
		<td rowspan=12>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/mail_form_02.png width=12 height=482 alt=></td>
		<td colspan=5>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/Cabecera.png width=477 height=143 alt=></td>
		<td rowspan=12>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/mail_form_04.png width=11 height=482 alt=></td>
	</tr>
	<tr>
		<td rowspan=9>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/sec_izquierda.png width=71 height=279 alt=></td>
		<td colspan=3>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/sec_central_esp.png width=334 height=20 alt=></td>
		<td rowspan=9>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/sec_derecha.png width=72 height=279 alt=></td>
	</tr>
	<tr>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/tipo_war.png width=129 height=21 alt=></td>
		<td width=205 height=21 colspan=2 bgcolor=#000000><font color=#FFFFFF><strong>".$tipo."</strong></font></td>
	</tr>
	<tr>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/adversario.png width=129 height=21 alt=></td>
		<td width=205 height=21 colspan=2 bgcolor=#000000><font color=#FFFFFF><strong>".$rival."</strong></font></td>
	</tr>
	<tr>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/fecha_hora.png width=129 height=21 alt=></td>
		<td width=205 height=21 colspan=2 bgcolor=#000000><font color=#FFFFFF><strong>".$fecha."</strong></font></td>
	</tr>
	<tr>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/Mapas.png width=129 height=21 alt=></td>
		<td width=205 height=21 colspan=2 bgcolor=#000000><font color=#FFFFFF><strong>".$server."</strong></font></td>
	</tr>
	<tr>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/IP.png width=129 height=21 alt=></td>
		<td width=205 height=21 colspan=2 bgcolor=#000000><font color=#FFFFFF><strong>".$mapa."</strong></font></td>
	</tr>
	<tr>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/Comentarios.png width=129 height=21 alt=></td>
		<td width=205 height=103 colspan=2 rowspan=2 valign=top bgcolor=#000000><font color=#FFFFFF><strong>".$comen."</strong></font></td>
	</tr>
	<tr>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/suppaman.png width=129 height=82 alt=></td>
	</tr>
	<tr>
		<td colspan=3>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/sec_central_link.png width=334 height=51 alt=></td>
	</tr>
	<tr>
		<td colspan=3>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/lemo.png width=239 height=51 alt=></td>
		<td colspan=2>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/staff.png width=238 height=51 alt=></td>
	</tr>
	<tr>
		<td colspan=5>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/mail_form_24.png width=477 height=9 alt=></td>
	</tr>
	<tr>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/espacio.gif width=12 height=1 alt=></td>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/espacio.gif width=71 height=1 alt=></td>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/espacio.gif width=129 height=1 alt=></td>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/espacio.gif width=39 height=1 alt=></td>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/espacio.gif width=166 height=1 alt=></td>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/espacio.gif width=72 height=1 alt=></td>
		<td>
			<img src=http://www.natural-evolution.com/evolwars/mail_form/espacio.gif width=11 height=1 alt=></td>
	</tr>
</table>
</body>
</html>";
		$cabeceras = 'From: evolWARS@natural-evolution.com';
		for($i=0;$i<mysql_num_rows($q_mailing);$i++)
		{
			$para = mysql_result($q_mailing,$i,"email");
			if(valida_mail($para) == true)$mail_send = mail($para,$asunto,$mensaje,$cabeceras);
		}
	}
	else Info("Error al confirmar la War");
	redirigir("evolwars.php");
}
?>

<form method="post" action="confirm.php">

<table width="100%" border="0" align="center">

<tr bgcolor="#003366">
	<td><div align="center">ID</div></td><td><div align="center">Tipo de War</div></td><td><div align="center">Dificultad</div></td><td><div align="center">Fecha</div></td><td><div align="center">Rival</div></td><td><div align="center">Server</div></td><td><div align="center">Comentarios</div></td>
</tr>

<?php
$q_wars = mysql_query("select * from war where aceptado = 0 and fecha >= now() order by fecha desc",$id_connect);
for($i=0;$i<mysql_num_rows($q_wars);$i++)
{
	$id = mysql_result($q_wars,$i,"id");
	$tipo = mysql_result($q_wars,$i,"tipo");
	$dificultad = mysql_result($q_wars,$i,"dificultad");
	$fecha = mysql_result($q_wars,$i,"fecha");
	$rival = mysql_result($q_wars,$i,"rival");
	$server = mysql_result($q_wars,$i,"server");
	$comentarios = mysql_result($q_wars,$i,"comentarios");
	echo "<tr bgcolor=#006699 title='Esta war tiene identificacion: $id'>";
	echo "<td align=center><b>$id</b></td>";
	echo "<td>$tipo</td>";
	echo "<td>$dificultad</td>";
	echo "<td>$fecha</td>";
	echo "<td>$rival</td>";
	echo "<td>$server</td>";
	echo "<td>$comentarios</td>";
	echo "</tr>";
}
mysql_free_result($q_wars);
?>

<tr height="80" valign="middle">
	<td colspan="3">Confirmar WAR con ID: <input type="text" name="id" id="id"></td>
	<td colspan="2"><input type="submit" value="Confirmar" name="confirm" id="confirm"></td>
</tr>
</table>

</form>

<table width="100%" border="0" align="center">

<tr bgcolor="#333333">
	<td><div align="center">ID</div></td><td><div align="center">Tipo de War</div></td><td><div align="center">Dificultad</div></td><td><div align="center">Fecha</div></td><td><div align="center">Rival</div></td><td><div align="center">Server</div></td><td><div align="center">Comentarios</div></td>
</tr>

<?php
$q_wars = mysql_query("select * from war where aceptado = 0 and fecha < now() order by fecha desc",$id_connect);
for($i=0;$i<mysql_num_rows($q_wars);$i++)
{
	$id = mysql_result($q_wars,$i,"id");
	$tipo = mysql_result($q_wars,$i,"tipo");
	$dificultad = mysql_result($q_wars,$i,"dificultad");
	$fecha = mysql_result($q_wars,$i,"fecha");
	$rival = mysql_result($q_wars,$i,"rival");
	$server = mysql_result($q_wars,$i,"server");
	$comentarios = mysql_result($q_wars,$i,"comentarios");
	echo "<tr bgcolor=#666666 title='Esta war tiene identificacion: $id'>";
	echo "<td align=center><b>$id</b></td>";
	echo "<td>$tipo</td>";
	echo "<td>$dificultad</td>";
	echo "<td>$fecha</td>";
	echo "<td>$rival</td>";
	echo "<td>$server</td>";
	echo "<td>$comentarios</td>";
	echo "</tr>";
}
mysql_free_result($q_wars);
?>

</table>

<?php include "footer.php"; ?>

</body>

</html>