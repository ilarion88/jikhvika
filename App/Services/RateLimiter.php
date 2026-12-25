<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Fixed-window request counter in MySQL (table rate_limits), replacing Redis.
 * Fine for one small site; each check is one upsert and one select.
 */
class RateLimiter
{
    public function __construct(private PDO $db) {}

    /**
     * Counts one hit for $bucket.
     *
     * @return array{allowed: bool, remaining: int, retry_after: int}
     */
    public function hit(string $bucket, int $max, int $windowSeconds): array
    {
        // A new window starts when the old one is over. In ON DUPLICATE KEY UPDATE, window_start
        // still has its old value while hits is computed, so both IFs test the same window.
        $this->db->prepare(
            "INSERT INTO rate_limits (bucket, hits, window_start) VALUES (:bucket, 1, NOW())
             ON DUPLICATE KEY UPDATE
                 hits = IF(window_start <= NOW() - INTERVAL :w1 SECOND, 1, hits + 1),
                 window_start = IF(window_start <= NOW() - INTERVAL :w2 SECOND, NOW(), window_start)"
        )->execute(['bucket' => $bucket, 'w1' => $windowSeconds, 'w2' => $windowSeconds]);

        $stmt = $this->db->prepare(
            "SELECT hits, TIMESTAMPDIFF(SECOND, NOW(), window_start + INTERVAL :w SECOND) AS ttl
             FROM rate_limits WHERE bucket = :bucket"
        );
        $stmt->execute(['bucket' => $bucket, 'w' => $windowSeconds]);
        $row = $stmt->fetch();

        // Now and then, drop counters from long-finished windows
        if (random_int(1, 200) === 1) {
            $this->db->exec("DELETE FROM rate_limits WHERE window_start < NOW() - INTERVAL 1 DAY");
        }

        $hits = (int)$row['hits'];

        return [
            'allowed'     => $hits <= $max,
            'remaining'   => max(0, $max - $hits),
            'retry_after' => max(1, (int)$row['ttl']),
        ];
    }
}
