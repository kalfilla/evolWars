<?php
	define('IN_MY_SITE', true);
	/******************INCLUDES ESPECIFICOS *************************/
	require_once('includes/global_functions.php');
	require_once('includes/global_variables.php');
	/******************************************************************/
	$_SESSION["valid"]=false;
	$_SESSION["user"]=NULL;
	$cookie= new cCookies("noUserGoodByeBoy",new cBD());
	$cookie->LimpiarCookie();
?>
<?php includeHead(); ?>
<meta HTTP-EQUIV="REFRESH" content="5; url=index.php">
<script type="text/javascript" language="javascript">
	setTimeout("location.href = 'index.php'",5000);
</script>
<?php includeHeadBody(); ?>
		<p style="text-align: center">
			Has desconectado del evolWars
			<br />
			En breves instantes seras redirigido...
		</p>
		<?php includeBodyFooter(); ?>
<?php includeEndHtml(); ?>
