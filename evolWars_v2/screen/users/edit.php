<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<?php
	/* Cargaremos un objeto usuario
	 * Este PHP funciona juntamente con el users.php
	 */
	$userId = ($_REQUEST["userId"] ?? $_SESSION["user"]->getId()); //Recuperamos la id
	$userDao = new userDAO(new cBD()); //Cargamos el Dao
	if (!$userDao->load($userId)){ // Cargamos el objeto, si va mal tenemos el IF
		$isUser = false;
	} else {
		$isUser = true;
	}
	$user = $userDao->get();
	// Hemos acabado de procesar la logica de la pantalla EDIT como tal
	// incluimos el formulario standar de creación al que le hemos añadido los values
	include('screen/users/add.php');
 ?>