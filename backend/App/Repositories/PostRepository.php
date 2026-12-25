<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Entities\PhotoEntity;
use App\Entities\PostEntity;
use PDO;

class PostRepository extends BaseRepository implements PostRepositoryInterface
{
    private const COLUMNS = 'id, title_ka, title_en, body_ka, body_en, cover_photo, is_published, published_at';
    private const PUBLISHED = 'is_published = 1 AND is_deleted = 0 AND published_at <= NOW()';

    public function tableName(): string
    {
        return 'posts';
    }

    public function listPublished(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
            "SELECT " . self::COLUMNS . " FROM posts WHERE " . self::PUBLISHED . "
             ORDER BY published_at DESC, id DESC
             LIMIT :limit OFFSET :offset"
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(fn(array $row) => PostEntity::fromArray($row), $stmt->fetchAll());
    }

    public function countPublished(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM posts WHERE " . self::PUBLISHED)->fetchColumn();
    }

    public function findPublished(int $id): ?PostEntity
    {
        $stmt = $this->db->prepare("SELECT " . self::COLUMNS . " FROM posts WHERE id = :id AND " . self::PUBLISHED);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $photos = $this->db->prepare(
            "SELECT id, post_id, path, caption_ka, caption_en, sort_order
             FROM post_photos WHERE post_id = :id ORDER BY sort_order, id"
        );
        $photos->execute(['id' => $id]);

        return PostEntity::fromArray($row, array_map(
            fn(array $photo) => PhotoEntity::fromArray($photo, 'post_id'),
            $photos->fetchAll()
        ));
    }

    public function listAll(): array
    {
        return $this->db->query(
            "SELECT p.id, p.title_ka, p.title_en, p.cover_photo, p.is_published, p.published_at,
                    CASE WHEN p.is_published = 0 THEN 'draft'
                         WHEN p.published_at > NOW() THEN 'scheduled'
                         ELSE 'published' END AS status,
                    (SELECT COUNT(*) FROM post_photos ph WHERE ph.post_id = p.id) AS photo_count
             FROM posts p
             WHERE p.is_deleted = 0
             ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC"
        )->fetchAll();
    }

    public function findAny(int $id): ?PostEntity
    {
        $stmt = $this->db->prepare("SELECT " . self::COLUMNS . " FROM posts WHERE id = :id AND is_deleted = 0");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? PostEntity::fromArray($row) : null;
    }

    public function insert(array $data): int
    {
        return $this->create($data);
    }

    public function change(int $id, array $data): void
    {
        $this->update($id, $data);
    }

    public function setCover(int $id, ?string $path): void
    {
        $this->db->prepare("UPDATE posts SET cover_photo = :path WHERE id = :id")->execute(['path' => $path, 'id' => $id]);
    }

    public function remove(int $id): void
    {
        $this->db->prepare("DELETE FROM posts WHERE id = :id")->execute(['id' => $id]);
    }
}
