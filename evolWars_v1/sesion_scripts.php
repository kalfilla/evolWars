<?php
/*
AUTOR: KaL_Fa(kalfilla@gmail.com)
NOMBRE DEL SCRIPT: SESSION_scripts.PHP
FUNCIÓN: carga algunas funciones javascript
USO: INCORPORAR LA SENTENCIA 'include "sesion_scripts.php"' ANTES DE CUALQUIER OTRO CÓDIGO
*/
?>
<SCRIPT LANGUAGE="JavaScript">
<!--
function refrescar() {
	opener.location.reload(true);
	self.close();
    return false;
}
//-->
</SCRIPT>
<script type="text/javascript">
function clickclear(thisfield, defaulttext) {
if (thisfield.value == defaulttext) {
thisfield.value = "";
}
}
function clickrecall(thisfield, defaulttext) {
if (thisfield.value == "") {
thisfield.value = defaulttext;
}
}
</script>