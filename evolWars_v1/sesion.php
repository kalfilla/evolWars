<?
/*
AUTOR: Hr0d1C(Pr0xNT4@hotmail.com)
FECHA: 14/05/06
NOMBRE DEL SCRIPT: SESSION.PHP
FUNCIÓN: SE ENCARGA DE INICIALIZAR LAS SESIONES
USO: INCORPORAR LA SENTENCIA 'include "sesion.php"' ANTES DE CUALQUIER OTRO CÓDIGO
MODIFIED by KaL_Fa(kalfilla@gmail.com)
*/

//inicializa sesión
@session_start();

//Función que controla el acceso a las páginas protegidas
function acceso()
{
	if(@$_SESSION['acceso'] != TRUE)
	{
		print("
		<script language=javascript>
		location.href='index.php'
		</script>
		");
	}
}

//Función que carga en la ventana actual una nueva página web (redirecciona) especificada por parámetro
function GoTo($target)
{
	if(strstr($target,"http://"))$target = "index.php";
	print("
	<script language=javascript>
	location.href='$target'
	</script>
	");
}
//funcion que nos abrira una ventana emergente
function ventana($target,$nombre,$w,$h)
{
	$ancho = (768/2)-($h/2);
	$alto = (1024/2)-($w/2);
	printf("
	window.open('$target','$nombre','width=$w,height=$h,left=$alto,top=$ancho')
	");
}
function ventana2($target,$nombre,$w,$h)
{
	$ancho = (768/2)-($h/2);
	$alto = (1024/2)-($w/2);
	printf("
	<script language=javascript>
	window.open('$target','$nombre','width=$w,height=$h,left=$alto,top=$ancho')
	</script>
	");
}

//Función que muestra un aviso Javascript
function Info($target)
{
	print("
	<script language=javascript>
	alert('$target');
	</script>
	");
}

//Función que comprueba que un email tenga un formato válido (acepta subdominios)
function valida_mail($mail)
{
    if (ereg("^[_a-zA-Z0-9-]+(\.[_a-zA-Z0-9-]+)*@+([_a-zA-Z0-9-]+\.)*[a-zA-Z0-9-]{2,200}\.[a-zA-Z]{2,6}$", $mail ) ) return true; 
    else return false; 
}

//Inicializa la conexión a la bbdd
include_once "conexion.php";
?>