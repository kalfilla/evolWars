<?php include('includes/global_variables.php'); ?>
<?php include('includes/global_functions.php'); ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es" dir="ltr">
<head lang="es" dir="ltr">
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>
<?php
	echo $title;
	if(strlen($title_section)>0){
		print(" - ");
		echo $title_section;
	}
?>
</title>
<link href="css/mainLayout.css" rel="stylesheet" type="text/css" />
<link href="css/plugins.css" rel="stylesheet" type="text/css" />
<script language="javascript" type="text/javascript" src="js/jquery-1.3.2.js"></script>
<script language="javascript" type="text/javascript" src="js/jquery-impromptu.2.7.min.js"></script>
<script language="javascript" type="text/javascript" src="js/mbMenu.min.js"></script>
<script language="javascript" type="text/javascript" src="js/jquery.metadata.js"></script>
<script language="javascript" type="text/javascript" src="js/jquery.hoverIntent.js"></script>
<script language="javascript" type="text/javascript">
	$(document).ready(function(){
		$('#changelog').click(function(){
			//var txt = $('#div_changelog').html();
			//$.prompt(txt,{prefix:'chlog'});
			$.prompt('<div id="div_changelog_show"><p>Cargando datos...</p></div>',{prefix:'chlog'});
			$.ajax({
				type: "POST",
				url: "evolWars_WS.php",
				data: "reqCode=changelog",
				cache: false,
				success: function(msg){
					//$.prompt('<div id="div_changelog_show"><p>'+msg+'</p></div>',{prefix:'chlog'});
					$('#div_changelog_show').html('<p>'+msg+'</p>');
				},
				error: function(XMLHttpRequest, textStatus, errorThrown){
				}                
			});
		});
		$(".myMenu").buildMenu({
			menuWidth:200,
			openOnRight:false,
			menuSelector: ".menuContainer",
			iconPath:"images/plugins/menu/ico/",
			hasImages:true,
			fadeInTime:100,
			fadeOutTime:300,
			adjustLeft:2,
			minZindex:"auto",
			adjustTop:10,
			opacity:.95,
			shadow:true,
			openOnClick:false,
			closeOnMouseOut:true,
			closeAfter:1000
		});
	});
	//this function get the id of the element that fires the context menu.	
	function testForContextMenu(el){
		if (!el) el= $.mbMenu.lastContextMenuEl;
		alert("the ID of the element is:   "+$(el).attr("id"));
	}
