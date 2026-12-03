<?php if (!defined('IN_MY_SITE')) define('IN_MY_SITE', true); ?>
<?php
/*
* Fichero de definición de variables es bueno definir aqui todas las variables que en algun momento del programa seran comunes
*/

class global_variables
{
	//Variables de configuración para la BBDD
	public static $bd_servidor;
	public static $bd_port;
	public static $bd_usuario;
	public static $bd_password;
	public static $bd_bbdd;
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

global_variables::$bd_servidor = getenv('PGHOST') ?: 'postgres';
global_variables::$bd_port = getenv('PGPORT') ?: '5432';
global_variables::$bd_usuario = getenv('PGUSER') ?: 'evolwars';
global_variables::$bd_password = getenv('PGPASSWORD') ?: '';
global_variables::$bd_bbdd = getenv('PGDATABASE') ?: 'evolwars';

$action = ""; //Variable que nos definirá que acción ejecutaremos dentro de cada sección del eW.
$reqCode = ""; //Variable de sección para el WebService
?>