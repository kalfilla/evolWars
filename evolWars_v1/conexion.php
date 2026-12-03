<?
/*
AUTOR: Hr0d1C (Pr0xNT4@hotmail.com)
FECHA: 14/05/06
NOMBRE DEL SCRIPT: CONEXION.PHP
FUNCIÓN: CONECTA CON LA BASE DE DATOS SELECCIONADA. A PARTIR DE AQUÍ SE USARÁ $ID_CONNECT PARA REFERIRSE A ELLA.
USO: INSERTAR LA SENTENCIA 'include "conexion.php"' AL COMIENZO DE CADA PÁGINA QUE ACCEDA A LA BASE DE DATOS. 
EN NUESTRO CASO, LO INCLUIMOS EN SESSION.PHP YA QUE ÉSTA SE EJECUTA EN CADA PÁGINA.
*/

$servidor = "localhost"; //IP o nombre del servidor destino
$usuario = "evol"; //Usuario autorizado de la bbdd
$password = "creative2005"; //Contraseña a utilizar en la bbdd para $usuario
$bbdd = "natural"; //Nombre de la base de datos atacada
//Establecemos la conexión y obtenemos la ID de la conexión o muestra mensaje del error producido
$id_connect = MySQL_connect($servidor,$usuario,$password) or die("No se ha podido conectar: " . mysql_error()); 
MySQL_select_db($bbdd,$id_connect); //Seleccionamos la bbdd para comenzar a utilizarla
?>