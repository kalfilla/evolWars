<?php

require_once __DIR__.'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

$envFile = getenv('EVOLWARS_ENV_FILE') ?: (is_file(__DIR__.'/.env')
    ? __DIR__.'/.env' : getenv('HOME').'/.config/evolwars/v3.env');
if (is_file($envFile)) {
    (new Dotenv())->bootEnv($envFile);
}

date_default_timezone_set('UTC');
