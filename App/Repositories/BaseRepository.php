<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

abstract class BaseRepository
{
    public function __construct(protected PDO $db) {}

    /**
     * Returns table name
     */
    abstract public function tableName(): string;

    /**
     * Fetch a page of records
     * @param array $columns - which columns to return (default ['*'] for all)
     * @param string $orderBy - how to order the results (default 'id ASC'). Never pass user input here.
     */
    public function all(int $page = 1, int $limit = 10, array $columns = ['*'], string $orderBy = 'id ASC'): array
    {
        $offset = ($page - 1) * $limit;
        $cols = implode(', ', $columns);

        $sql = "SELECT {$cols} FROM {$this->tableName()}
                ORDER BY {$orderBy}
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Fetch by ID
     */
    public function findById(int $id, array $columns = ['*']): ?array
    {
        return $this->findBy('id', $id, $columns);
    }

    /**
     * Fetch one record by any column (e.g. findBy('username', 'ilia')). Never pass user input as the column.
     */
    public function findBy(string $whereColumn, mixed $value, array $columns = ['*']): ?array
    {
        $columnString = implode(', ', $columns);

        $sql = "SELECT {$columnString} FROM {$this->tableName()} WHERE {$whereColumn} = :val LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['val' => $value]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Create record (Returns last inserted ID)
     */
    public function create(array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));

        $sql = "INSERT INTO {$this->tableName()} ($columns) VALUES ($placeholders)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);

        return (int) $this->db->lastInsertId();
    }

    /**
     * UPDATE (Handles dynamic columns)
     */
    public function update(int $id, array $data): bool
    {
        if (empty($data)) return false;

        $fields = implode(', ', array_map(fn($key) => "{$key} = :{$key}", array_keys($data)));

        $sql = "UPDATE {$this->tableName()} SET {$fields} WHERE id = :id_target";

        $data['id_target'] = $id;

        return $this->db->prepare($sql)->execute($data);
    }

    /**
     * SOFT DELETE (for tables with an is_deleted column)
     */
    public function delete(int $id): bool
    {
        $sql = "UPDATE {$this->tableName()} SET is_deleted = 1 WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * COUNT TOTAL RECORDS
     */
    public function count(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM {$this->tableName()}")->fetchColumn();
    }
}
