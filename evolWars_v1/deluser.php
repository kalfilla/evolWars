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
if(isset($_POST['deluser']))
{
	$user = is_string($_POST['user'] ?? null) ? trim($_POST['user']) : '';
	$deleteUser = $pdo->prepare('DELETE FROM ew_users WHERE "user" = :user');
	$deleteUser->execute(['user' => $user]);
	if($deleteUser->rowCount() > 0) Info("Usuario eliminado correctamente");
	else Info("Error al eliminar usuario");
	redirigir("evolwars.php");
}

?>

<form method="post" action="deluser.php">

<table width="768" border="0" align="center">
<tr>
	<td>Borrar usuario: </td><td><input name="user" type="text" size="10"></td>
</tr>
<tr>
	<td><input type="submit" value="Enviar" name="deluser" id="deluser"></td>
</tr>
</table>

</form>

<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>

</body>

</html>
