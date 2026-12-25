<?php

declare(strict_types=1);

namespace App\Entities;

/**
 * A photo inside an Ambebi post (post_photos) or an album (album_photos)
 */
readonly class PhotoEntity
{
    /**
     * @param int $ownerId - the post or album it belongs to
     * @param array<string, string> $caption - per language: ['ka' => ..., 'en' => ...]
     */
    public function __construct(
        public int $id,
        public int $ownerId,
        public string $path,
        public array $caption,
        public int $sortOrder,
    ) {}

    /**
     * @param string $ownerColumn - "post_id" or "album_id"
     */
    public static function fromArray(array $data, string $ownerColumn): self
    {
        return new self(
            id:        (int)$data['id'],
            ownerId:   (int)$data[$ownerColumn],
            path:      $data['path'],
            caption:   ['ka' => $data['caption_ka'] ?? '', 'en' => $data['caption_en'] ?? ''],
            sortOrder: (int)$data['sort_order'],
        );
    }
}
