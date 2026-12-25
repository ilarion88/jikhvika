<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Entities\PostEntity;

/**
 * Ambebi posts. "Published" = is_published, not deleted, and published_at is not in the future.
 * Photos live in PostPhotoRepository.
 */
interface PostRepositoryInterface
{
    /** Newest first, without photos (for the list page) @return PostEntity[] */
    public function listPublished(int $limit, int $offset): array;

    public function countPublished(): int;

    /** With photos */
    public function findPublished(int $id): ?PostEntity;

    /**
     * Admin list, newest first, drafts included
     * @return array<int, array{id: int, title_ka: string, title_en: string, cover_photo: ?string, is_published: int, published_at: ?string, status: string, photo_count: int}>
     */
    public function listAll(): array;

    /** Admin: any post, published or not (without photos) */
    public function findAny(int $id): ?PostEntity;

    /** @param array $data - whitelisted columns only */
    public function insert(array $data): int;

    /** @param array $data - whitelisted columns only */
    public function change(int $id, array $data): void;

    public function setCover(int $id, ?string $path): void;

    /** Deletes the post and (by cascade) its photo rows */
    public function remove(int $id): void;
}
