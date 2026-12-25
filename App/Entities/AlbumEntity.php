<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * A photo album (table albums). coverPath and photoCount are worked out by the query.
 */
readonly class AlbumEntity
{
    /**
     * @param array<string, string> $title - per language: ['ka' => ..., 'en' => ...]
     * @param array<string, string> $place - per language, e.g. "Kazbegi, 2025"
     * @param ?int $coverPhotoId - chosen cover; null = the first photo
     * @param ?string $coverPath - the cover actually shown (chosen or first photo)
     */
    public function __construct(
        public int $id,
        public array $title,
        public array $place,
        public ?int $coverPhotoId,
        public ?string $coverPath,
        public int $photoCount,
        public bool $isPublished,
        public ?string $createdAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id:           (int)$data['id'],
            title:        ['ka' => $data['title_ka'] ?? '', 'en' => $data['title_en'] ?? ''],
            place:        ['ka' => $data['place_ka'] ?? '', 'en' => $data['place_en'] ?? ''],
            coverPhotoId: isset($data['cover_photo_id']) ? (int)$data['cover_photo_id'] : null,
            coverPath:    $data['cover_path'] ?? null,
            photoCount:   (int)($data['photo_count'] ?? 0),
            isPublished:  (bool)($data['is_published'] ?? false),
            createdAt:    $data['created_at'] ?? null,
        );
    }
}
