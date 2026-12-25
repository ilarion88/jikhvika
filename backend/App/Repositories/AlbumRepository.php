<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Entities\AlbumEntity;

class AlbumRepository extends BaseRepository implements AlbumRepositoryInterface
{
    // Album columns + photo count + the cover actually shown: the chosen photo, else the first one
    private const SELECT = "
        SELECT a.id, a.title_ka, a.title_en, a.place_ka, a.place_en, a.cover_photo_id, a.is_published, a.created_at,
               (SELECT COUNT(*) FROM album_photos p WHERE p.album_id = a.id) AS photo_count,
               COALESCE(
                   (SELECT c.path FROM album_photos c WHERE c.id = a.cover_photo_id AND c.album_id = a.id),
                   (SELECT f.path FROM album_photos f WHERE f.album_id = a.id ORDER BY f.sort_order, f.id LIMIT 1)
               ) AS cover_path
        FROM albums a";

    private const PUBLISHED = "a.is_published = 1 AND EXISTS (SELECT 1 FROM album_photos e WHERE e.album_id = a.id)";

    public function tableName(): string
    {
        return 'albums';
    }

    public function listPublished(): array
    {
        return $this->many(self::SELECT . " WHERE " . self::PUBLISHED . " ORDER BY a.created_at DESC, a.id DESC");
    }

    public function findPublished(int $id): ?AlbumEntity
    {
        return $this->one(self::SELECT . " WHERE a.id = :id AND " . self::PUBLISHED, $id);
    }

    public function listAll(): array
    {
        return $this->many(self::SELECT . " ORDER BY a.created_at DESC, a.id DESC");
    }

    public function findAny(int $id): ?AlbumEntity
    {
        return $this->one(self::SELECT . " WHERE a.id = :id", $id);
    }

    public function insert(array $data): int
    {
        return $this->create($data);
    }

    public function change(int $id, array $data): void
    {
        $this->update($id, $data);
    }

    public function setCover(int $id, ?int $photoId): void
    {
        $this->db->prepare("UPDATE albums SET cover_photo_id = :photo WHERE id = :id")
            ->execute(['photo' => $photoId, 'id' => $id]);
    }

    public function remove(int $id): void
    {
        $this->db->prepare("DELETE FROM albums WHERE id = :id")->execute(['id' => $id]);
    }

    /** @return AlbumEntity[] */
    private function many(string $sql): array
    {
        return array_map(fn(array $row) => AlbumEntity::fromArray($row), $this->db->query($sql)->fetchAll());
    }

    private function one(string $sql, int $id): ?AlbumEntity
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? AlbumEntity::fromArray($row) : null;
    }
}
