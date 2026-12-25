<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\LoginCodeDTO;

class LoginCodeRepository extends BaseRepository implements LoginCodeRepositoryInterface
{
    public function tableName(): string
    {
        return 'login_codes';
    }

    public function replaceForUser(int $userId, string $challengeHash, string $codeHash, int $lifetimeSeconds): void
    {
        $this->db->prepare("DELETE FROM login_codes WHERE user_id = :user_id AND (used_at IS NULL OR expires_at < NOW() - INTERVAL 1 DAY)")
            ->execute(['user_id' => $userId]);

        $this->db->prepare(
            "INSERT INTO login_codes (user_id, challenge_hash, code_hash, expires_at)
             VALUES (:user_id, :challenge, :code, NOW() + INTERVAL :lifetime SECOND)"
        )->execute([
            'user_id'   => $userId,
            'challenge' => $challengeHash,
            'code'      => $codeHash,
            'lifetime'  => $lifetimeSeconds,
        ]);
    }

    public function findActive(string $challengeHash): ?LoginCodeDTO
    {
        $stmt = $this->db->prepare(
            "SELECT id, user_id, code_hash, attempts
             FROM login_codes
             WHERE challenge_hash = :challenge AND used_at IS NULL AND expires_at > NOW()
             LIMIT 1"
        );

        $stmt->execute(['challenge' => $challengeHash]);

        $row = $stmt->fetch();

        return $row ? LoginCodeDTO::fromArray($row) : null;
    }

    public function addAttempt(int $id): int
    {
        $this->db->prepare("UPDATE login_codes SET attempts = attempts + 1 WHERE id = :id")->execute(['id' => $id]);

        $stmt = $this->db->prepare("SELECT attempts FROM login_codes WHERE id = :id");
        $stmt->execute(['id' => $id]);

        return (int)$stmt->fetchColumn();
    }

    public function markUsed(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE login_codes SET used_at = NOW() WHERE id = :id AND used_at IS NULL");

        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
