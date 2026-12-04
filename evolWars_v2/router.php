<?php
$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '', '/');
$method = $_SERVER['REQUEST_METHOD'];

if (preg_match('~^/(?:css|js|images)/[a-zA-Z0-9_./-]+\\.(?:css|js|png|jpe?g|gif|ico|svg|woff2?)$~iD', $path)
	&& (!str_starts_with($path, '/js/') || in_array($path, ['/js/app.js', '/js/bootstrap-5.3.9.bundle.min.js'], true))
	&& !str_contains($path, '..') && is_file(__DIR__.$path)) {
	require __DIR__.'/includes/routing/static-assets.php';
	serveStaticAsset(__DIR__.$path, $method);
	return;
}

chdir(__DIR__);
require 'includes/routing/aliases.php';
$path = canonicalRoute($path, $method, $_REQUEST);
$routes = (require 'includes/routing/web-routes.php') + (require 'includes/routing/api-routes.php');
$route = $routes[$path] ?? null;
if ($route === null) {
	http_response_code(404);
	echo 'Not found.';
	return;
}

[$methods, $access, $logicFiles] = $route;
if (in_array('GET', $methods, true)) $methods[] = 'HEAD';
if (!in_array($method, $methods, true)) {
	header('Allow: '.implode(', ', $methods));
	http_response_code(405);
	return;
}

$isApi = str_starts_with($path, '/api/');
if ($isApi && (isset($_SERVER['HTTP_AUTHORIZATION']) || $path === '/api/auth/refresh'
	|| ($path === '/api/auth/login' && (str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')
		|| ($_POST['token'] ?? null) === '1')))) {
	define('EVOLWARS_STATELESS', true);
}
require 'includes/global/global_functions.php';

if ($access === 'web') {
	require 'includes/global/global_security.php';
} elseif ($isApi) {
	require 'includes/routing/api.php';
	if ($access !== 'public' && !authorizeApi($access === 'api')) return;
	header('Content-Type: text/plain; charset=UTF-8');
}

if (isset($route[4])) global_variables::$title_section = $route[4];
foreach ($logicFiles as $logicFile) require $logicFile;
if (isset($route[3])) {
	includeHead();
	require $route[3];
}
