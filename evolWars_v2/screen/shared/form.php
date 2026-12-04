<?php if (!defined('IN_MY_SITE')) exit; ?>
<form class="crud-form" method="post" action="<?= encoding($formAction) ?>"
	<?php if (isset($formNext)): ?>data-api="<?= encoding($formAction) ?>" data-next="<?= encoding($formNext) ?>"<?php endif; ?>>
	<?php $formFields(); ?>
</form>
