<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * A row of login_codes (hashes only)
 */
readonly class LoginCodeDTO
{
    public function __construct(
        public int $id,
        public int $userId,
        public string $codeHash,
        public int $attempts,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id:       (int)$data['id'],
            userId:   (int)$data['user_id'],
            codeHash: $data['code_hash'],
            attempts: (int)$data['attempts'],
        );
    }
}
