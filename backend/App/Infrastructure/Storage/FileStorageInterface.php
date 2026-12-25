<?php

declare(strict_types=1);

namespace App\Infrastructure\Storage;

use Psr\Http\Message\UploadedFileInterface;

interface FileStorageInterface
{
    /**
     * Saves an uploaded file under a named storage path (see PathResolver::PATHS)
     */
    public function save(UploadedFileInterface $file, string $name, string $filename): void;

    public function delete(string $name, string $filename): void;

    public function exists(string $name, string $filename): bool;
}
