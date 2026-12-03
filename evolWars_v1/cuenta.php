<?php
include_once "sesion.php";
//recargamos las cookies, por si acaso el usuario a perdido la variable session. 
if(isset($_GET['usuario']))$_SESSION['user'] = $_GET['usuario']; //Hago esta recarga porque a veces perdia la variable session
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
				$_SESSION['nick']=$row['apodo'];
				$_SESSION['acceso'] = TRUE;
			}
	}

}
acceso();
$result = mysql_query("select * from ew_users"); //generamos la cookie nuevamente en el navegador v 1.6
$num_results = mysql_num_rows($result);
for ($i=0; $i <$num_results; $i++)
{
	$row = mysql_fetch_array($result);
	if($_SESSION['user'] == $row['user'])
	{	
		$cookiepassword = $row['pass'];
	}
}
$cookienombre = $_SESSION['user'];
//Guardamos las Cookies en el cliente (v 1.6b)
setcookie("evol_N",$cookienombre,time()+60*60*24*30);
setcookie("evol_P",$cookiepassword,time()+60*60*24*30);
@acceso();
// Comprobamos la opcion que tiene seleccionada el usuario y recogemos el target.
// Si es la opcion show (mostrar) o la opcion edit. Si no es ninguna de estas dos consideramos que se esta editando
// Tambien cargaremos unas variables de control que nos ayudaran a evitar posibles atakes.
$show = 0;
$editor = 0;
$propio = 0;
if(isset($_GET['show']))
{
	$user_consultado = $_GET['show'];
	$show = 1;
}
else
{
	if(isset($_GET['edit']))
	{
		$user_consultado = $_GET['edit'];
		$show = 0;
		$editor = 1;
	}
	else
	{
		$user_consultado = $_SESSION['user'];
		$propio = 1;
	}
}
?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
"http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<title>natural-evolUTION Team - organizador de WARS</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<!--Hoja de estilos del calendario -->
<link rel="stylesheet" type="text/css" media="all" href="css/calendar-green.css" title="win2k-cold-1" />
<!-- librería principal del calendario -->
<script type="text/javascript" src="calendario/calendar.js"></script>
<!-- librería para cargar el lenguaje deseado -->
<script type="text/javascript" src="calendario/lang/calendar-es.js"></script>
<!-- librería que declara la función Calendar.setup, que ayuda a generar un calendario en unas pocas líneas de código -->
<script type="text/javascript" src="calendario/calendar-setup.js"></script>
<link href="css/estilo.css" rel="stylesheet" type="text/css">
</head>

