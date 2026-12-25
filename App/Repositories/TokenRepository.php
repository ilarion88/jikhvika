<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\RefreshTokenDTO;

class TokenRepository extends BaseRepository implements TokenRepositoryInterface
{
    public function tableName(): string
    {
        return 'user_sessions';
    }

    public function createSession(int $userId, string $hashedToken, int $lifetimeSeconds, ?string $userAgent, ?string $ip): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO user_sessions (user_id, refresh_token, user_agent, ip, expires_at)
             VALUES (:user_id, :token, :user_agent, :ip, NOW() + INTERVAL :lifetime SECOND)"
        );

        $stmt->execute([
            'user_id'    => $userId,
            'token'      => $hashedToken,
            'user_agent' => $userAgent,
            'ip'         => $ip,
            'lifetime'   => $lifetimeSeconds,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function findActive(string $hashedToken): ?RefreshTokenDTO
    {
        $stmt = $this->db->prepare(
            "SELECT id, user_id, refresh_token, is_revoked, expires_at
             FROM user_sessions
             WHERE refresh_token = :token AND is_revoked = 0 AND expires_at > NOW()
             LIMIT 1"
        );

        $stmt->execute(['token' => $hashedToken]);

        $row = $stmt->fetch();

        return $row ? RefreshTokenDTO::fromArray($row) : null;
    }

    public function rotate(int $id, string $newHashedToken, int $lifetimeSeconds): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE user_sessions
             SET refresh_token = :token, expires_at = NOW() + INTERVAL :lifetime SECOND
             WHERE id = :id AND is_revoked = 0"
        );

        $stmt->execute(['token' => $newHashedToken, 'lifetime' => $lifetimeSeconds, 'id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function revoke(string $hashedToken): bool
    {
        $stmt = $this->db->prepare("UPDATE user_sessions SET is_revoked = 1 WHERE refresh_token = :token");

        $stmt->execute(['token' => $hashedToken]);

        return $stmt->rowCount() > 0;
    }

    public function isRevoked(int $id): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM user_sessions WHERE id = :id AND is_revoked = 0 AND expires_at > NOW()"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() === false;
    }
}
