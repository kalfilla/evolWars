<?php
include_once "sesion.php";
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

<?php
$proteccion_user = $_SESSION['user'] ?? '';
//Mostramos el formulario de edición de miembros (solo para administradores)
if(isset($_POST['edit']))
{
	$edit = $_POST['user'];
	if(empty($edit))die("Has de introducir el nombre del usuario <a href='history.go(-1)'>Volver</a>");
	$q_struct = mysql_query("select apodo,nombre,apellidos,nacimiento,localidad,email,web,steamid,rango,descripcion 
	from ew_users where user = '$edit'",$id_connect);
	//Si ha enviado la información pulsando el botón Editar...
	if(!isset($_POST['editar']))
	{
		?>
		<form action="members.php" method="post" name="info_form">
		<?php
		print("<table>");
		$i = 0;
		while ($i < mysql_num_fields($q_struct)) 
		{
			$info = mysql_fetch_field($q_struct, $i);
			if($info->primary_key == 0) //No se modifica la clave principal
			{
				$len = mysql_field_len($q_struct,$i);
				$value = mysql_result($q_struct,0,$info->name);
				$size = 0;
				switch($len)
				{
					case ($len > 255):	$size = "textarea";
										break;
					case ($len > 50 and $len <= 255): 	$size = 50;
														break;
					default:	$size = $len;
				}
				print("<tr valign=top>");
				print("<td>$info->name: </td>");
				if($size == "textarea")
				{
					$value = str_replace("<br />","",$value); //Eliminamos el TAG generado por nl2br()
					$value = str_replace("<br>","",$value);
					print("<td><textarea cols=80 rows=5 name=$info->name>$value</textarea></td>");
				}
				else 
				{
					print("<td valign=middle><input type=text name=$info->name size=$size maxlength=$len value='$value'>");
					print("</td>");
				}
				print("</tr>");
			}
			$i++;
		}
		print("<tr height=50><td></td><td><input name=editar type=submit value=Editar></td></tr>");
		print("</table>");
		print("<input type=hidden name=edit value=true>");
		print("<input type=hidden name=user value='$edit'>");
		?>
		</form>
		<?php
		die();
	}
	else
	{
		//Realizamos el update recogiendo la información enviada mediante POST
		$i = 0;
		$campos = array();
		while ($i < mysql_num_fields($q_struct)) 
		{
			$info = mysql_fetch_field($q_struct, $i);
			//Recogemos cada campo en un vector
			if(isset($_POST[$info->name]))$campo = $_POST[$info->name];
			else $campo = " ";
			$campo = nl2br($campo);
			array_push($campos,$campo);
			$i++;
		}
		//Realizamos el update dinámico (la query se genera automáticamente)
		$posiciones = count($campos);
		$cadena_query = "update ew_users set ";
		for($i=2;$i<$posiciones+1;$i++)
		{
			if($i<=$posiciones)$info = mysql_fetch_field($q_struct, $i-1);
			$cadena_query.= $info->name." = '".$campos[$i-1]."' ";
			if($i<$posiciones) $cadena_query.= ", ";
		}
		$q_info = mysql_query($cadena_query."where user = '$edit'",$id_connect);
		echo "<script language=javascript>location.href='members.php'</script>";
		die();
	}
}

$i = 0;
$j = 0;
//Mostramos la información del miembro seleccionado
if(isset($_GET['show']))$show = $_GET['show'];
if(!empty($show))
{
	$q_struct = mysql_query("select user,apodo,nombre,apellidos,nacimiento,localidad,email,web,steamid,equipo,rango,descripcion 
	from ew_users where user='$show'",$id_connect);
	if(mysql_num_rows($q_struct)==0)die("Miembro no encontrado");
	echo "<table>";
	while ($i < mysql_num_fields($q_struct)) 
	{
		$info = mysql_fetch_field($q_struct, $i);
		$value = mysql_result($q_struct,$j,$info->name);
		print("<tr bgcolor=#0066CC valign=top>");
		print("<td>$info->name</td>");
		print("<td valign=middle>$value</td>");
		print("</tr>");
		$i++;
	}
	echo "<tr bgcolor=white><td colspan=2></td></tr>";
	echo "</table>";
	die();
}
?>

<table border="0" align="center">
<th colspan="3">ROSTER</th>

<?php
$q = mysql_query("select user,apodo from ew_users",$id_connect);
for($i=0;$i<mysql_num_rows($q);$i++)
{
	$user = mysql_result($q,$i,"user");
	$apodo = mysql_result($q,$i,"apodo");
	echo "
	<tr>
		<td>$apodo ($user)</td>
		<td><a href='cuenta.php?show=$user'>Ver</a></td>";
	if(isset($_SESSION['level']) and $_SESSION['level'] <= 1)echo "<td><a href='cuenta.php?edit=$user&usuario=$proteccion_user'>Editar</a></td>
	</tr>
	";
}
/*if(isset($_SESSION['level']) and $_SESSION['level'] <= 1)
{
	echo "
	<form name=editform method=post action=members.php>
	<tr height=100>
		<td><input name=user type=text size=10 maxlenght=20></td>
		<td><input type=submit name=edit value=Editar></td>
	</tr>
	</form>
	";
}*/
?>

</table>


<table width="100%">
  <tr>
    <td width="33%" align="right"><a class="link_verde2" target="_blank" href="evolA.txt">Rooster A-teAm</a></td>
	<td width="34%" align="center">
    <td width="33%" align="left"><a class="link_verde2" target="_blank" href="evolB.txt">Rooster B.BoyZ</a></td>
  </tr>
</table>
<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>

</body>
</html>
