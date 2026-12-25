<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Step 1 of login: username and password
 */
readonly class LoginRequestDTO
{
    public function __construct(
        public string $username,
        public string $password,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            username: (string)($data['username'] ?? throw new \InvalidArgumentException('Username is required')),
            password: (string)($data['password'] ?? throw new \InvalidArgumentException('Password is required')),
        );
    }
}
