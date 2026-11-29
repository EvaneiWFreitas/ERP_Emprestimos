<?php

declare(strict_types=1);

namespace App\Core;

abstract class Model
{
    protected string $table = '';
    protected string $primaryKey = 'id';

    public function all(string $where = '1=1', array $params = [], string $order = ''): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$where}";
        if ($order !== '') {
            $sql .= ' ORDER BY ' . $order;
        }
        return Database::fetchAll($sql, $params);
    }

    public function find(int|string $id): ?array
    {
        return Database::fetch("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ? LIMIT 1", [$id]);
    }

    public function findBy(string $field, mixed $value): ?array
    {
        return Database::fetch("SELECT * FROM {$this->table} WHERE {$field} = ? LIMIT 1", [$value]);
    }

    public function create(array $data): int
    {
        $columns = array_keys($data);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->table,
            implode(', ', $columns),
            implode(', ', array_fill(0, count($columns), '?'))
        );
        Database::query($sql, array_values($data));
        return (int) Database::pdo()->lastInsertId();
    }

    public function update(int|string $id, array $data): int
    {
        if ($data === []) {
            return 0;
        }
        $sets = implode(', ', array_map(fn($col) => "{$col} = ?", array_keys($data)));
        $params = array_values($data);
        $params[] = $id;
        return Database::query("UPDATE {$this->table} SET {$sets} WHERE {$this->primaryKey} = ?", $params)->rowCount();
    }

    public function delete(int|string $id): int
    {
        return Database::query("DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?", [$id])->rowCount();
    }

    public function count(string $where = '1=1', array $params = []): int
    {
        return (int) Database::scalar("SELECT COUNT(*) FROM {$this->table} WHERE {$where}", $params);
    }
}
