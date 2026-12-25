<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Entities\AlbumEntity;

/**
 * Photo albums. Photos live in AlbumPhotoRepository.
 * On the site an album shows only when it is published AND has at least one photo.
 */
interface AlbumRepositoryInterface
{
    /** Published albums with photos, newest first @return AlbumEntity[] */
    public function listPublished(): array;

    public function findPublished(int $id): ?AlbumEntity;

    /** Admin: all albums, newest first @return AlbumEntity[] */
    public function listAll(): array;

    /** Admin: any album, published or not */
    public function findAny(int $id): ?AlbumEntity;

    /** @param array $data - whitelisted columns only */
    public function insert(array $data): int;

    /** @param array $data - whitelisted columns only */
    public function change(int $id, array $data): void;

    /** @param ?int $photoId - null = the first photo is the cover */
    public function setCover(int $id, ?int $photoId): void;

    /** Deletes the album and (by cascade) its photo rows */
    public function remove(int $id): void;
}
