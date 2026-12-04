<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php require 'logic/menu.php'; ?>
<div class="site-header">
	<a href="/home"><img src="/images/evolwars.png" alt="evolWars" /></a>
	<?php include 'screen/users/welcome.php'; ?>
	<nav aria-label="Main navigation">
		<a href="/home">Home</a>
		<?php include 'screen/users/menu.php'; ?>
		<?php include 'screen/announcements/menu.php'; ?>
		<a href="/teams">Teams</a>
		<a href="/squads">Squads</a>
		<?php if ($userMenuAdmin): ?><a href="/masters">Maestros</a><?php endif; ?>
		<?php if ($menuUser instanceof userM): ?>
			<details class="profile-menu">
				<summary aria-label="Menú de usuario"><img src="/images/avatar.svg" alt="" width="34" height="34"></summary>
				<div class="profile-links"><a href="/users/edit">Editar perfil</a><a href="/logout">Logoff</a></div>
			</details>
		<?php endif; ?>
	</nav>
</div>