<body>
<?php
//Cargamos un archivo de scripts. Estos scripts aqui contenidos son Javascripts y por lo tanto no se pueden poner antes de la cabecera.
// Por eso los cargo aqui
include "sesion_scripts.php";
//Formulario de recogida de datos provenientes del Post.
if(isset($_POST['upuser']))
{
	if(isset($_POST['user_txt']))$usu = $_POST['user_txt'];
	if(isset($_POST['password']))$pass = $_POST['password'];
	if(isset($_POST['level']))$lvl = $_POST['level'];
	if(isset($_POST['apodo']))$apodo = $_POST['apodo'];
	if(isset($_POST['nombre']))$nombre = $_POST['nombre'];
	if(isset($_POST['apellidos']))$apellidos = $_POST['apellidos'];
	if(isset($_POST['nacimiento']))$nacimiento = $_POST['nacimiento'];
	if(isset($_POST['localidad']))$localidad = $_POST['localidad'];
	if(isset($_POST['provincia']))$provincia = $_POST['provincia'];
	if(isset($_POST['email']))$email = $_POST['email'];
	if(isset($_POST['telefono']))$telefono = $_POST['telefono'];
	if(isset($_POST['web']))$web = $_POST['web'];
	if(isset($_POST['steamid']))$steamid = $_POST['steamid'];
	if(isset($_POST['equipo']))$equipo = $_POST['equipo'];
	if(isset($_POST['rango']))$rango = $_POST['rango'];
	if(isset($_POST['descripcion']))$descripcion = $_POST['descripcion'];
	if(isset($_POST['imagen']))$imagen = $_POST['imagen'];
	if(strcmp($pass,'ev0lution')!=0) //comprobaremos q la contraseña a sido cambiada. Para editarla o no en la BD.
	{
		$pass = md5($pass);
		$q_actualizador = mysql_query("update ew_users set pass='$pass',level='$lvl',apodo='$apodo',nombre='$nombre',apellidos='$apellidos',nacimiento='$nacimiento',localidad='$localidad',provincia='$provincia',email='$email',telefono='$telefono',web='$web',steamid='$steamid',rango='$rango',descripcion='$descripcion',equipo='$equipo',imagen='$imagen' where user='$usu'",$id_connect);
	}
	else $q_actualizador = mysql_query("update ew_users set level='$lvl',apodo='$apodo',nombre='$nombre',apellidos='$apellidos',nacimiento='$nacimiento',localidad='$localidad',provincia='$provincia',email='$email',telefono='$telefono',web='$web',steamid='$steamid',rango='$rango',descripcion='$descripcion',equipo='$equipo',imagen='$imagen' where user='$usu'",$id_connect);
//Pequeño script de comprobacion del post.
/*echo "<div>$usu || $pass || $lvl || $apodo</div>";
echo "<div>$apodo || $nombre || $apellidos || $nacimiento</div>";
echo "<div>$localidad || $provincia || $email || $telefono</div>";
echo "<div>$web || $steamid || $equipo || $rango || $descripcion || $imagen</div>";*/
}
?>
<table width="768" border="0" align="center">
<tr>
	<td colspan="2">
		<?php
		//Hacemos la llamada a la base de datos con el $user_consultado que nos devolvera los valores almacenados.
		$q_apodo = mysql_query("select * from ew_users where user = '$user_consultado'",$id_connect);
		$apodo = mysql_result($q_apodo,0,'apodo');
		$nivel = mysql_result($q_apodo,0,'level');
		$nombre = mysql_result($q_apodo,0,'nombre');
		$apellidos = mysql_result($q_apodo,0,'apellidos');
		$nacimiento = mysql_result($q_apodo,0,'nacimiento');
		$localidad = mysql_result($q_apodo,0,'localidad');
		$provincia = mysql_result($q_apodo,0,'provincia');
		$email = mysql_result($q_apodo,0,'email');
		$telf = mysql_result($q_apodo,0,'telefono');
		$web = mysql_result($q_apodo,0,'web');
		$steamid = mysql_result($q_apodo,0,'steamid');
		$equipo = mysql_result($q_apodo,0,'equipo');
		$rango = mysql_result($q_apodo,0,'rango');
		$descripcion = mysql_result($q_apodo,0,'descripcion');
		$imagen = mysql_result($q_apodo,0,'imagen');
		mysql_free_result($q_apodo);
		//Liberamos la query
		echo "Bienvenido <a class=\"link_verde2\" href=\"cuenta.php\"><b>".$_SESSION['nick']."</b></a>";
		switch($_SESSION['level'])
		{
			case 0: echo ", #Eres Super-Admin#";
					break;
			case 1: echo ", #Eres Administrador#";
					break;
			case 2: echo ", #Eres War Arranger#";
					break;
			default: echo ", #Eres Miembro#"; 
					break;
		}
		?>
		| <a class="link_verde2" href="logout.php">Desconectar</a>
		| <a class="link_verde2" href="members.php">evolUTION Team Roster</a>
		| <a class="link_verde2"  href="evolstats.php">evolStats</a>
		| <a class="link_verde2"  href="http://www.natural-evolution.com/foros"><strong>FOROS</strong></a>
	</td>
</tr>

