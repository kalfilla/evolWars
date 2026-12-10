<?php

namespace App\Feature\Appearance\Infrastructure;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException, ServiceUnavailableHttpException};

/** Stores approved image uploads on a configurable volume, never in the relational database. */
final class ContentAssetStorage
{
    public function __construct(#[Autowire('%kernel.project_dir%')] private string $projectDir) {}

    public function store(UploadedFile $upload): string
    {
        $mime = $upload->getMimeType();
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($extensions[$mime]) || ($upload->getSize() ?? 0) > 10 * 1024 * 1024) {
            throw new BadRequestHttpException('Upload a JPG, PNG, WebP, or GIF image up to 10 MB.');
        }
        $directory = $this->contentDirectory();
        if (!is_dir($directory) && !@mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new ServiceUnavailableHttpException(null, 'The static content directory is not writable.');
        }
        $name = bin2hex(random_bytes(20)).'.'.$extensions[$mime];
        $upload->move($directory, $name);
        return $name;
    }

    public function url(string $fileName): string
    {
        if (str_starts_with($fileName, 'assets/branding/')) return '/'.$fileName;
        $base = rtrim($_SERVER['EVOLWARS_CONTENT_BASE_URL'] ?? $_ENV['EVOLWARS_CONTENT_BASE_URL'] ?? getenv('EVOLWARS_CONTENT_BASE_URL') ?: '/content', '/');
        return $base.'/'.rawurlencode($fileName);
    }

    public function contentDirectory(): string
    {
        $configured = $_SERVER['EVOLWARS_CONTENT_DIR'] ?? $_ENV['EVOLWARS_CONTENT_DIR'] ?? getenv('EVOLWARS_CONTENT_DIR') ?: 'var/content';
        return str_starts_with($configured, DIRECTORY_SEPARATOR) ? $configured : $this->projectDir.'/'.$configured;
    }
}
