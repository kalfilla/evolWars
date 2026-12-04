<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
	<!-- end #mainContent -->
	</div>
	<!-- Este elemento de eliminación siempre debe ir inmediatamente después del div #mainContent para forzar al div #container a que contenga todos los elementos flotantes hijos -->
	<!-- inicio #footer -->
	<div id="footer">
		<p class="back-to-index"><a href="http://localhost:8081/index.php">Volver al indice</a></p>
		<?php //Este fichero se ejecuta dentro del ambito global, por lo tanto no hemos de puntear. ?>
		<?php include('footer.php'); ?>
	</div>
		<!-- end #footer -->
	</div>
	<!-- end #container -->
	<!-- inicio #parte oculta -->
	<div id="div_ocult" style="display: none">
	
	