<?php //Atención no modificar esta linia pues es una linia de seguridad ?>
<?php if (!defined('IN_MY_SITE')) die('Esta página no es pública'); ?>
<div id="dadesUsuari"><span>Welcome home: </span><b><?= encoding($menuUser instanceof userM ? $menuUser->getLogin() : '') ?></b> — Level <?= $menuLevel === null ? '?' : $menuLevel ?> (<?= encoding($menuRole) ?>)</div>
