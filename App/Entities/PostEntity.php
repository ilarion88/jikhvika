<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * An Ambebi post (table posts): title and text in each language, a cover photo and more photos
 */
readonly class PostEntity
{
    /**
     * @param array<string, string> $title - per language: ['ka' => ..., 'en' => ...]
     * @param array<string, string> $body  - plain text; a blank line starts a new paragraph
     * @param PhotoEntity[] $photos
     */
    public function __construct(
        public int $id,
        public array $title,
        public array $body,
        public ?string $coverPhoto,
        public bool $isPublished,
        public ?string $publishedAt,
        public array $photos = [],
    ) {}

    public static function fromArray(array $data, array $photos = []): self
    {
        return new self(
            id:          (int)$data['id'],
            title:       ['ka' => $data['title_ka'] ?? '', 'en' => $data['title_en'] ?? ''],
            body:        ['ka' => $data['body_ka'] ?? '', 'en' => $data['body_en'] ?? ''],
            coverPhoto:  $data['cover_photo'] ?? null,
            isPublished: (bool)($data['is_published'] ?? false),
            publishedAt: $data['published_at'] ?? null,
            photos:      $photos,
        );
    }
}
