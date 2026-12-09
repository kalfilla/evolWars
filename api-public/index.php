<?php

require dirname(__DIR__).'/bootstrap.php';

use App\Kernel;
use Symfony\Component\HttpFoundation\Request;

$request = Request::createFromGlobals();
$kernel = new Kernel($_SERVER['APP_ENV'] ?? 'prod', (bool) ($_SERVER['APP_DEBUG'] ?? false));
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
