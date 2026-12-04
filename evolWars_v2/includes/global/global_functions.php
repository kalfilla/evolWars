<?php
require_once __DIR__.'/global_variables.php';
require_once __DIR__.'/../../bd/connection.php';
header('Content-Type: text/html; charset=UTF-8');
/*
 * Funciones globales php y funciones de ejecución automática
 * Iniciamos una session para el usuario que entra por primera vez al evolWars, o la recuperamos automáticamente.
 */
/************ MANEJO DE LA SESSION Y DE LAS CLASES REQUERIDAS******************/
/*
 * En caso de ser necesario este comando cargará automáticamente las clases que, pese a no estar incluidas son necesarias para la correcta visualización de la pagina
 * Por ejemplo en la variable de session, guardamos un objeto tipo user, para la correcta recuperación necesitaremos tener cargada la clase y para cargar la clase deberemos incluir el archivo mode.user.php
 * ES DE VITAL IMPORTANCIA MANTENER LA NOMENCLATURA DE ARCHIVO PUES SINO EL AUTOLOAD NO FUNCIONARÁ
 * Nomenclatura de archivos:
 * 	- Los modelos de base de datos (objetos planos, solo contienen campos ex. clase usuario [userM]) deberán nombrarse:
 *		-> model.XXX.php (ex. model.user.php) -> contendrá la clase userM
 *	- Las capas de conexión a la base de datos (Manejadores de los modelos) contienen los DAO (DataBase Access Objects)
 *		-> dao.XXX.php (ex. dao.user.php) -> contendrá la clase userDAO
 */
spl_autoload_register(static function (string $class): void {
	if (preg_match('/^([a-z]+)(M|DAO)$/D', $class, $match)) {
		[, $entity, $suffix] = $match;
		$kind = $suffix === 'M' ? 'model' : 'dao';
		$path = __DIR__.'/../../bd/'.$entity.'/'.$kind.'.'.$entity.'.php';
		if (is_file($path)) require_once $path;
	} elseif (in_array($class, ['cLogin', 'cCookies'], true)) {
		$name = strtolower(substr($class, 1));
		require_once __DIR__.'/../../logic/class.'.$name.'.php';
	}
});
if (!defined('EVOLWARS_STATELESS')) {
	session_start([
		'use_strict_mode' => 1,
		'cookie_httponly' => true,
		'cookie_samesite' => 'Lax',
		'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
	]);
}

/************ Carga del parametro de sección ******************/
/**************************************************************/
/**************************************************************/

//Recupera un fichero y lo prepara para ser expuesto en formato Web
function leerFichero(string $ruta): array
{
	$lines = file($ruta, FILE_IGNORE_NEW_LINES);
	if ($lines === false) throw new RuntimeException('Changelog unavailable.');
	return array_map(static fn(string $line): string => trim($line) === '' ? '<br />' : encoding($line), $lines);
}

function redirect(string $url = "/login"): never
{
	header("Location: ".$url);
	exit;
}

function hasAuthenticatedSession(): bool
{
	return ($_SESSION["valid"] ?? false) === true && ($_SESSION["user"] ?? null) instanceof userM;
}
//Función para codificar los carácteres como por ejemplo ó en -> &oacute;
function encoding(string $texto): string
{
	return htmlentities($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function includeHead(): void { require 'screen/skeleton/01_head.php'; }
function includeHeadBody(): void { require 'screen/skeleton/02_head_body.php'; }
function includeHeadBodyLogin(): void { require 'screen/skeleton/02_head_body_login.php'; }
function includeBodyFooter(): void { require 'screen/skeleton/03_body_footer.php'; }
function includeEndHtml(): void { require 'screen/skeleton/04_end_html.php'; }
