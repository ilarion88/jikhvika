<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\LoginCodeDTO;

/**
 * SMS login codes (login_codes). Challenge and code are passed in already hashed.
 */
interface LoginCodeRepositoryInterface
{
    /** Creates a code and removes the user's older unused ones */
    public function replaceForUser(int $userId, string $challengeHash, string $codeHash, int $lifetimeSeconds): void;

    /** A code that is not used and not expired */
    public function findActive(string $challengeHash): ?LoginCodeDTO;

    /** Counts one more try; returns the new number of tries */
    public function addAttempt(int $id): int;

    /** Returns false if it was already used (so a code works only once, even with parallel requests) */
    public function markUsed(int $id): bool;
}
