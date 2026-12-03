<?php include('includes/global_security.php'); ?>
<?php
	$title_section = "Squads";
	switch($action){
		case "create":
			$title_section .= " - Create";
			require_once('screen/squads/add.php');
			break;
		case "edit":
		default:
			redirect();
			break;
	}
?>