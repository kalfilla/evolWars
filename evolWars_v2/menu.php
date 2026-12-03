<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>

<div>
<div id="wrap">
		<table cellpadding="0" cellspacing="0" style="width: 100%">
			<tr>
				<td>
					<img src="images/evolwars.png" alt="evolWars 2.0b"/>
				</td>
				<td>
					<div id="main-handle">
						<ul id="main-nav">
							<!-- Atención al enlace directo, copiar esta linia -->
							<li><a class="main-link solo" href="home.php">Home</a></li>
							<!-- ^ Atención al enlace directo, copiar esta linia ^ -->
							<li><a id="Users_menuBar" class="main-link" href="#?Users">Users</a>
								<ul id="sub-links" class="sub-links">
									<li><a class="main-link" href="users.php?action=create">Add User</a></li>
									<li><a class="main-link" href="users.php?action=edit">Edit User</a></li>
									<li><a class="main-link" href="users.php?action=remove">Remove User</a></li>
									<li><a class="main-link" href="users.php?action=list">View Users</a></li>
									
								</ul>
							</li>
							<li><a id="Teams_menuBar" class="main-link" href="#?Teams">Teams</a>
								<ul id="sub-links" class="sub-links">
									<li><a class="main-link" href="teams.php?action=create">Add Team</a></li>
									<li><a class="main-link" href="teams.php?action=edit">Edit Team</a></li>
									<li><a class="main-link" href="teams.php?action=remove">Remove Team</a></li>
									<li><a class="main-link" href="teams.php?action=list">View Teams</a></li>
									
								</ul>
							</li>
							<li><a id="Squads_menuBar" class="main-link" href="#?Squads">Squads</a>
								<ul id="sub-links" class="sub-links">
									<li><a class="main-link" href="squads.php?action=create">Add Squad</a></li>
									<li><a class="main-link" href="squads.php?action=edit">Edit Squad</a></li>
									<li><a class="main-link" href="squads.php?action=remove">Remove Squad</a></li>
									<li><a class="main-link" href="squads.php?action=list">View Squads</a></li>
									
								</ul>
							</li>
							<li><a id="Events_menuBar" class="main-link" href="#?Eventos">Events</a>
								<ul id="sub-links" class="sub-links">
									<li><a class="main-link" href="#?Squads">Add Event</a></li>
									<li><a class="main-link" href="#?Squads">Edit Event</a></li>
									<li><a class="main-link" href="#?Squads">Remove Event</a></li>
									<li><a class="main-link" href="#?Squads">View Events</a></li>
									
								</ul>
							</li>
							<li><a class="main-link solo" href="logoff.php">Logoff</a></li>
							<li id="closeMenuButton"  style="width: 20px; display: none;"><a class="close" title="Click para cerrar el menu" href="#">X</a></li>
							<li id="closeMenuButtonFake" style="width: 20px;"><a href="#nothing">X</a></li>
						</ul>
					</div>
				</td>
			</tr>
		</table>
		<!-- End roundfg -->
	<!-- End main-handle-->
</div>
<!-- End wrap -->
<div id="sub-link-bar"> </div>
</div>
