<?php
if (!defined('IN_MY_SITE')) exit;
echo implode('<br />', leerFichero(__DIR__.'/../../changelog.txt'));
