<?php require_once('includes/global_variables.php'); ?>
<?php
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
spl_autoload_register(function ($clase) {
	if(substr($clase,strlen($clase)-1,strlen($clase))=="M"){
		$clase = strtolower(substr($clase,0,strlen($clase)-1));
		require_once __DIR__.'/'.$clase.'/model.'.$clase.'.php';
	} else if(substr($clase,strlen($clase)-3,strlen($clase))=="DAO"){
		$clase = strtolower(substr($clase,0,strlen($clase)-3));
		require_once __DIR__.'/'.$clase.'/dao.'.$clase.'.php';
	} else if(substr($clase,0,1)=="c"){
		$clase = strtolower(substr($clase,1,strlen($clase)-1));
		require_once __DIR__.'/'.$clase.'/class.'.$clase.'.php';
	} else if($clase == "global_variables"){
		require_once 'includes/global_variables.php';
	} else if($clase == "global_functions"){
		require_once 'includes/global_functions.php';
	}
});
session_start();

/************ Carga del parametro de sección ******************/
/**************************************************************/
if(isset($_REQUEST['action'])){ $action = $_REQUEST['action']; }
if(isset($_REQUEST['reqCode'])){ $reqCode = $_REQUEST['reqCode']; }
/**************************************************************/

//Recupera un fichero y lo prepara para ser expuesto en formato Web
function leerFichero($ruta){
	$i = 0;
	$fichero = array();
	$file = fopen($ruta, "r") or exit("No hemos podido acceder al fichero de changelog");
	while(!feof($file)){
		$fichero[$i] = encoding(fgets($file));
		if(!(strlen(trim($fichero[$i]))>0)){
			$fichero[$i] = "<br />";
		}
		$i++;
	}
	fclose($file);
	return $fichero;
}
/**
 * Redirige por defecto al index de la aplicación o a la URL deseada
 * @param String URL
 */
function redirect($url = ""){
	if(!validaSTR($url)){
		$url="index.php";
	}
	if (!ValidaSTR(strstr($_SERVER["REQUEST_URI"], $url))){
		header("Location: ".$url);
		$redirectCode = "";
		$redirectCode = "<script type=\"text/javascript\" language=\"javascript\">\n";
		$redirectCode .= "\tlocation.href=\"".$url."\";\n";
		$redirectCode .= "</script>";
		die($redirectCode);
	}
}
//Función para codificar los carácteres como por ejemplo ó en -> &oacute;
function encoding($texto){
	return htmlentities($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'ISO-8859-1');
}
//Función que devuelve true o false si la string contiene algo o no
function validaSTR($str){
	if(isset($str)){
		if(strlen(trim((string) $str))>0){
			return true;
		} else {
			return false;
		}
	} else {
		return false;
	}
}
function validarSTR($str){
	return validaSTR($str);
}
//Funcion para debugar cosas, cuando estemos en produccion se comenta y listo
function debug($str){
	global_functions::debug($str);
}
function debugBD($str){
	global_functions::debugBD($str);
}
function includeHead(){include('screen/skeleton/01_head.php');}
function includeHeadBody(){include('screen/skeleton/02_head_body.php');}
function includeHeadBodyLogin(){include('screen/skeleton/02_head_body_login.php');}
function includeBodyFooter(){include('screen/skeleton/03_body_footer.php');}
function includeEndHtml(){include('screen/skeleton/04_end_html.php');}
/**
 * @author w0_0w
 * Classe con los metodos globales.
 */
class global_functions{
	private $tenemosBD = false;
	private $BDobj = null;
	
	public static function getBD() {
		if(!tenemosBD){
			$BDobj = new cBD();
			$tenemosBD = true;
		}
		return $BDobj;
	}
	/**
	 *
	 * @param $strSQL = Consulta SQL que ejecutará, requiere que devuelva una ID y el Valor de esta
	 * @param $id = id y name, atributos HTML del tag select
	 * @param $class = clase que aplicaremos al select
	 * @param $inLineStyle = estilos que le podamos añadir a un select style=""
	 * @param $selected = valor seleccionado por defecto
	 * @param $seleccionar = muestra o no el mensaje de seleccionar en primer lugar
	 * @param $adds = otros añadidos
	 * @return string con el select
	 */
	//print(global_functions::pintarSelect("select `squads_id` as `id`, `squads_nombre` as `nombre` from `ew_squads` where `squads_baja` = 0","_squad","","","",true,""));
	public static function pintarSelect(/*string*/ $strSQL,/*string*/ $id,/*string*/ $class,/*string*/ $inLineStyle,/*string*/ $selected,/*boolean*/ $seleccionar,/*string*/ $adds){
		$selectSTR = "";
		$con = new cBD(); 
		$selectSTR .= "<select id=\"".$id."\" name=".$id." style=\"".$inLineStyle."\" class=\"".$class."\" ".$adds.">\n";
		if($seleccionar) $selectSTR .= "<option value=\"-1\">Seleccionar</option>\n";
		if ($result = $con->consultarSQL($strSQL)) {
			while($obj = $result->fetch_object()){
				$id=$obj->id;
				$valor=$obj->nombre;
				if(ValidarSTR($selected) && (strcmp($valor,$selected)==0)){
					$selectSTR .= "<option value=\"".$id."\" selected=\"selected\">".encoding($valor)."</option>\n";
				} else {
					$selectSTR .= "<option value=\"".$id."\">".encoding($valor)."</option>\n";
				}
			}
		}
		return $selectSTR . "</select>";
	}
	public static function debug($str){
		 //echo "<div>".$str."</div>";
	}
	public static function debugBD($str){
		//echo "<div>".$str."</div>";
	}
}

?>