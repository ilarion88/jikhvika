<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class DashboardRepository implements DashboardRepositoryInterface
{
    public function __construct(private PDO $db) {}

    public function postCounts(): array
    {
        $row = $this->db->query(
            "SELECT
                 COALESCE(SUM(is_published = 1 AND published_at <= NOW()), 0) AS published,
                 COALESCE(SUM(is_published = 0), 0) AS draft,
                 COALESCE(SUM(is_published = 1 AND published_at > NOW()), 0) AS scheduled
             FROM posts WHERE is_deleted = 0"
        )->fetch();

        return array_map('intval', $row);
    }

    public function albumCounts(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(a.is_published = 1 AND EXISTS (SELECT 1 FROM album_photos p WHERE p.album_id = a.id)), 0) AS visible
             FROM albums a"
        )->fetch();

        return array_map('intval', $row);
    }

    public function photoCounts(): array
    {
        return [
            'albums' => (int)$this->db->query("SELECT COUNT(*) FROM album_photos")->fetchColumn(),
            'ambebi' => (int)$this->db->query("SELECT COUNT(*) FROM post_photos")->fetchColumn(),
        ];
    }
}
