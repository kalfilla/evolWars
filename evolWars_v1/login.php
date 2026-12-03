<?php
/*
AUTOR: Hr0d1C (Pr0xNT4@hotmail.com)
FECHA: 14/05/06
NOMBRE DEL SCRIPT: LOGIN.PHP
FUNCIÓN: COMPRUEBA QUE EL USUARIO Y LA CONTRASEÑA SON VÁLIDAS Y LE PERMITE O DENIEGA EL ACCESO
*/

//Control de sesion
include "sesion.php";

?>
<link href="css/estilo.css" rel="stylesheet" type="text/css">
<?php

//SI ENVIA EL FORMULARIO DE LOGIN COMPARAMOS LAS CONTRASEÑAS
if(isset($_POST['login']))
{
	if($_POST['user'] != '' and $_POST['pass'] != '')
	{
		$user = $_POST['user'];
		//Pasamos el login a minusculas
		$user = strtolower($user);
		$pass = $_POST['pass'];
		$q_login = mysql_query("select * from ew_users where user = '" . pg_escape_string($id_connect, $user) . "'",$id_connect);
		if(mysql_num_rows($q_login) > 0) 
		{
			//Si las contraseñas coinciden, se concede acceso, sino se deniega
			//Ciframos el pass con MD5
			$pass = md5($pass);
			$bdpass = mysql_result($q_login,0,"pass");
			if(strcmp($pass,$bdpass) == 0) 
			{
				$_SESSION['user'] = $user;
				$_SESSION['level'] = mysql_result($q_login,0,"level");
				$_SESSION['acceso'] = TRUE;
				$_SESSION['nick'] = mysql_result($q_login,0,"apodo");
				$_SESSION['equipo'] = mysql_result($q_login,0,"equipo");
			}
			else 
			{
				unset($_SESSION['user']);
				$_SESSION['acceso'] = FALSE;
			}
		}
		if (!empty($_SESSION['acceso'])) redirigir('evolwars.php');
		if(@$_SESSION['acceso'] == FALSE) 
		{
			print("<p align=center><font color=red>Error: Datos incorrectos</font></p>");
			?>
			<p align="center"><a class="link_verde" onMouseOver="this.className='link_verde2'" onMouseOut="this.className='link_verde'" href="index.php">Regresar</a></p>
			<?php
		}
		else 
		{
			print("<p align=center><font color=red>Es necesario especificar 'Usuario' y 'Clave'</font></p>");
			?>
			<p align="center"><a class="link_verde" onMouseOver="this.className='link_verde2'" onMouseOut="this.className='link_verde'" href="index.php">Regresar</a></p>
			<?php
		}
	}
}

unset($_POST['user']);
unset($_POST['pass']);
unset($user);
unset($pass);
unset($bdpass);

//Si se ha validado, entra a la pantalla de bienvenida
if(@$_SESSION['acceso'] == TRUE) redirigir("evolwars.php");
?>