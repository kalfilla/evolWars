<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if ($path === '/api' || str_starts_with($path, '/api/')) {
    require __DIR__.'/index.php';
    return true;
}

http_response_code(404);
header('Content-Type: application/json; charset=UTF-8');
echo json_encode(['error' => 'No se ha encontrado el recurso.'], JSON_UNESCAPED_UNICODE);

return true;
