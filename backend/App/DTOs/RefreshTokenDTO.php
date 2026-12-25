<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * A row of user_sessions. refreshToken is the sha256 hash, never the token itself.
 */
readonly class RefreshTokenDTO
{
    public function __construct(
        public int $id,
        public int $userId,
        public string $refreshToken,
        public bool $isRevoked,
        public string $expiresAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id:           (int)$data['id'],
            userId:       (int)$data['user_id'],
            refreshToken: $data['refresh_token'],
            isRevoked:    (bool)$data['is_revoked'],
            expiresAt:    $data['expires_at'],
        );
    }
}
