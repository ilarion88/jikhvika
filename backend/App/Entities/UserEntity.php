<?php

declare(strict_types=1);

namespace App\Entities;

readonly class UserEntity
{
    public function __construct(
        public int $id,
        public string $username,
        public string $phone,
        public string $role = 'admin',
        public ?string $createdAt = null,
        public ?string $updatedAt = null,
    ) {}

    /**
     * Map the raw PDO associative array to this Entity
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id:        (int)($data['id'] ?? 0),
            username:  $data['username'] ?? '',
            phone:     $data['phone'] ?? '',
            role:      $data['role'] ?? 'admin',
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    /**
     * For API responses: no password, and only the end of the phone number
     */
    public function toResponseArray(): array
    {
        return [
            'id'         => $this->id,
            'username'   => $this->username,
            'phone'      => self::maskPhone($this->phone),
            'role'       => $this->role,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    /**
     * "+995599123456" -> "*********3456"
     */
    public static function maskPhone(string $phone): string
    {
        return str_repeat('*', max(0, strlen($phone) - 4)) . substr($phone, -4);
    }
}
