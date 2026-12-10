<?php

namespace App\Feature\Changelog\Controller;

use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** Serves the application release notes to the SPA. */
final class ChangelogController
{
    #[Route('/api/changelog', methods: ['GET'])]
    public function __invoke(KernelInterface $kernel): JsonResponse
    {
        $path = $kernel->getProjectDir().'/CHANGELOG.md';
        $markdown = is_readable($path) ? file_get_contents($path) : false;
        if ($markdown === false || !preg_match('/^## \[([0-9]+\.[0-9]+\.[0-9]+(?:[-+][\w.+-]+)?)\]/m', $markdown, $release)) {
            throw new ServiceUnavailableHttpException(null, 'The changelog is unavailable.');
        }

        return new JsonResponse(['version' => $release[1], 'markdown' => $markdown]);
    }
}
