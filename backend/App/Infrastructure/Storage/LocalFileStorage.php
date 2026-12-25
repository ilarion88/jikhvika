<?php

declare(strict_types=1);

namespace App\Infrastructure\Storage;

use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;
use Throwable;

class LocalFileStorage implements FileStorageInterface
{
    public function __construct(private PathResolver $pathResolver) {}

    public function save(UploadedFileInterface $file, string $name, string $filename): void
    {
        $fullPath = $this->pathResolver->resolve($name, $filename);
        $directory = dirname($fullPath);

        // storage/files is git-ignored, so named directories are created on first use
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Destination directory could not be created');
        }

        if (!is_writable($directory)) {
            throw new RuntimeException('Directory is not writable');
        }

        if (file_exists($fullPath)) {
            unlink($fullPath);
        }

        try {
            $file->moveTo($fullPath);
        } catch (Throwable $e) {
            throw new RuntimeException('Failed to save file: ' . $e->getMessage());
        }
    }

    public function delete(string $name, string $filename): void
    {
        $fullPath = $this->pathResolver->resolve($name, $filename);

        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
    }

    public function exists(string $name, string $filename): bool
    {
        return file_exists($this->pathResolver->resolve($name, $filename));
    }
}
