<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use Throwable;

/**
 * Thin PDO wrapper. Prepared statements only, exceptions on, nested transactions supported.
 */
final class DB
{
    /** @var PDO|null */
    private static $pdo = null;

    /** @var int */
    private static $depth = 0;

    public static function conn(): PDO
    {
        if (self::$pdo === null) {
            $c   = (array) Config::get('db', []);
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                isset($c['host']) ? $c['host'] : '127.0.0.1',
                isset($c['port']) ? (int) $c['port'] : 3306,
                isset($c['name']) ? $c['name'] : 'cinema'
            );
            self::$pdo = new PDO($dsn, isset($c['user']) ? $c['user'] : 'root', isset($c['pass']) ? $c['pass'] : '', [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            self::$pdo->exec("SET time_zone = '+02:00'");
        }
        return self::$pdo;
    }

    /**
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    public static function all(string $sql, array $params = []): array
    {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    /**
     * @param array<string,mixed> $params
     * @return array<string,mixed>|null
     */
    public static function one(string $sql, array $params = []): ?array
    {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param array<string,mixed> $params
     * @return mixed
     */
    public static function value(string $sql, array $params = [])
    {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        $value = $stmt->fetchColumn();
        return $value === false ? null : $value;
    }

    /**
     * @param array<string,mixed> $params
     */
    public static function run(string $sql, array $params = []): int
    {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function insert(string $sql, array $params = []): int
    {
        self::run($sql, $params);
        return (int) self::conn()->lastInsertId();
    }

    /**
     * Run a callback inside a transaction. Nested calls use savepoints.
     *
     * @return mixed
     */
    public static function tx(callable $fn)
    {
        $pdo = self::conn();
        $outer = self::$depth === 0;
        if ($outer) {
            $pdo->beginTransaction();
        } else {
            $pdo->exec('SAVEPOINT sp' . self::$depth);
        }
        self::$depth++;

        try {
            $result = $fn($pdo);
            self::$depth--;
            if ($outer) {
                $pdo->commit();
            } else {
                $pdo->exec('RELEASE SAVEPOINT sp' . self::$depth);
            }
            return $result;
        } catch (Throwable $e) {
            self::$depth--;
            if ($outer) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } else {
                $pdo->exec('ROLLBACK TO SAVEPOINT sp' . self::$depth);
            }
            throw $e;
        }
    }

    public static function isDuplicateKey(Throwable $e): bool
    {
        return $e instanceof PDOException && (string) $e->getCode() === '23000';
    }
}
