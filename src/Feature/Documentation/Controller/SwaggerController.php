<?php

namespace App\Feature\Documentation\Controller;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** Serves the local Swagger UI shell and its static assets. */
final class SwaggerController
{
    private const LOCAL = '/api-public/swagger/';
    private const ASSETS = '/node_modules/swagger-ui-dist/';

    #[Route('/api/doc', methods: ['GET'])]
    public function index(): BinaryFileResponse
    {
        if (!is_file(dirname(__DIR__, 4).self::ASSETS.'swagger-ui-bundle.js')) {
            throw new ServiceUnavailableHttpException(null, 'Swagger UI is not installed. Run npm ci.');
        }

        return $this->file(self::LOCAL.'index.html', 'text/html; charset=UTF-8', [
            'Content-Security-Policy' => "default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; font-src 'self' data:; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'",
        ]);
    }

    #[Route('/api/doc/{asset}', requirements: ['asset' => 'init\.js|swagger-ui\.css|swagger-ui-bundle\.js|swagger-theme\.css'], methods: ['GET'])]
    public function asset(string $asset): BinaryFileResponse
    {
        $path = (in_array($asset, ['init.js', 'swagger-theme.css'], true) ? self::LOCAL : self::ASSETS).$asset;
        $type = str_ends_with($asset, '.css') ? 'text/css' : 'text/javascript';

        return $this->file($path, $type.'; charset=UTF-8');
    }

    private function file(string $path, string $type, array $headers = []): BinaryFileResponse
    {
        $path = dirname(__DIR__, 4).$path;
        if (!is_file($path)) {
            throw new ServiceUnavailableHttpException(null, 'Swagger UI could not be loaded.');
        }

        return new BinaryFileResponse($path, headers: $headers + [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
