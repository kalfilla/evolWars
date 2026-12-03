<?php
include_once "sesion.php";
if ((!empty($_COOKIE['evol_N']) && !empty($_COOKIE['evol_P'])) != FALSE)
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
				$_SESSION['acceso'] = TRUE;
			}
	}

}
@acceso();
//Solo usuarios de nivel igual a 0 pueden entrar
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
//cargamos el nivel y el ekipo del individuo
//Comprobamos si se ha enviado el formulario. En caso afirmativo se añade el resultado.
if(isset($_POST['addresult']))
{
	
	$id_war=$_POST['id'];
	$i=0;
	$q_result = mysql_query("select * from ew_war where id = '$id_war'",$id_connect);
	$arranger = mysql_result($q_result,0,"war_arranger");
	$fecha = mysql_result($q_result,0,"fecha");
	$squad = mysql_result($q_result,0,"equipo");
	$rival = mysql_result($q_result,0,"rival");
	$mapa = mysql_result($q_result,0,"mapa");
	mysql_free_result($q_result);
	//if(isset($_POST['fecha']))$fecha = $_POST['fecha'];
	//if(isset($_POST['rival']))$rival = $_POST['rival'];
	//if(isset($_POST['mapa']))$mapa = $_POST['mapa'];
	if(isset($_POST['ganadas']))$ganadas = $_POST['ganadas'];
	if(isset($_POST['perdidas']))$perdidas = $_POST['perdidas'];
	$resultado = $ganadas-$perdidas;
	$usuario=$_SESSION['user'];
	switch($resultado)
	{
		case 0:	$resultado = 0; //empate
				break;
		case $resultado>0:	$resultado = 1; //victoria
							break;
		case $resultado<0:	$resultado = 2; //derrota
							break;
	}

	//insertamos los datos
	$w = mysql_query("update ew_war set stats=1 where id = '$id_war'",$id_connect);
	$q = mysql_query("insert into ew_results (id,fecha,squad,rival,mapa,resultado,ganadas,perdidas,arranger,uploader) values ('$id_war','$fecha','$squad','$rival','$mapa','$resultado','$ganadas','$perdidas','$arranger','$usuario')",$id_connect);
	if(mysql_affected_rows($id_connect) != 0) Info("Resultado añadido correctamente");
	else Info("Error al añadir el resultado");
	$warid = $id_war;
	redirigir("addstats.php?warid=$warid");
}
?>
<form method="post" action="addresult.php">
  <table width="80%" border="0" align="center">
    <tr bgcolor="#003366">
      <td width="36" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">ID</div></td>
	  <td width="36" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Squad</div></td>
      <td width="179" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Rival</div></td>
      <td width="171" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Fecha</div></td>
      <td width="155" bgcolor="#FF9900" class="letra_tabla_nuevos">Tipo</td>
      <td width="91" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Nivel</div></td>
      <td width="122" bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Servidor</div></td>
    </tr>
 <?php
$nombre_user=$_SESSION['user'];
$nivel_user=$_SESSION['level'];
$equipo_user=$_SESSION['equipo'];
if($nivel_user == 0)
{
	$q_wars = mysql_query("select * from ew_war where stats = '0' and tipo = 'Oficial' and aceptado = '1' order by equipo,fecha desc",$id_connect);
}
if($nivel_user >= 1)
{
	$q_wars = mysql_query("select * from ew_war where stats = 0 and tipo = 'Oficial' and aceptado = 1 and equipo='$equipo_user' order by equipo,fecha desc",$id_connect);
}

for($i=0;$i<mysql_num_rows($q_wars);$i++)
{
	$id = mysql_result($q_wars,$i,"id");
	$tipo = mysql_result($q_wars,$i,"tipo");
	$dificultad = mysql_result($q_wars,$i,"dificultad");
	$fecha = mysql_result($q_wars,$i,"fecha");
	$rival = mysql_result($q_wars,$i,"rival");
	$server = mysql_result($q_wars,$i,"server");
	$equipo = mysql_result($q_wars,$i,"equipo");
	$comentarios = mysql_result($q_wars,$i,"comentarios");
	echo "<tr bgcolor=#006699 title='Esta war tiene identificacion: $id'>";
	echo "<td align=center class=letra_tabla_jugados><b>$id</b></td>";
	echo "<td align=center class=letra_tabla_jugados><b>$equipo</b></td>";
	echo "<td align=center class=letra_tabla_jugados>$rival</td>";
	echo "<td align=center class=letra_tabla_jugados>$fecha</td>";
	echo "<td align=center class=letra_tabla_jugados>$tipo</td>";
	echo "<td align=center class=letra_tabla_jugados>$dificultad</td>";
	echo "<td align=center class=letra_tabla_jugados>$server</td>";
	echo "</tr>";
}
mysql_free_result($q_wars);
?>
    <tr height="80" valign="middle">
      <td colspan="4">Introducir resultado de la WAR con ID:
        <input name="id" type="text" id="id"></td>
      <td rowspan="100%" valign="middle"><div align="center">
        <input type="submit" value="Seleccionar" name="addresult" id="addresult">
      </div></td>
    </tr>
    <tr valign="middle">
      <td colspan="3">Rondas a favor: </td>
      <td><input name="ganadas" type="text" size="2" maxlength="2" value="0"></td>
    </tr>
    <tr valign="middle">
      <td colspan="3">Rondas en contra: </td>
      <td><input name="perdidas" type="text" size="2" maxlength="2" value="0"></td>
    </tr>
  </table>
</form>
<?php include "footer_inicial.php"; ?>
<?php include "footer.php"; ?>
</body>

</html>