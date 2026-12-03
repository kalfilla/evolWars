<?php
include_once "sesion.php";

$cookiepassword = "vacio";
$cookienombre = "vacio";
//Reseteamos las Cookies en el cliente (v 1.8)
setcookie("evol_N",$cookienombre,time()+60*60*24*30);
setcookie("evol_P",$cookiepassword,time()+60*60*24*30);
?>


<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<title>natural-evolUTION Team - organizador de WARS</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<link href="css/estilo.css" rel="stylesheet" type="text/css">
<style type="text/css">
<!--
.Estilo1 {color: #000000}
-->
</style>
</head>

<link href="css/estilo.css" rel="stylesheet" type="text/css" />

<body>
<table align="center">
	<tr height="390" valign="middle">
		<td><img src="http://www.natural-evolution.com/imagenes/evolwars.png" name="natural-evolUTION" width="750" height="350" longdesc="natural-evolUTION Team"></td>
	</tr>
</table>
<hr color="#00FF00" size="2" />
<table width="768" align="center" border="0">
<tr  valign="baseline" height="60">
	<td width="516">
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
				<td colspan="4"><a class="link_verde2" href="members.php">evolUTION Team Roster </a></td>
			</tr>
	</table>	</td>
	<td width="242" valign="top">
		<table>
			<tr align="top" valign="middle">
				<td width="85" align="center" valign="middle"><a class="link_verde" href="http://www.clanbase.com/rating.php?lid=1915">ClanBase</a></td><td width="85" align="center" valign="middle"><a class="link_verde" href="http://www.natural-evolution.com">natural-evolUTION</a></td>
			</tr>
			<tr align="center" valign="middle">
				<td width="85" align="center" valign="middle"><a class="link_verde" href="http://www.spirit-killers.es/modules.php?name=League&plugin=NLstandings&lid=1" target="_blank">Liga SPK 07</a></td><td width="85" align="center" valign="middle"><a class="link_verde" href="http://www.cseros.com/modules.php?name=Content&pa=showpage&pid=35" target="_blank">Liga CSeros 07</a></td>
	  </table>
	</td>
</tr>
</table>
<br>
<br>
<?php include "footer.php"; ?>

</body>
</html>
