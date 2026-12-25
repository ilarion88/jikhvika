<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

interface UnitOfWorkInterface
{
    public function begin(): void;
    public function commit(): void;
    public function rollback(): void;

    /**
     * Executes a callable within a transaction automatically
     */
    public function execute(callable $work);
}
