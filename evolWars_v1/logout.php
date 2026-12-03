<?php
/*
AUTOR: Hr0d1C (Pr0xNT4@hotmail.com)
FECHA: 14/05/06
NOMBRE DEL SCRIPT: LOGOUT.PHP
DESCRIPCIÓN: CIERRA UNA SESSION, DESTRUYENDOLA POR COMPLETO Y REDIRECCIONA AL VISITANTE A LA TARGET.
*/

//Control de sesion
include_once "sesion.php";
//Control de acceso
@acceso();

//LIMPIAMOS LA SESSION
session_unset();

//A donde redirigimos al visitante...
$target = "logout2.php";
print("
<script language=javascript>
location.href='$target'
</script>
");
?>