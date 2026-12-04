<?php
if (!defined('IN_MY_SITE')) exit;
$user = $_SESSION['user'];
apiJson(['id' => $user->getId(), 'username' => $user->getLogin(), 'level' => $user->getLevel()]);
