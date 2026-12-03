<?php //Atenciónn no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es" dir="ltr">
<head lang="es" dir="ltr">
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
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
<link href="css/plugins.css" rel="stylesheet" type="text/css" />
<script language="javascript" type="text/javascript" src="js/jquery-1.3.2.js"></script>
<script language="javascript" type="text/javascript" src="js/jquery-ui-1.7.2.custom.min.js"></script>
<script language="javascript" type="text/javascript" src="js/jquery-impromptu.2.7.min.js"></script>
<script language="javascript" type="text/javascript" src="js/jquery.form.js"></script>
<script language="javascript" type="text/javascript" src="js/ui.selectmenu.js"></script>
<script language="javascript" type="text/javascript" src="js/jquery.metadata.js"></script>
<script language="javascript" type="text/javascript" src="js/jquery.hoverIntent.js"></script>
<script language="javascript" type="text/javascript" src="js/ew.general.js"></script>
<script language="javascript" type="text/javascript">
	$(document).ready(function(){
		$('#changelog').click(function(){
			$.prompt('<div id="div_changelog_show"><p>Cargando datos...</p></div>',{prefix:'chlog'});
			$.ajax({
				type: "POST",
				url: "evolWars_WS.php",
				data: "reqCode=changelog",
				cache: false,
				success: function(msg){
					$('#div_changelog_show').html('<p>'+msg+'</p>');
				},
				error: function(XMLHttpRequest, textStatus, errorThrown){
				}
			});
		});
		//Al seleccionar un input este selecciona todo su contenido
		$('input').focus(function(){ $(this).select(); });
		//Cargamos los select "tunned"
		$('select').selectmenu();
		$('input:reset').click(function(){
			$('select').each(function(){
				$(this).val(-1);
			});
		});
		//MENU
		$("#main-nav li a.main-link").click(function(){
			if($(this).attr("class").indexOf("solo") != -1) return true;
			//$("#main-nav li a.close").fadeIn('fast');
			$("#main-nav li a.main-link").removeClass("active");
			$(this).addClass("active");
			$("#sub-link-bar").animate({ height: "20px" });
			$("#main-handle").css("-moz-border-radius","0").css("-webkit-border-radius","0");
			$(".sub-links").fadeOut();
			$(this).siblings(".sub-links").fadeIn();
			$('#closeMenuButton').css("display","inline");
			$('#closeMenuButtonFake').css("display","none");
		});
		$("#main-nav li a.close").click(function(){
			$("#main-nav li a.main-link").removeClass("active");
			$("#sub-links").fadeOut('fast');
			$("#sub-link-bar").animate({ height: "0px" });
			$(".sub-links").fadeOut('fast');
			$("#main-handle").css("-moz-border-radius","0 0 3px 3px").css("-webkit-border-radius","0 0 3px 3px");
			$('#closeMenuButtonFake').css("display","inline");
			$('#closeMenuButton').css("display","none");
		});
	});
</script>
<!--[if IE]>
<style type="text/css">
	.bodyClass #mainContent { zoom: 1; padding-top: 15px; }
	.hDivisor { margin: 5px 0 10px; padding-top: 10px; height: 3px; }
	.espacio { font-size: 0.9em; margin: 0px 0 0px; padding-top: 5px; text-align: center; vertical-align: bottom; width: 100%; }
</style>
<![endif]-->