<tr>
<td colspan="2" valign="top"><?php
if($_SESSION['level'] <= 2) 
{
	echo "<a class=link_verde href=addwar.php>Nueva War</a>";
	echo " | <a class=link_verde  href=delwar.php>Cancelar War</a>";
	echo " | <a class=link_verde  href=addresult.php>Insertar resultados</a>";
	if($_SESSION['level'] == 1 || $_SESSION['level'] == 0)
	{
		echo " | <a class=link_verde  href=confirm.php>Confirmar War</a>";
		echo " | <a class=link_verde  href=adduser.php>A&ntilde;adir usuario</a>";
		echo " | <a class=link_verde  href=deluser.php>Eliminar usuario</a>";
		echo " | <a class=link_verde  href=alerts.php>A&ntilde;adir un aviso</a>";
	}
}
if($_SESSION['level'] == 3)
{
	echo " <a class=link_verde  href=addresult.php>Insertar resultados</a>";
}
?></td>
</tr>
</table>
<br>
<hr color="#FFFFFF" size="2">
<br>
<table border="0" align="center">
  <tr>
    <td>&nbsp;</td>
    <td width="60%">
    <?php // Si la variable auxiliar editor esta activada, el form se enviara correctamente con los datos del user.?>
    <?php // Si la variable auxiliar show esta activada iremos deshabilitando todos los campos?>
    <form action="cuenta.php<?php if($editor == 1) echo "?edit=$user_consultado&usuario=".$_SESSION['user'].""; ?>" method="post">
      <table border="0">
