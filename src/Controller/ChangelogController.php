<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class ChangelogController
{
    #[Route('/api/changelog', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $path = dirname(__DIR__, 2).'/CHANGELOG.md';
        $markdown = is_readable($path) ? file_get_contents($path) : false;
        if ($markdown === false || !preg_match('/^## \[([0-9]+\.[0-9]+\.[0-9]+(?:[-+][\w.+-]+)?)\]/m', $markdown, $release)) {
            throw new ServiceUnavailableHttpException(null, 'El changelog no está disponible.');
        }

        return new JsonResponse(['version' => $release[1], 'markdown' => $markdown]);
    }
}
