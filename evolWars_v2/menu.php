<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php require 'screen/skeleton/menu-data.php'; ?>
<header class="navbar border-bottom ew-header">
	<div class="container gap-3">
		<a class="navbar-brand" href="/home"><img src="/images/evolwars.png" width="196" alt="evolWars"></a>
		<nav class="nav justify-content-end ms-auto align-items-center" aria-label="Navegación principal">
			<a class="nav-link" href="/home">Home</a>
			<a class="nav-link" href="/users/list">Users</a>
			<a class="nav-link" href="/teams">Teams</a>
			<a class="nav-link" href="/squads">Squads</a>
			<?php if ($userMenuAdmin): ?>
				<a class="nav-link" href="/announcements/list">Announcements</a>
				<a class="nav-link" href="/masters">Maestros</a>
			<?php endif; ?>
		</nav>
		<div class="text-end">
			<?php if ($menuUser instanceof userM): ?>
				<div class="dropdown">
					<button class="btn p-0 rounded-circle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menú de usuario">
						<img class="rounded-circle border" src="/images/avatar.svg" alt="" width="34" height="34">
					</button>
					<ul class="dropdown-menu dropdown-menu-end">
						<li><span class="dropdown-header"><?= encoding($menuUser->getLogin().' · '.$menuRole) ?></span></li>
						<li><a class="dropdown-item" href="/users/edit">Editar perfil</a></li>
						<li><button class="dropdown-item" data-theme-toggle type="button">
							<i class="bi bi-circle-half me-2" aria-hidden="true"></i> Cambiar tema
						</button></li>
						<li><a class="dropdown-item" href="/logout">Logoff</a></li>
					</ul>
				</div>
			<?php endif; ?>
		</div>
	</div>
</header>
