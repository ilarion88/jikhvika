<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\UserAuthDTO;
use App\Entities\UserEntity;

interface UserRepositoryInterface
{
    public function tableName(): string;
    public function findAuthByUsername(string $username): ?UserAuthDTO;
    public function findByUserId(int $id): ?UserEntity;
    public function changePassword(int $userId, string $newHashedPassword): bool;
}
