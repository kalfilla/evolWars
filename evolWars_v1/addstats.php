<?php
include_once "sesion.php";
if (($_COOKIE['evol_N'] && $_COOKIE['evol_P']) != FALSE) 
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
if(isset($_GET['warid']))$warid = $_GET['warid'];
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

<body>

<?php
include "sesion_scripts.php";
//comprobamos que accion se esta llevando a cabo
if(isset($_GET['del']))
{
	if(isset($_GET['nombre']))$nombre = $_GET['nombre'];
	$q_del = mysql_query("DELETE FROM ew_stats WHERE `warid` = $warid AND `player` = '$nombre'",$id_connect);
	if(mysql_affected_rows($id_connect) == 0) Info("Error al borrar las Stats");
	GoTo("addstats.php?warid=$warid");
	
}
//Comprobamos si se ha enviado el formulario. En caso afirmativo se añade el resultado.
if(isset($_POST['addstats']))
{
	$warid = $_POST['warid'];
	if(isset($_POST['jugador']))$jugador = $_POST['jugador'];
	if(isset($_POST['frags']))$frags1 = $_POST['frags'];
	if(isset($_POST['deaths']))$deaths1 = $_POST['deaths'];
	if(isset($_POST['frags2']))$frags2 = $_POST['frags2'];
	if(isset($_POST['deaths2']))$deaths2 = $_POST['deaths2'];
	$frags_t = $frags1 + $frags2;
	$deaths_t = $deaths1 + $deaths2;
	$diferencia = $frags_t-$deaths_t;
	echo "<div>$jugador -> Frags: $frags_t || Deaths: $deaths_t</div>";
	Info("$jugador -> Frags: $frags_t || Deaths: $deaths_t || $diferencia");

	//insertamos los datos
	$q = mysql_query("insert into ew_stats (`warid`,`player`,`frags`,`frags1`,`frags2`,`deaths`,`deaths1`,`deaths2`,`dif`) values ('$warid','$jugador','$frags_t','$frags1','$frags2','$deaths_t','$deaths1','$deaths2','$diferencia')",$id_connect);
	//backup
	$q = mysql_query("insert into ew_stats2 (`warid`,`player`,`frags`,`frags1`,`frags2`,`deaths`,`deaths1`,`deaths2`,`dif`) values ('$warid','$jugador','$frags_t','$frags1','$frags2','$deaths_t','$deaths1','$deaths2','$diferencia')",$id_connect);
	GoTo("addstats.php?warid=$warid");
}
//Si no ha enviado el formulario y no se dispone del ID del partido, se expulsa del script al usuario
if(!isset($warid))GoTo("evolwars.php");

//Información de la war
$query = mysql_query("select `fecha`,`rival` from ew_results where id = $warid",$id_connect);
$fecha = mysql_result($query,0,"fecha");
$rival = mysql_result($query,0,"rival");
?>
<table width="768" border="0" align="center">
  <tr bgcolor="#666666">
    <td height="20" colspan="7" bgcolor="#EDAB00" class="letra_tabla_nuevos">Jugadores introducidos  (Fecha: <?php echo $fecha ?> | Rival: <?php echo $rival ?>)</td>
  </tr>
  <tr>
    <td width="250" class="letra_tabla_jugados">JUGADOR</td>
    <td colspan="2" class="letra_tabla_jugados"><div align="center">1era PARTE </div></td>
    <td width="15" class="letra_tabla_jugados">&nbsp;</td>
    <td colspan="2" class="letra_tabla_jugados"><div align="center">2nda PARTE </div></td>
    <td width="15">&nbsp;</td>
  </tr>
  <tr>
    <td class="letra_tabla_jugados">&nbsp;</td>
    <td align="center" class="letra_tabla_jugados">FRAGS</td>
    <td align="center" class="letra_tabla_jugados">DEATHS</td>
    <td align="center" class="letra_tabla_jugados">&nbsp;</td>
    <td align="center" class="letra_tabla_jugados">FRAGS</td>
    <td align="center" class="letra_tabla_jugados">DEATHS</td>
    <td>&nbsp;</td>
  </tr><form method="post" action="addstats.php">
  <tr>
  	<td><input type="hidden" name="warid" value="<?php echo $warid; ?>">
        <select name="jugador">
          <?php
	$query = mysql_query("select `user`,`apodo` from `ew_users` where `apodo` is not null order by `apodo`",$id_connect); 
	for($i=0;$i<mysql_num_rows($query);$i++)
	{
		$usuario = mysql_result($query,$i,"user");
		$apodo = mysql_result($query,$i,"apodo");
		echo "<option value='$usuario'>$apodo ($usuario)</option>";
	}
	?>
        </select>    </td>
    <td align="center"><input name="frags" type="text" size="2" maxlength="2" value="0" onclick="clickclear(this, '0')" onblur="clickrecall(this,'0')"></td>
    <td align="center"><input name="deaths" type="text" size="2" maxlength="2" value="0" onclick="clickclear(this, '0')" onblur="clickrecall(this,'0')">    </td>
    <td align="center">&nbsp;</td>
    <td align="center"><input name="frags2" type="text" size="2" maxlength="2" value="0" onclick="clickclear(this, '0')" onblur="clickrecall(this,'0')"></td>
    <td align="center"><input name="deaths2" type="text" size="2" maxlength="2" value="0" onclick="clickclear(this, '0')" onblur="clickrecall(this,'0')"></td>
    <td align="center">&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
  <td><input type="submit" value="Enviar" name="addstats" id="addstats">
    <input name="reset" type="reset" value="Limpiar"></td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
  </tr> </form>	
