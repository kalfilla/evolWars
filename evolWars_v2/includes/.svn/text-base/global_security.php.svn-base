<?php require_once('includes/global_functions.php'); ?>
<?php require_once('includes/global_variables.php'); ?>
<?php
debug("Validamos la session");
if(!isset($_SESSION['valid'])){ //Si no tenemos ningun tipo de session
	//Guardamos la URL que a picado el usuario, asi como los parametros del post y del get (request)
	if(isset($_COOKIE['EWCCC'])){
		$cookie = new cCookies(null,new cBD);
		if($cookie->comprobarCookie($_COOKIE['EWCCC'])) {
			redirect("home.php");
		} else {
			redirect();
		}
	} else {
		redirect();
	}
} else if($_SESSION['valid']==true){ //Si tenemos session, validamos que sea valida
	if (ValidaSTR(strstr($_SERVER["REQUEST_URI"], "index.php"))){
		redirect("home.php");
		echo $_SERVER["REQUEST_URI"]."<br />".strstr($_SERVER["REQUEST_URI"], "index.php");

	}
} else { //No tenemos nada
	redirect("index.php");
}
?>