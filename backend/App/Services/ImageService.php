<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;
use App\Helpers\Translator;
use App\Infrastructure\Storage\PathResolver;
use finfo;
use GdImage;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Turns an uploaded photo into two JPEG files under a storage location (see PathResolver):
 *   <random>.jpg    at most 2000px on the long side   (shown full size)
 *   <random>_t.jpg  600px wide                        (lists, grids, covers)
 * The upload itself is never kept: it is decoded and re-encoded, which fixes the camera
 * orientation and drops all metadata (including GPS location).
 */
class ImageService
{
    private const TYPES = ['image/jpeg', 'image/png', 'image/webp']; // no SVG: it can carry scripts
    private const MAX_SIDE = 2000;
    private const THUMB_WIDTH = 600;
    private const MAX_PIXELS = 36_000_000;   // keeps decoding within PHP's memory_limit
    private const QUALITY = 85;
    private const THUMB_QUALITY = 80;

    public function __construct(
        private PathResolver $paths,
        private Translator $t,
    ) {}

    /**
     * @param string $location - storage location key, e.g. 'albums'
     * @return string the stored path, e.g. "uploads/albums/3f2a....jpg"
     * @throws ValidationException when the file is missing, too big, not a photo or unreadable
     */
    public function store(mixed $file, string $location): string
    {
        $tmpPath = $this->check($file);

        $image = @imagecreatefromstring((string)file_get_contents($tmpPath));
        if (!$image instanceof GdImage) {
            $this->fail('photo.broken');
        }

        $image = $this->orient($image, $tmpPath);
        $image = $this->flatten($image);

        $name = bin2hex(random_bytes(16));
        $directory = $this->paths->resolve($location);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException("Could not create {$directory}");
        }

        $full = $this->scale($image, self::MAX_SIDE, self::MAX_SIDE);
        $thumb = $this->scale($image, self::THUMB_WIDTH, PHP_INT_MAX);

        $fullPath = $this->paths->resolve($location, "{$name}.jpg");
        $thumbPath = $this->paths->resolve($location, "{$name}_t.jpg");

        if (!imagejpeg($full, $fullPath, self::QUALITY) || !imagejpeg($thumb, $thumbPath, self::THUMB_QUALITY)) {
            @unlink($fullPath);
            @unlink($thumbPath);
            throw new \RuntimeException('Could not save the photo');
        }

        return $this->paths->relative($location, "{$name}.jpg");
    }

    /**
     * Deletes a stored photo and its thumbnail. Missing files are fine.
     */
    public function delete(?string $storedPath): void
    {
        if (!$storedPath) {
            return;
        }

        foreach ([$storedPath, self::thumbPath($storedPath)] as $path) {
            $absolute = $this->paths->absolute($path);
            if (is_file($absolute)) {
                unlink($absolute);
            }
        }
    }

    /** "uploads/albums/x.jpg" -> "uploads/albums/x_t.jpg" */
    public static function thumbPath(string $storedPath): string
    {
        return (string)preg_replace('/\.jpg$/', '_t.jpg', $storedPath);
    }

    /** Public URL of a stored photo ("/uploads/albums/x.jpg"), or null */
    public static function url(?string $storedPath): ?string
    {
        return $storedPath ? '/' . ltrim($storedPath, '/') : null;
    }

    /** Public URL of its thumbnail, or null */
    public static function thumbUrl(?string $storedPath): ?string
    {
        return $storedPath ? self::url(self::thumbPath($storedPath)) : null;
    }

    /**
     * Upload checks. The type comes from the file's content, never from its name or the browser.
     * Returns the temporary file's path.
     */
    private function check(mixed $file): string
    {
        if (!$file instanceof UploadedFileInterface || $file->getError() === UPLOAD_ERR_NO_FILE) {
            $this->fail('photo.missing');
        }

        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $this->fail('photo.too_big');
        }

        $tmpPath = $file->getError() === UPLOAD_ERR_OK ? $file->getStream()->getMetadata('uri') : null;

        if (!is_string($tmpPath) || !is_file($tmpPath)) {
            $this->fail('photo.broken');
        }

        if (!in_array((new finfo(FILEINFO_MIME_TYPE))->file($tmpPath), self::TYPES, true)) {
            $this->fail('photo.type');
        }

        $size = @getimagesize($tmpPath);
        if ($size === false) {
            $this->fail('photo.broken');
        }
        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            $this->fail('photo.too_big');
        }

        return $tmpPath;
    }

    /**
     * Applies the camera's EXIF orientation, so portrait photos stand upright
     */
    private function orient(GdImage $image, string $path): GdImage
    {
        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int)($exif['Orientation'] ?? 1) : 1;

        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }
        if ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        // imagerotate turns counter-clockwise
        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => 270,
            default => 0,
        };

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }

    /**
     * Transparent areas (PNG, WebP) become white, since JPEG has no transparency
     */
    private function flatten(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        $flat = imagecreatetruecolor($width, $height);
        imagefill($flat, 0, 0, (int)imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $image, 0, 0, 0, 0, $width, $height);

        return $flat;
    }

    /**
     * Makes the image fit in maxWidth x maxHeight, never larger than it is
     */
    private function scale(GdImage $image, int $maxWidth, int $maxHeight): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $ratio = min(1, $maxWidth / $width, $maxHeight / $height);

        if ($ratio >= 1) {
            return $image;
        }

        return imagescale($image, max(1, (int)round($width * $ratio)), max(1, (int)round($height * $ratio)), IMG_BICUBIC) ?: $image;
    }

    private function fail(string $key): never
    {
        throw new ValidationException(['photo' => $this->t->get($key)], $this->t->get($key));
    }
}
