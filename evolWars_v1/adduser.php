<?php
include_once "sesion.php";
@acceso();
//Solo usuarios de nivel igual a 0 pueden entrar
if($_SESSION['level'] >= 2)redirigir("index.php");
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
//Comprobamos si se ha enviado el formulario. En caso afirmativo se añade la WAR y se redirecciona a evolwars.php
if(isset($_POST['adduser']))
{
	if(isset($_POST['user']))$usuario = $_POST['user'];
	if(isset($_POST['pass']))$passw = md5($_POST['pass']);
	if(isset($_POST['level']))$nivel = $_POST['level'];
	if(isset($_POST['equipo']))$equipo = $_POST['equipo'];

	//Comprobamos que no exista
	$q_adduser = mysql_query("select user from ew_users where user = '$usuario'",$id_connect);
	if(mysql_num_rows($q_adduser) > 0)
	{
		unset($_POST['user']);
		unset($_POST['pass']);
		unset($_POST['level']);
		unset($usuario);
		unset($passw);
		unset($nivel);
		Info("Error: El usuario ya existe!");
		redirigir("evolwars.php");
	}
	
	mysql_query("insert into ew_users (user,pass,level,equipo) values ('$usuario','$passw','$nivel','$equipo')",$id_connect);
	if(mysql_affected_rows($id_connect) != 0) Info("Usuario añadido correctamente");
	else Info("Error al añadir usuario");
	mysql_free_result($q_adduser);	
	unset($_POST['user']);
	unset($_POST['pass']);
	unset($_POST['level']);
	unset($usuario);
	unset($passw);
	unset($nivel);
	redirigir("evolwars.php");
}

?>

<form method="post" action="adduser.php">

<table width="768" border="0" align="center">
<tr>
	<td>User: </td><td><input name="user" type="text" size="10"></td>
</tr>
<tr>
	<td>Pass: </td><td><input name="pass" type="password" size="10" maxlength="12"></td>
</tr>
<tr>
  <td>Squad: </td>
  <td><select name="equipo" id="equipo">
    <option value="A" selected>A</option>
    <option value="B">B</option>
    <option value="DOD">DOD</option>
  </select></td>
  <?php //El nivel 0 corresponde al superadmin, este solo se puede asignar via BD ?>
</tr>

<tr>
	<td>Level: </td>
	<td><select name="level">
	<option value="3">Miembro</option>
	<option value="2">War Arranger</option>
	<option value="1">Administrador</option>
	</select></td> <?php //El nivel 0 corresponde al superadmin, este solo se puede asignar via BD ?>
</tr>
<tr>
	<td><input type="submit" value="Enviar" name="adduser" id="adduser"><input type="reset" value="Limpiar"></td>
</tr>
</table>

</form>

<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>

</body>

</html>