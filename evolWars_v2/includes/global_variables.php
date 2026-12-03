<?php if (!defined('IN_MY_SITE')) define('IN_MY_SITE', true); ?>
<?php
/*
* Fichero de definición de variables es bueno definir aqui todas las variables que en algun momento del programa seran comunes
*/

class global_variables
{
	//Variables de configuración para la BBDD
	public static $bd_servidor = "natural-evolution.es"; //IP o nombre del servidor destino
	public static $bd_port = "3306"; //Dejar por defecto
	public static $bd_usuario = "ew_web"; //Usuario autorizado de la bbdd USAMOS EL USUARIO WEB, este solo puede ejecutar consultas/inserts/updates/deletes
	public static $bd_password = "ew_w4rs"; //ContraseÃ±a a utilizar en la bbdd para $usuario
	public static $bd_bbdd = "evol_evolwars"; //Nombre de la base de datos atacada
	//Variables para los parametros de los Statements de la bD
	public static $STATEMENT_TYPE_INTEGER =	'i';
	public static $STATEMENT_TYPE_DOUBLE =	'd';
	public static $STATEMENT_TYPE_STRING =	's';
	public static $STATEMENT_TYPE_BLOB =	'b';
	//Variable de control de la BD
	public static $haveCON = false;
	public static $CON = null;

	function __destruct() {
		$this->haveCON = false;
		$this->CON = null;
	}
	//Variables de la página web
	public static $title = "evolWars 2.0b";
	public static $title_section = "";
}

$action = ""; //Variable que nos definirá que acción ejecutaremos dentro de cada sección del eW.
$reqCode = ""; //Variable de sección para el WebService
?>