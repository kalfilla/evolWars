<?php
/*
EVOLWARS - EVOLSTATS
MUESTRA ESTADÍSTICAS CONTENIDAS EN EW_RESULTS Y EW_STATS DE LA BD
*/
include_once "sesion.php";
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
<p>
<?php
include "sesion_scripts.php";
if(isset($_POST['enviar']))
{
	$fecha = $_POST['fecha'];
}
echo "<div>fecha picada: $fecha</div>";
$fecha_actual = date("Y-m-d H:i:s");
echo "<div>fecha recogida: $fecha_actual</div>";
?>
</p>
<p><form method="post" action="prueba.php">
  <p>
    <input name="fecha" type="text" size="20" maxlength="19" value="aaaa-mm-dd hh:mm:ss" onclick="clickclear(this, 'aaaa-mm-dd hh:mm:ss')" onblur="clickrecall(this,'aaaa-mm-dd hh:mm:ss')"> 
  </p>
  <p>
    <input type="submit" value="Enviar" name="addwar" id="addwar">
    <input name="reset" type="reset" value="Limpiar">
  </p>
</form>
</p>
</body>

</html>