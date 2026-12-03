<?php
include_once "sesion.php";
if(isset($_SESSION['user']))redirigir("evolwars.php");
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

<table width="768" align="center" border="0">
<tr>
  <td colspan="4"><div align="center"></a></div>
    <img src="../../../../../Escritorio/new_portada.png" width="750" height="370" longdesc="natural-evolUTION Team"></td>
</tr>
<tr valign="top">
	<td>
		<table> 
		 <tr align="center">
			<form method="post" action="login.php">
			<td>User: </td>
			<td><input class="input_azul" name="user" id="user" type="text" size="12" maxlength="10"></td>
			<td>Pass:</td>
			<td><input class="input_azul" name="pass" id="pass" type="password" size="12" maxlength="10"></td>
			<td><input class="boton_negro" onMouseOver="this.className='boton_azul'" onMouseOut="this.className='boton_negro'" name="login" type="submit" value="Login"></td>
			</form>
			</tr>
			<tr height="30" valign="middle" align="center">
				<td colspan="4"><a class="link_verde2" href="members.php">Evolution Team Roster</a></td>
			</tr>
		</table>
	</td>
	<td>
		<table align="middle">
			<tr>
				<td><a class="link_verde" href="http://www.clanbase.com">Clanbase</a></td>
			</tr>
			<tr>
				<td><a class="link_verde" href="http://www.cseros.com">Cseros</a></td>
			</tr>
			<tr>
				<td><a class="link_verde" href="http://www.equipodeasalto.com/liga">Liga de asalto</a></td>
			</tr>
			<tr>
				<td><a class="link_verde" href="http://www.spanish-arena.com">Spanish-arena</a></td>
			</tr>
		</table>
	</td>
</tr>
</table>

<?php include "footer.php"; ?>

</body>
</html>
