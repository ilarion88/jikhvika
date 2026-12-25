<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Entities\PhotoEntity;

/**
 * Photos that belong to a post or an album. Subclasses name the table and owner column.
 * New photos go to the end (highest sort_order + 1).
 */
abstract class PhotoRepository extends BaseRepository
{
    /** "post_id" or "album_id" */
    abstract protected function ownerColumn(): string;

    /** @return PhotoEntity[] in display order */
    public function listFor(int $ownerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, {$this->ownerColumn()}, path, caption_ka, caption_en, sort_order
             FROM {$this->tableName()} WHERE {$this->ownerColumn()} = :owner ORDER BY sort_order, id"
        );
        $stmt->execute(['owner' => $ownerId]);

        return array_map(fn(array $row) => PhotoEntity::fromArray($row, $this->ownerColumn()), $stmt->fetchAll());
    }

    /** A photo, only if it belongs to this owner */
    public function findFor(int $ownerId, int $photoId): ?PhotoEntity
    {
        $stmt = $this->db->prepare(
            "SELECT id, {$this->ownerColumn()}, path, caption_ka, caption_en, sort_order
             FROM {$this->tableName()} WHERE id = :id AND {$this->ownerColumn()} = :owner"
        );
        $stmt->execute(['id' => $photoId, 'owner' => $ownerId]);
        $row = $stmt->fetch();

        return $row ? PhotoEntity::fromArray($row, $this->ownerColumn()) : null;
    }

    public function add(int $ownerId, string $path): int
    {
        $this->db->prepare(
            "INSERT INTO {$this->tableName()} ({$this->ownerColumn()}, path, sort_order)
             SELECT :owner, :path, COALESCE(MAX(sort_order), 0) + 1
             FROM {$this->tableName()} WHERE {$this->ownerColumn()} = :owner2"
        )->execute(['owner' => $ownerId, 'path' => $path, 'owner2' => $ownerId]);

        return (int)$this->db->lastInsertId();
    }

    public function updateCaptions(int $photoId, string $captionKa, string $captionEn): void
    {
        $this->db->prepare("UPDATE {$this->tableName()} SET caption_ka = :ka, caption_en = :en WHERE id = :id")
            ->execute(['ka' => $captionKa, 'en' => $captionEn, 'id' => $photoId]);
    }

    public function remove(int $photoId): void
    {
        $this->db->prepare("DELETE FROM {$this->tableName()} WHERE id = :id")->execute(['id' => $photoId]);
    }

    /** Stored paths of all the owner's photos (to delete the files with the owner) */
    public function pathsFor(int $ownerId): array
    {
        $stmt = $this->db->prepare("SELECT path FROM {$this->tableName()} WHERE {$this->ownerColumn()} = :owner");
        $stmt->execute(['owner' => $ownerId]);

        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }
}
