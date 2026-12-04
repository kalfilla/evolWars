<?php
function serveStaticAsset(string $file, string $method): void
{
	if (!in_array($method, ['GET', 'HEAD'], true)) {
		header('Allow: GET, HEAD');
		http_response_code(405);
		return;
	}
	$type = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
		'css' => 'text/css; charset=UTF-8',
		'js' => 'text/javascript; charset=UTF-8',
		'svg' => 'image/svg+xml',
		'png' => 'image/png',
		'gif' => 'image/gif',
		'jpeg', 'jpg' => 'image/jpeg',
		'ico' => 'image/x-icon',
		'woff' => 'font/woff',
		'woff2' => 'font/woff2',
	};
	$revision = '"'.hash_file('sha256', $file).'"';
	$immutable = preg_match('/-\d+\.\d+\.\d+\./', basename($file));
	header('Content-Type: '.$type);
	header('X-Content-Type-Options: nosniff');
	header('Cache-Control: public, max-age='.($immutable ? '31536000, immutable' : '3600'));
	header('ETag: '.$revision);
	if (in_array($revision, array_map('trim', explode(',', $_SERVER['HTTP_IF_NONE_MATCH'] ?? '')), true)) {
		http_response_code(304);
		return;
	}
	header('Content-Length: '.filesize($file));
	if ($method === 'GET') readfile($file);
}