</table>
<?php
$q_stats = mysql_query("select `player`,`frags1`,`frags2`,`deaths1`,`deaths2`,`dif` from ew_stats where `warid` = $warid",$id_connect);
if(mysql_num_rows($q_stats)>=1)
{ //en caso afirmativo mostramos la tabla auxiliar con los jugadores que han participado en la war
?>
<table width="768" border="0" align="center">
  <tr>
    <td colspan="7">&nbsp;</td>
  </tr>
  <tr>
    <td width="250">&nbsp;</td>
    <td colspan="2">&nbsp;</td>
    <td width="15">&nbsp;</td>
    <td colspan="2">&nbsp;</td>
    <td width="15">&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
</table>
<table width="768" border="0" align="center">
  <tr bgcolor="#3366CC">
    <td height="20" colspan="7" class="letra_tabla_jugados">Jugadores introducidos  (Fecha: <?php echo $fecha ?> | Rival: <?php echo $rival ?>)</td>
  </tr>
  <tr>
    <td width="250" class="letra_tabla_jugados">JUGADOR</td>
    <td colspan="2" class="letra_tabla_jugados"><div align="center">1era PARTE </div></td>
    <td width="15" class="letra_tabla_jugados">&nbsp;</td>
    <td colspan="2" class="letra_tabla_jugados"><div align="center">2nda PARTE </div></td>
    <td width="15">&nbsp;</td>
  </tr>
  <tr>
    <td class="letra_tabla_jugados">&nbsp;</td>
    <td align="center" class="letra_tabla_jugados">FRAGS</td>
    <td align="center" class="letra_tabla_jugados">DEATHS</td>
    <td class="letra_tabla_jugados">&nbsp;</td>
    <td align="center" class="letra_tabla_jugados">FRAGS</td>
    <td align="center" class="letra_tabla_jugados">DEATHS</td>
    <td></td>
  </tr>
<?php
for($i=0;$i<mysql_num_rows($q_stats);$i++)
{
	$jugador = mysql_result($q_stats,$i,"player");
	$frags1 = mysql_result($q_stats,$i,"frags1");
	$frags2 = mysql_result($q_stats,$i,"frags2");
	$deaths1 = mysql_result($q_stats,$i,"deaths1");
	$deaths2 = mysql_result($q_stats,$i,"deaths2");
	echo "<tr title=\"Eliminar el registro del jugador: $jugador\"><td class=\"letra_tabla_jugados\">$jugador</td><td align=\"center\" class=\"letra_tabla_jugados\">$frags1</td><td align=\"center\" class=\"letra_tabla_jugados\">$deaths1</td><td>&nbsp;</td><td align=\"center\" class=\"letra_tabla_jugados\">$frags2</td><td align=\"center\" class=\"letra_tabla_jugados\">$deaths2</td>";
?>
<td><a href="addstats.php?warid=<?php echo "$warid"; ?>&nombre=<?php echo "$jugador"; ?>&del=1" class="link_nada"><img src="img/delete.gif" width="12" height="12" border="0" class="link_contraste"></a></td></tr>
<?php
} //cerramos el bucle for que nos rellena la tabla auxiliar
?>
</table>
<table width="768" border="0" align="center">
  <tr>
    <td colspan="7">&nbsp;</td>
  </tr>
  <tr>
    <td width="250">&nbsp;</td>
    <td colspan="2">&nbsp;</td>
    <td width="15">&nbsp;</td>
    <td colspan="2">&nbsp;</td>
    <td width="15">&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td align="center">&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
</table>
<?php
} //cerramos el if que muestra o no la tabla auxiliar
include "footer_stats.php";
include "footer.php"; ?>
</body>

</html>