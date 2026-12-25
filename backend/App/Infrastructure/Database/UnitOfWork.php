<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use PDO;

class UnitOfWork implements UnitOfWorkInterface
{
    public function __construct(private PDO $pdo) {}

    public function begin(): void
    {
        if (!$this->pdo->inTransaction()) {
            $this->pdo->beginTransaction();
        }
    }

    public function commit(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->commit();
        }
    }

    public function rollback(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function execute(callable $work)
    {
        try {
            $this->begin();
            $result = $work($this);
            $this->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }
}
