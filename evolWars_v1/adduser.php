<?php
include_once "sesion.php";
$pdo = $GLOBALS['pdo'];
@acceso();
//Solo usuarios de nivel igual a 0 pueden entrar
if($_SESSION['level'] >= 2)redirigir("index.php");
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

<?php
//Comprobamos si se ha enviado el formulario. En caso afirmativo se añade la WAR y se redirecciona a evolwars.php
if(isset($_POST['adduser']))
{
	$usuario = is_string($_POST['user'] ?? null) ? trim($_POST['user']) : '';
	$password = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
	$nivel = filter_var($_POST['level'] ?? null, FILTER_VALIDATE_INT);
	$equipo = is_string($_POST['equipo'] ?? null) ? trim($_POST['equipo']) : '';
	if ($usuario === '' || strlen($usuario) > 10 || $password === '' || $nivel === false || !in_array($nivel, [1, 2, 3], true) || !in_array($equipo, ['A', 'B', 'DOD'], true)) {
		Info('Los datos del usuario no son válidos.');
		redirigir('adduser.php');
	}
	$passw = md5($password);

	//Comprobamos que no exista
	$checkUser = $pdo->prepare('SELECT 1 FROM ew_users WHERE "user" = :user');
	$checkUser->execute(['user' => $usuario]);
	if($checkUser->fetchColumn() !== false)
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
	
	$insertUser = $pdo->prepare('INSERT INTO ew_users ("user", "pass", "level", equipo) VALUES (:user, :pass, :level, :team)');
	$inserted = $insertUser->execute(['user' => $usuario, 'pass' => $passw, 'level' => $nivel, 'team' => $equipo]);
	if($inserted) Info("Usuario añadido correctamente");
	else Info("Error al añadir usuario");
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
