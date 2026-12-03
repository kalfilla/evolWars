<?php require_once('includes/global_functions.php'); ?>
<?php
//No incluiremos el modulo de seguridad si estamos realizando la validación de usuario o el changelog.
if($reqCode=="validateLogin" || $reqCode=="changelog"){
	require_once('includes/global_functions.php');
	require_once('includes/global_variables.php');
} else {
	require_once('includes/global_security.php');
}
require_once('includes/bd/class.bd.php');
/*
* Pàgina global del WebService
* Esta página contendrá los métodos que se llamaran desde la aplicación
* Para acceder a ella tendrás que estar correctamente loggeado
* Parámetros:
*	-reqCode: este parámetro es el que definirá que función ejecutaremos
*	-[otros parámetros]: se definiran a nivel de función.
* El parametro de la función sera accesible tanto por POST como por GET (siempre preferible por POST)
*/
switch($reqCode){
	case "changelog":
		$changelog = leerFichero("changelog.txt");
		for($i=0; $i<count($changelog);$i++){
			echo($changelog[$i]);
			echo("<br />");
		}
		break;
	case "users":
		/******************INCLUDES ESPECIFICOS *************************/
		/******************************************************************/
		switch($action){
			case "create":
				//No funciona pq el setByForm recoge las variables a traves del post y no del get.
				//http://localhost/evolWars/evolWars_WS.php?PHPSESSID=151e2bef1647826c22d2eeb11052c6f3&_apellido1=&_apellido2=&_comunidad=&_level=-1&_nacimiento=&_nick=&_nombre=&_passwordMD5=5fedbb89a1c0d795ee5a41e3b28193f6&_poblacion=&_provincia=&_pwd=contr&_rango=-1&_squad=-1&_login=admin&action=create&formCreateUser=378&reqCode=users
				if(isset($_POST['formCreateUser'])){
					$user = new userDAO(new cBD());
					$user->setByForm();
					echo $user->saveOrUpdate(null);
				}
				break;
			default:
				echo $action;
				echo encoding("No hemos encontrado la acción que deseas ejecutar");
				break;
		}
		break;
	case "validateLogin":
		debug(session_name()."=".session_id());
		$doLogin = false;
		if(isset($_REQUEST['Login'])){
			if(isset($_REQUEST['_user']) && isset($_REQUEST['_passwordMD5'])){
				$doLogin = true;
			}
		}
		if($doLogin){
			debug("doLogin: True");
			$user = $_REQUEST['_user'];
			$pass = $_REQUEST['_passwordMD5'];
			debug("instanciem login");
			$login = new cLogin($user,$pass,new cBD());
			debug("login instanciat");
			if($login->doLogin()){
				debug("tenemos Login");
				debug("probamos el user: ".$_SESSION['user']->getPass());
				if(isset($_REQUEST['_persistance'])&&$_REQUEST['_persistance']=="on"){
					$cookie= new cCookies($_REQUEST['_user'],new cBD());
					if(!$cookie->GenerarCookie()){
						echo "noCookie";
						return false;
					}
				}
				echo "true";
			} else {
				debug("El login da error");
				echo "false";
			}
		} else{ echo "false"; return false; }
		break;
	case "logoff":
		$_SESSION["valid"]=false;
		$_SESSION["user"]=NULL;
		session_write_close();
		$cookie= new cCookies("noUserGoodByeBoy",new cBD());
		if(!$cookie->LimpiarCookie()){
			echo "noCookie";
			return false;
		}
		break;
	case "squads":
		/******************INCLUDES ESPECIFICOS *************************/
		require_once('includes/squad/dao.squad.php');
		/******************************************************************/
		switch($action){
			case "create":
			if(isset($_POST['formCreateSquad'])){
				$squad = new squadDAO(new cBD());
				$squad->setByForm();
				echo $squad->saveOrUpdate(null);
				}
				break;
			default:
				echo $action;
				echo encoding("No hemos encontrado la acción que deseas ejecutar");
				break;
		}
		break;
	case "teams":
		/******************INCLUDES ESPECIFICOS *************************/
		require_once('includes/team/dao.team.php');
		/******************************************************************/
		switch($action){
			case "create":
			if(isset($_POST['formCreateTeam'])){
				$team = new teamDAO(new cBD());
				$team->setByForm();
				echo $team->saveOrUpdate(null);
				}
				break;
			default:
				echo $action;
				echo encoding("No hemos encontrado la acción que deseas ejecutar");
				break;
		}
		break;
	default:
		echo $reqCode;
		echo encoding("No hemos encontrado la función que deseas ejecutar");
		break;
}
?>
