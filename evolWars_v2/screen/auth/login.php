<?php if (!defined('IN_MY_SITE')) exit; ?>
<?php includeHeadBodyLogin(); ?>
<div class="row justify-content-center">
	<div class="col-sm-8 col-md-6 col-lg-4">
		<img class="img-fluid mb-4" src="/images/evolwars.png" width="240" alt="evolWars">
		<div class="card card-body shadow-sm">
			<h1 class="h4 mb-3">Iniciar sesión</h1>
			<form data-api="/api/auth/login" method="post" action="/api/auth/login">
				<label class="form-label d-block mb-3">Usuario<input class="form-control" name="_user" required autocomplete="username"></label>
				<label class="form-label d-block mb-3">Contraseña<input class="form-control" name="_password" type="password" required autocomplete="current-password"></label>
				<label class="form-check mb-3"><input class="form-check-input" name="_persistance" type="checkbox"> Recordarme en este equipo</label>
				<button class="btn btn-success">Entrar</button>
			</form>
		</div>
	</div>
</div>
<?php includeBodyFooter(); includeEndHtml(); ?>