<tr>
      <td colspan="2" class="letra_clara_fondo_oscuro">&middot;Informacion de la Cuenta</td>
      <td width="5%">&nbsp;</td>
          <td width="35%" class="letra_clara_fondo_oscuro">&middot;Imagen</td>
    </tr>
                <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Usuario</td>
    <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="user_txt2" type="text" disabled class="tex_input_acc" id="user_txt" value="<?php echo "$user_consultado"; ?>" size="35" />
                    <input name="user_txt" type="hidden" class="tex_input_acc" id="user_txt" value="<?php echo "$user_consultado"; ?>" size="35" />
                  </label></td>
                  <td width="5%">&nbsp;</td>
                  <td width="35%" rowspan="9" align="center" valign="middle" class="letra_clara_fondo_oscuro-"><img src="<?php echo "$imagen" ?>" width="145" height="185"></td>
        </tr>
                <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Password</td>
            <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="password" type="password" class="tex_input_acc" id="password" value="ev0lution" size="35" width="100%" onclick="clickclear(this,'ev0lution')" onblur="clickrecall(this,'ev0lution')" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> />
                  </label></td>
                  <td width="5%">&nbsp;</td>
        </tr>
                <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Level</td>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-"><label>
                  <?php
                  	if($_SESSION['level'] <= 1 && $show != 1) echo "<select name=\"level\" class=\"tex_input_acc\">";
					else 
					{
						if($show == 1) echo "<select name=\"level\" disabled class=\"tex_input_acc\" style=\"background:#FFFFFF\">";
						else echo "<select name=\"level\" disabled class=\"tex_input_acc\">";
						//Si el nivel coincide con el valor se mostrara como predefinido
					}?>
                    <option value="0" <?php if($nivel == 0) echo "selected"; ?>>Super-Admin</option>
                    <option value="1" <?php if($nivel == 1) echo "selected"; ?>>Administrador</option>
                    <option value="2" <?php if($nivel == 2) echo "selected"; ?>>War Arranger</option>
                	<option value="3" <?php if($nivel == 3) echo "selected"; ?>>Miembro</option>
                    </select>
                  </label>
                  <?php //Esto que vemos aqui evitara que la BD quede en blanco por falta de datos. De este modo si un usuario que se edita a si mismo no tiene poderes para tocar este campo este campo se enviara con la misma informacion que a sido recogida de la BD. Cuando no ponia esto y mostraba un campo deshabilitado este no se recogia en el Formulario POST. Se que existe la opcion de READ ONLY pero quise hacerlo asi pues ya tenia la clase creada y todo. ?>
                  <?php if($propio == 1 && $_SESSION['level'] >= 2) echo "<input name=\"level\" type=\"hidden\" id=\"level\" value=\"$nivel\"/>"; ?>
                  </td>
                  <td width="5%">&nbsp;</td>
        </tr>
        <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Equipo y Rango</td>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">
                  <label>
                  E:
				  <?php 
				  //Esta inyeccion de codigo PHP corresponde a un formulario select que se crea completmanete dinamicamente y que tiene en cuenta las reestricciones de nivel y las diferentes opcion de SHOW o EDIT.
					$q_equipo = mysql_query("select distinct equipo as nombre from ew_users where equipo <> '' order by equipo",$id_connect);
				    if($_SESSION['level'] <= 1 && $show != 1) echo "<select name=\"equipo\" class=\"tex_input_acc\">";
					else 
					{
						if($show == 1) echo "<select name=\"equipo\" disabled class=\"tex_input_acc\" style=\"background:#FFFFFF\">";
						else echo "<select name=\"equipo\" disabled class=\"tex_input_acc\">";
					} 
                    for($i=0;$i<mysql_num_rows($q_equipo);$i++)
					{
						$valor = mysql_result($q_equipo,$i,'nombre');
						if(strcmp($equipo,$valor)==0) echo "<option value=\"$valor\" selected >$valor</option>";
						else echo "<option value=\"$valor\">$valor</option>";
					}
					mysql_free_result($q_equipo);
					if($propio == 1 && $_SESSION['level'] >= 2) echo "<input name=\"equipo\" type=\"hidden\" id=\"equipo\" value=\"$equipo\"/>";
					?></select>
                  </label>
                  <label>
                  R:
                  <?php
					$q_rangos = mysql_query("select distinct rango from ew_users where rango <> '' order by rango",$id_connect);
				    if($_SESSION['level'] <= 1 && $show != 1) echo "<select name=\"rango\" class=\"tex_input_acc\">";
					else 
					{
						if($show == 1) echo "<select name=\"rango\" disabled class=\"tex_input_acc\" style=\"background:#FFFFFF\">";
						else echo "<select name=\"rango\" disabled class=\"tex_input_acc\">";
					} 
                    for($i=0;$i<mysql_num_rows($q_rangos);$i++)
					{
						$valor = mysql_result($q_rangos,$i,'rango');
						if(strcmp($rango,$valor)==0) echo "<option value=\"$valor\" selected >$valor</option>";
						else echo "<option value=\"$valor\">$valor</option>";
					}
					mysql_free_result($q_rangos);
					if($propio == 1 && $_SESSION['level'] >= 2) echo "<input name=\"rango\" type=\"hidden\" id=\"equipo\" value=\"$rango\"/>";
					?></select>
            </label></td>
                  <td width="5%">&nbsp;</td>
        </tr>
                <tr>
                  <td width="30%" align="center">&nbsp;</td>
                  <td width="30%" align="left"></td>
                  <td width="5%">&nbsp;</td>
        </tr>
                <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Nick</td>
            <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="apodo" type="text" class="tex_input_acc" id="textfield8" value="<?php echo "$apodo"; ?>" size="35" width="100%" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> />
                  </label></td>
                  <td width="5%">&nbsp;</td>
        </tr>
                <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Nombre</td>
            <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="nombre" type="text" class="tex_input_acc" id="textfield8" value="<?php echo "$nombre"; ?>" size="35" width="100%" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> />
                  </label></td>
                  <td width="5%">&nbsp;</td>
        </tr>
                <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Apellidos</td>
            <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="apellidos" type="text" class="tex_input_acc" id="textfield8" value="<?php echo "$apellidos"; ?>" size="35" width="100%" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> />
                  </label></td>
                  <td width="5%">&nbsp;</td>
        </tr>
                <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Fecha de Nacimiento</td>
            <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="nacimiento" type="text" class="tex_input_acc" id="f_date_a" value="<?php echo "$nacimiento"; ?>" size="35" width="100%" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> />
                  </label></td>
                  <td width="5%">&nbsp;</td>
        </tr>
                <tr>
                  <td align="center" class="letra_clara_fondo_oscuro-">Localidad</td>
                  <td align="left" class="letra_clara_fondo_oscuro-"><label>                    <input name="localidad" type="text" class="tex_input_acc" id="textfield8" value="<?php echo "$localidad"; ?>" size="35" width="100%" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> />
                  </label></td>
                  <td width="5%">&nbsp;</td>
                  <td width="35%" align="center" valign="middle"><b>H:145 * W:185</b></td>
        </tr>
                <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Provincia</td>
                  <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="provincia" type="text" class="tex_input_acc" id="textfield8" value="<?php echo "$provincia"; ?>" size="35" width="100%" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> />
                  </label></td>
                  <td width="5%">&nbsp;</td>
                  <td width="35%" align="center" valign="middle"></td>                  
        </tr>
        <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Email</td>
            <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="email" type="text" class="tex_input_acc" id="textfield8" value="<?php echo "$email"; ?>" size="35" width="100%" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> />
                  </label></td>
                  <td width="5%">&nbsp;</td>
                  <td width="35%">&nbsp;</td>
        </tr>
        <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Telefono</td>
                  <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="telefono" type="text" class="tex_input_acc" id="textfield8" value="<?php echo "$telf"; ?>" size="35" width="100%" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> />
                  </label></td>
                  <td width="5%">&nbsp;</td>
                  <td width="35%">&nbsp;</td>
        </tr>
        <tr>
            <td width="30%" align="center">&nbsp;</td>
                  <td width="30%" align="left">&nbsp;</td>
                  <td width="5%">&nbsp;</td>
                  <td width="35%">&nbsp;</td>
        </tr>
                <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Web</td>
            <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="web" type="text" class="tex_input_acc" id="textfield8" value="<?php echo "$web"; ?>" size="35" width="100%" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> />
                  </label></td>
                  <td width="5%">&nbsp;</td>
                  <td width="35%" rowspan="4" align="center" valign="middle">
               	  <?php if($propio == 1 || $_SESSION['level'] <= 1 && $show != 1) {?> <table border="0">
                    	<tr><td align="center" valign="middle"><input type="submit" value="Actualizar" name="upuser" id="upuser"></td>
                    	</tr>
                        <tr><td align="center"><input type="reset" value="Reset"></td>
                        </tr>
                  	</table><?php } ?>                  </td>
        </tr>
                <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">STEAM_X:X:XX</td>
            <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="steamid" type="text" class="tex_input_acc" id="textfield8" value="<?php echo "$steamid"; ?>" size="35" width="100%" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?>/>
                  </label></td>
                  <td width="5%">&nbsp;</td>
        </tr>
                
                <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Descripcion (max. 255)</td>
                  <td width="30%" align="left" class="letra_clara_fondo_oscuro-">
                  <label>
                  <textarea name="descripcion" cols="26" rows="3" wrap="virtual" class="tex_input_acc" id="descripcion" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> onBlur="clickrecall(this,'<?php echo "$descripcion"; ?>')" onClick="clickclear(this,'<?php echo "$descripcion"; ?>')" width="100%"><?php echo "$descripcion"; ?></textarea>
                  </label></td>
                  <td width="5%">&nbsp;</td>
    </tr>
    <tr>
                  <td width="30%" align="center" class="letra_clara_fondo_oscuro-">Imagen</td>
                  <td width="30%" align="left" class="letra_clara_fondo_oscuro-"><label>
                    <input name="imagen" type="text" class="tex_input_acc" id="textfield8" value="<?php echo "$imagen"; ?>" size="35" width="100%" <?php if($show == 1) echo "disabled=\"disabled\" style=\"background:#FFFFFF\""; ?> />
                  </label></td>
                  <td width="5%">&nbsp;</td>
                  <td width="35%">&nbsp;</td>
        </tr>
</table>
    </form></td>
    <td>&nbsp;</td>
  </tr>
</table>
<?php
include "footer_inicial.php";
include "footer.php";
?>
<script type="text/javascript">
    function catcalc(cal) {
        var date = cal.date;
        //var time = date.getTime()
        var time = '22:00'
		// use the _other_ field
	}
    Calendar.setup({
        inputField     :    "f_date_a",   // id of the input field
        ifFormat       :    "%d/%m/%Y",       // format of the input field
        showsTime      :    false,
        timeFormat     :    "24",
        onUpdate       :    catcalc
    });
</script>

</body>

</html>