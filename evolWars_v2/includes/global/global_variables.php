<?php
if (!defined('IN_MY_SITE')) {
	define('IN_MY_SITE', true);
}
/*
* Fichero de definición de variables es bueno definir aqui todas las variables que en algun momento del programa seran comunes
*/

class global_variables
{
	//Variables de configuración para la BBDD
	public static string $bd_servidor;
	public static string $bd_port;
	public static string $bd_usuario;
	public static string $bd_password;
	public static string $bd_bbdd;
	public static string $bd_schema;
	//Variables de la página web
	public static string $title = "evolWars 2.0b";
	public static string $title_section = "";
}

global_variables::$bd_servidor = trim(getenv('PGHOST') ?: 'postgres');
global_variables::$bd_port = trim(getenv('PGPORT') ?: '5432');
global_variables::$bd_usuario = trim(getenv('PGUSER') ?: 'evolwars');
global_variables::$bd_password = trim(getenv('PGPASSWORD') ?: 'evolwars_dev');
global_variables::$bd_bbdd = trim(getenv('PGDATABASE') ?: 'evolwars_legacy');
global_variables::$bd_schema = trim(getenv('PGSCHEMA') ?: 'legacy_v2');

