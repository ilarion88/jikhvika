<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * DTO used only for authentication (contains the password hash: never send it in a response)
 */
readonly class UserAuthDTO
{
    public function __construct(
        public int $id,
        public string $username,
        public string $password,
        public string $phone,
        public string $role = 'admin',
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id:       (int)($data['id'] ?? 0),
            username: $data['username'] ?? '',
            password: $data['password'] ?? '',
            phone:    $data['phone'] ?? '',
            role:     $data['role'] ?? 'admin',
        );
    }
}
