<?php
/*
EVOLWARS - EVOLSTATS
MUESTRA ESTADÍSTICAS CONTENIDAS EN EW_RESULTS Y EW_STATS DE LA BD
*/
include_once "sesion.php";
@acceso();

if(isset($_GET['warid']))$warid = $_GET['warid'];
else if(isset($_POST['warid']))$warid = $_POST['warid'];
else die("No se ha encontrado la war");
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
include "sesion_scripts.php"; 
if(isset($_POST['update'])) 
{
	$p_fecha = $_POST['fecha'];
	$p_squad = $_POST['squad'];
	$p_rival = $_POST['rival'];
	$p_mapa = $_POST['mapa'];
	$p_ganadas = $_POST['ganadas'];
	$p_perdidas = $_POST['perdidas'];
	$p_arranger = $_POST['arranger'];
	$p_uploader = $_POST['uploader'];
	$p_resultado = $p_ganadas-$p_perdidas;
	switch($p_resultado)
	{
		case 0:	$p_resultado = 0; //empate
				break;
		case $p_resultado>0:	$p_resultado = 1; //victoria
							break;
		case $p_resultado<0:	$p_resultado = 2; //derrota
							break;
	}
	$q = mysql_query("update ew_results set fecha='$p_fecha',squad='$p_squad',rival='$p_rival',mapa='$p_mapa',resultado='$p_resultado',ganadas='$p_ganadas',perdidas='$p_perdidas',arranger='$p_arranger',uploader='$p_uploader' where id = '$warid'",$id_connect);
	if(!$q) die('Invalid query: ' . mysql_error($id_connect));
}
?>
<table width="95%" border="0" align="center">
  <tr bgcolor="#003366">
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">ID</div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Fecha</div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Squad</div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Rival</div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos">Mapa</td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">Resultado</div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos"><div align="center">R. Ganadas </div></td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos">R. Perdidas </td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos">WA</td>
    <td bgcolor="#FF9900" class="letra_tabla_nuevos">Uploader</td>
  </tr>
  <?php
$nombre_user=$_SESSION['user'];
$nivel_user=$_SESSION['level'];
$equipo_user=$_SESSION['equipo'];
$q_wars = mysql_query("select * from ew_results where id = $warid",$id_connect);

for($i=0;$i<mysql_num_rows($q_wars);$i++)
{
	$id = mysql_result($q_wars,$i,"id");
	$fecha = mysql_result($q_wars,$i,"fecha");
	$squad = mysql_result($q_wars,$i,"squad");
	$rival = mysql_result($q_wars,$i,"rival");
	$mapa = mysql_result($q_wars,$i,"mapa");
	$resultado = mysql_result($q_wars,$i,"resultado");
	$res = $resultado;
	switch($resultado)
	{
		case 0: $resultado = "<b>EMPATADO</b>";
				break;
		case 1:	$resultado = "<b><font color=#00FF00>GANADO</font></b>";
				break;
		case 2: $resultado = "<b><font color=red>PERDIDO</font></b>";
				break;
	}
	$ganadas = mysql_result($q_wars,$i,"ganadas");
	$perdidas = mysql_result($q_wars,$i,"perdidas");
	$arranger = mysql_result($q_wars,$i,"arranger");
	$uploader = mysql_result($q_wars,$i,"uploader");
	echo "<tr bgcolor=#006699 title='Esta war tiene identificacion: $id' >";
	echo "<td align=center class=letra_tabla_jugados>$id</td>";
	echo "<td align=center class=letra_tabla_jugados><b>$fecha</b></td>";
	echo "<td align=center class=letra_tabla_jugados><b>$squad</b></td>";
	echo "<td align=center class=letra_tabla_jugados>$rival</td>";
	echo "<td align=center class=letra_tabla_jugados>$mapa</td>";
	echo "<td align=center class=letra_tabla_jugados>$resultado</td>";
	echo "<td align=center class=letra_tabla_jugados>$ganadas</td>";
	echo "<td align=center class=letra_tabla_jugados>$perdidas</td>";
	echo "<td align=center class=letra_tabla_jugados>$arranger</td>";
	echo "<td align=center class=letra_tabla_jugados>$uploader</td>";
	echo "</tr>";
}
mysql_free_result($q_wars);
?>
</table>
<table width="95%" border="0" align="center">
  <tr>
    <td height="25">&nbsp;</td>
  </tr>
  <tr>
    <td>
	<form method="post" action="modif_partido.php?warid=<?php echo "$warid"; ?>">
	<table width="193" border="0" align="left">
      <tr>
        <td width="66" align="right">Ganadas:</td>
        <td width="50"><input name="ganadas" type="text" size="2" maxlength="2" value="<?php echo "$ganadas"; ?>" onclick="clickclear(this, '<?php echo "$ganadas"; ?>')" onblur="clickrecall(this,'<?php echo "$ganadas"; ?>')"></td>
        <td width="63">&nbsp;</td>
      </tr>
      <tr>
        <td align="right">Perdidas:</td>
        <td><input name="perdidas" type="text" size="2" maxlength="2" value="<?php echo "$perdidas"; ?>" onclick="clickclear(this, '<?php echo "$perdidas"; ?>')" onblur="clickrecall(this,'<?php echo "$perdidas"; ?>')"></td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td align="right">&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td colspan="2" align="center"><input type="submit" value="Actualizar" name="update" id="update"></td><td><input type="button" value="Salir" name="salir" id="salir" onClick="refrescar()"></td>
        </tr>
		 <input type="hidden" name="id" value="<?php echo $id; ?>">
		 <input type="hidden" name="fecha" value="<?php echo $fecha; ?>">
		 <input type="hidden" name="squad" value="<?php echo $squad; ?>">
		 <input type="hidden" name="rival" value="<?php echo $rival; ?>">
		 <input type="hidden" name="mapa" value="<?php echo $mapa; ?>">
		 <input type="hidden" name="resultado" value="<?php echo $res; ?>">
		 <input type="hidden" name="arranger" value="<?php echo $arranger; ?>">
		 <?php $uploader=$_SESSION['user']; ?>
		 <input type="hidden" name="uploader" value="<?php echo $uploader; ?>">
    </table></form></td>
  </tr>
</table>
<p>&nbsp;</p>
<p>&nbsp;</p>
</body>

</html>