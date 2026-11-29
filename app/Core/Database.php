<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use Throwable;

final class Database
{
    private static ?PDO $pdo = null;
    private static int $transactionDepth = 0;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = (string) Env::get('DB_HOST', '127.0.0.1');
        $name = (string) Env::get('DB_NAME', 'erp_emprestimos');
        $user = (string) Env::get('DB_USER', 'root');
        $pass = (string) Env::get('DB_PASS', '');
        $port = (string) Env::get('DB_PORT', '3306');

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $e) {
            error_log('Falha de conexão com banco: ' . $e->getMessage());
            throw new \RuntimeException('Não foi possível conectar ao banco de dados. Verifique .env e o MySQL.', 0, $e);
        }

        return self::$pdo;
    }

    public static function resetForInstaller(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function rawDsn(): array
    {
        return [
            'host' => (string) Env::get('DB_HOST', '127.0.0.1'),
            'port' => (string) Env::get('DB_PORT', '3306'),
            'name' => (string) Env::get('DB_NAME', 'erp_emprestimos'),
            'user' => (string) Env::get('DB_USER', 'root'),
            'pass' => (string) Env::get('DB_PASS', ''),
        ];
    }

    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function scalar(string $sql, array $params = []): mixed
    {
        return self::query($sql, $params)->fetchColumn();
    }

    public static function updateTable(string $table, int|string $id, array $data): int
    {
        if ($data === []) {
            return 0;
        }
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            throw new \InvalidArgumentException('Nome de tabela inválido.');
        }
        $primaryKey = 'id';
        $keys = self::fetchAll("SHOW KEYS FROM {$table} WHERE Key_name = 'PRIMARY'");
        if ($keys !== []) {
            $primaryKey = (string) $keys[0]['Column_name'];
        }
        $sets = implode(', ', array_map(fn($col) => "{$col} = ?", array_keys($data)));
        $params = array_values($data);
        $params[] = $id;
        return self::query("UPDATE {$table} SET {$sets} WHERE {$primaryKey} = ?", $params)->rowCount();
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        $ownsTransaction = self::$transactionDepth === 0;
        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }
        self::$transactionDepth++;

        try {
            $result = $callback($pdo);
            self::$transactionDepth--;
            if ($ownsTransaction) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            self::$transactionDepth--;
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
