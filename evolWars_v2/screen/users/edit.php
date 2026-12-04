<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<?php if ($isUser) {
	require 'screen/users/add.php';
	return;
} ?>
<?php includeHeadBody(); ?>
<p>User not found.</p>
<?php includeBodyFooter(); ?>
<?php includeEndHtml(); ?>