</script>
<!--[if IE]>
<style type="text/css"> 
/* coloque las reparaciones de css para todas las versiones de IE en este comentario condicional */
.bodyClass #mainContent { zoom: 1; padding-top: 15px; }
/* la propiedad zoom propia que se indica más arriba proporciona a IE el hasLayout que necesita para evitar diversos errores */
</style>
<![endif]-->
</head>
<body class="bodyClass">
<div id="container">
	<!-- inicio #header -->
	<div id="header">
		<div> <img src="images/evolwars.png" alt="evolWars 2.0b" />
			<div id="dadesUsuari"> <span>Welcome home: </span><b><?php echo $_SESSION['username']; ?></b> </div>
			
		</div>
		<div class="hDivisor"></div>
	</div>
	<!-- end #header -->
	<!-- inicio #mainContainer -->
	<div id="mainContent">
		<h1> mainContent </h1>
		<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec lobortis odio tempor dolor scelerisque egestas. Suspendisse rutrum libero at est pharetra a mattis elit faucibus. Phasellus mattis erat non ligula lacinia dignissim. Phasellus bibendum mollis adipiscing. Pellentesque faucibus metus eget ante placerat faucibus. Morbi a enim ac tortor hendrerit laoreet. Ut adipiscing vulputate dui et vehicula. Duis eget magna diam. Mauris convallis felis vel purus varius elementum. Fusce fringilla vehicula rutrum. Mauris nec justo quis orci aliquam laoreet. Integer ut mi quam.</p>
		<p> Curabitur ullamcorper congue scelerisque. Duis id mi sed enim pretium adipiscing sit amet eget purus. Donec auctor justo eu orci vulputate dignissim. Nulla vel auctor neque. Aenean vitae ligula vitae erat rhoncus vulputate. Vestibulum tristique cursus dolor sed pretium. Morbi volutpat tincidunt erat in sagittis. Sed mi quam, convallis non auctor vitae, placerat ut ipsum. Vestibulum suscipit sodales consectetur. Sed consectetur dui eu nulla consequat ac condimentum dolor aliquet. Sed tempus consectetur dui, sit amet congue elit dapibus id. Vivamus eros magna, dignissim porta posuere ac, pellentesque sed libero. Sed accumsan est sit amet lectus convallis imperdiet.</p>
		<p> Fusce at quam faucibus nunc elementum ultricies ut ac velit. Etiam pellentesque arcu sit amet leo fringilla volutpat. Maecenas consequat purus a ipsum laoreet rutrum. Pellentesque vel sem libero. Phasellus facilisis pulvinar est non hendrerit. Etiam vitae ligula nisl. Ut ut pharetra risus. Etiam et elementum quam. Nam eget odio eu tellus consequat dictum sit amet a nulla. Etiam adipiscing eleifend metus, non mattis justo rhoncus eu. Nam viverra massa vestibulum risus viverra sollicitudin. Vivamus auctor, risus vitae euismod eleifend, magna justo feugiat enim, nec commodo tellus lacus a lacus. In eleifend lacus ac ligula fermentum at mollis quam tristique. Vestibulum ante ipsum primis in faucibus orci luctus et ultrices posuere cubilia Curae; Duis in venenatis tortor. Suspendisse iaculis urna non quam fermentum convallis. </p>
		<p> Ut sit amet magna nunc, a ullamcorper massa. Duis ut lectus velit. Vestibulum eu nulla massa, eget interdum elit. Sed placerat laoreet ligula, in vehicula massa convallis sed. Aenean a lectus vitae erat tincidunt pretium. Nunc at diam quis tortor auctor vehicula ac vel orci. Nulla nulla tortor, tincidunt a hendrerit sed, hendrerit id enim. Duis lectus enim, iaculis non vestibulum eu, consequat a neque. In vitae risus eros, nec posuere ligula. Cras in sapien nunc, id laoreet nisi. Pellentesque tincidunt tellus eget risus convallis porta. Donec commodo tellus a magna scelerisque vulputate. </p>
		<p> Sed ac nibh at tortor fringilla pretium. In aliquam risus non velit lacinia a sodales quam consectetur. Nullam egestas dictum nisi non ultrices. Aenean ac nulla augue, a euismod nisi. Maecenas eros ante, porttitor eu porttitor eu, consequat pulvinar sapien. Curabitur eu nibh turpis, quis aliquet elit. Quisque aliquet lacus vel lacus pellentesque vel interdum augue luctus. Aenean ac lacus a nisl molestie aliquam. Proin in bibendum urna. Cras neque enim, sodales et venenatis nec, lacinia eget ante. Phasellus at magna mauris. Donec vel tellus leo. Nunc in mauris felis. Aliquam venenatis sagittis dui. Mauris nunc dui, commodo a placerat quis, consequat sit amet lacus. Curabitur suscipit nunc eget nulla tincidunt vehicula. Quisque eget scelerisque massa. Integer commodo orci diam. Fusce eu dapibus tellus. Nullam dolor nisi, congue pretium pulvinar blandit, fermentum a diam. </p>
		<!-- end #mainContent -->
	</div>
	<!-- Este elemento de eliminación siempre debe ir inmediatamente después del div #mainContent para forzar al div #container a que contenga todos los elementos flotantes hijos -->
	<!-- inicio #footer -->
	<div id="footer">
		<div class="hDivisor"></div>
		<div align="center">Organizador de Wars: <a class="link_verde" id="changelog" href="#?changelog" title="listado de cambios">evolWARS (ver 2.0b)</a> - by evol.Team</div>
		<div align="center">natural-evolUTION Team 2005-2009 | <a class="link_verde" href="http://www.natural-evolution.es" title="natural-evolUTION Team">http://www.natural-evolution.es</a></div>
		<div align="center">Basado en la versi�n 1.x realizada por <span class="negrita">Hr0d1C</span></div>
		<br />
	</div>
	<!-- end #footer -->
</div>
<!-- end #container -->
<!-- inicio #parte oculta -->
<div id="div_ocult" style="display: none">
</div>
<!-- end #parte oculta -->
</body>
</html>
