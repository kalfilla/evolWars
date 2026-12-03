<?php include('includes/global_security.php'); ?>
<?php
	$title_section = "Teams";
	switch($action){
		case "create":
			$title_section .= " - Create";
			require_once('screen/teams/add.php');
			break;
		case "edit":
		default:
			redirect();
			break;
	}
?>