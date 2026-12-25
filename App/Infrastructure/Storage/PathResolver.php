<?php

declare(strict_types=1);

namespace App\Infrastructure\Storage;

use RuntimeException;

class PathResolver
{
    private string $baseDir;

    // Named path segments (key => directory under STORAGE_BASE_DIR).
    // Register every storage location here; unknown keys are rejected.
    // Everything under uploads/ is publicly served by Caddy at /uploads.
    private const PATHS = [
        'uploads' => 'uploads',
        'ambebi'  => 'uploads/ambebi',   // Ambebi cover photos and post photos
        'albums'  => 'uploads/albums',   // album photos
    ];

    public function __construct(string $baseDir)
    {
        $this->baseDir = rtrim($baseDir, DIRECTORY_SEPARATOR);
    }

    /**
     * Named path + optional filename -> absolute path,
     * e.g. resolve('albums', 'x.jpg') => '/var/www/html/storage/files/uploads/albums/x.jpg'
     */
    public function resolve(string $name, string $filename = ''): string
    {
        if (!array_key_exists($name, self::PATHS)) {
            throw new RuntimeException("Unknown storage path: '{$name}'");
        }

        if (str_contains($filename, '..') || str_contains($filename, '/') || str_contains($filename, '\\')) {
            throw new RuntimeException("Invalid file name: '{$filename}'");
        }

        return implode(DIRECTORY_SEPARATOR, array_filter([$this->baseDir, self::PATHS[$name], $filename]));
    }

    /**
     * Named path + filename -> the relative path stored in the database, e.g. "uploads/albums/x.jpg"
     */
    public function relative(string $name, string $filename = ''): string
    {
        if (!array_key_exists($name, self::PATHS)) {
            throw new RuntimeException("Unknown storage path: '{$name}'");
        }

        return ltrim(self::PATHS[$name] . '/' . $filename, '/');
    }

    /**
     * A stored relative path ("uploads/albums/x.jpg") -> absolute path.
     * Only paths inside a registered location are accepted.
     */
    public function absolute(string $relativePath): string
    {
        $relativePath = str_replace('\\', '/', $relativePath);

        if (str_contains($relativePath, '..')) {
            throw new RuntimeException("Invalid storage path: '{$relativePath}'");
        }

        foreach (self::PATHS as $segment) {
            if (str_starts_with($relativePath, $segment . '/')) {
                return $this->baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            }
        }

        throw new RuntimeException("Path is outside the storage locations: '{$relativePath}'");
    }
}
