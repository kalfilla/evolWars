<?php //Atenciónn no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es" dir="ltr">
<head lang="es" dir="ltr">
<base href="/" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>
<?php
	echo global_variables::$title;
	if(strlen(global_variables::$title_section)>0){
		echo (" - ".global_variables::$title_section);
	}
?>
</title>
<link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon"/>
<link href="css/mainLayout.css" rel="stylesheet" type="text/css" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link rel="stylesheet" href="/css/theme.css" />
<script src="/js/jquery-4.1.0.min.js" defer></script>
<script src="/js/app.js" defer></script>
