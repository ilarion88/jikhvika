<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\RefreshTokenDTO;

/**
 * Logged-in sessions (user_sessions). Tokens are passed in already hashed (sha256).
 */
interface TokenRepositoryInterface
{
    public function createSession(int $userId, string $hashedToken, int $lifetimeSeconds, ?string $userAgent, ?string $ip): int;

    /** A session that is not revoked and not expired */
    public function findActive(string $hashedToken): ?RefreshTokenDTO;

    /** Replaces the token and extends the session. Returns false if it was revoked meanwhile. */
    public function rotate(int $id, string $newHashedToken, int $lifetimeSeconds): bool;

    public function revoke(string $hashedToken): bool;

    /** True when the session is revoked, expired or missing */
    public function isRevoked(int $id): bool;
}
