<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\UserAuthDTO;
use App\Entities\UserEntity;

class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    public function tableName(): string
    {
        return 'users';
    }

    public function findAuthByUsername(string $username): ?UserAuthDTO
    {
        $stmt = $this->db->prepare(
            "SELECT id, username, password, phone, role FROM users WHERE username = :username AND is_deleted = 0"
        );

        $stmt->execute(['username' => $username]);

        $row = $stmt->fetch();

        return $row ? UserAuthDTO::fromArray($row) : null;
    }

    public function findByUserId(int $id): ?UserEntity
    {
        $stmt = $this->db->prepare(
            "SELECT id, username, phone, role, created_at, updated_at FROM users WHERE id = :id AND is_deleted = 0"
        );

        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch();

        return $row ? UserEntity::fromArray($row) : null;
    }

    public function changePassword(int $userId, string $newHashedPassword): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET password = :password WHERE id = :id AND is_deleted = 0");

        $stmt->execute(['password' => $newHashedPassword, 'id' => $userId]);

        return $stmt->rowCount() > 0;
    }
}
