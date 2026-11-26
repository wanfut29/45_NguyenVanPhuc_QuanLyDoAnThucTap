<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Database;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;
use Throwable;
use SmartThesis\Shared\Infrastructure\Configuration\Env;

/**
 * DatabaseConnection — Quản lý kết nối PDO tập trung, an toàn và hỗ trợ giao dịch (Transaction).
 *
 * Đảm bảo Prepared Statements ngăn chặn SQL Injection, cấu hình UTF-8mb4 toàn diện
 * và cung cấp cơ chế Transaction an toàn với rollback tự động khi có lỗi.
 */
class DatabaseConnection
{
    private static ?self $instance = null;
    private PDO $pdo;
    private int $txDepth = 0;

    public static function resolveDatabaseName(): string
    {
        $forceDb = getenv('FORCE_DB_NAME');
        if ($forceDb !== false && $forceDb !== '') {
            return $forceDb;
        }
        $osDb = getenv('DB_NAME');
        $activeDb = Env::getString('ACTIVE_DB_NAME', '');
        if ($osDb !== false && $osDb !== '' && $osDb !== 'st_cert_faculty_twin_demo_20261102') {
            return $osDb;
        }
        if ($activeDb !== '') {
            return $activeDb;
        }
        return Env::getString('DB_NAME', Env::getString('DB_DATABASE', 'smart_thesis'));
    }

    private function __construct()
    {
        $host = Env::getString('DB_HOST', 'mysql');
        $port = Env::getInt('DB_PORT', 3306);
        $user = Env::getString('DB_USER', Env::getString('DB_USERNAME', 'root'));
        $pass = Env::getString('DB_PASSWORD', Env::getString('DB_PASS', ''));
        $name = self::resolveDatabaseName();
        // Only use unix_socket when explicitly configured by the operator via DB_SOCKET;
        // never fall back to pdo_mysql.default_socket to preserve TCP host/port semantics.
        $socket = Env::getString('DB_SOCKET', '');

        $dsn = $socket !== ''
            ? "mysql:unix_socket={$socket};dbname={$name};charset=utf8mb4"
            : "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
            $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
        }

        try {
            $this->pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            error_log("Database connection error: " . $e->getMessage());
            if (PHP_SAPI === 'cli' || Env::isDebug()) {
                throw new RuntimeException("Database connection failed: " . $e->getMessage(), (int)$e->getCode(), $e);
            }
            throw new RuntimeException("Database connection failed. Please contact administrator.", 500, $e);
        }
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function resetInstance(): void
    {
        self::$instance = null;
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    public function lastInsertId(?string $name = null): int
    {
        return (int)$this->pdo->lastInsertId($name);
    }

    public function beginTransaction(): bool
    {
        if (!$this->pdo->inTransaction()) {
            $this->txDepth = 0;
            $started = $this->pdo->beginTransaction();
            if ($started) {
                $this->txDepth = 1;
            }
            return $started;
        }

        // Preserve any externally started PDO transaction at depth 1 before opening a SAVEPOINT.
        if ($this->txDepth === 0) {
            $this->txDepth = 1;
        }
        $this->txDepth++;
        $this->pdo->exec("SAVEPOINT st_sp_{$this->txDepth}");
        return true;
    }

    public function commit(): bool
    {
        if (!$this->pdo->inTransaction()) {
            $this->txDepth = 0;
            return false;
        }

        if ($this->txDepth > 1) {
            $savepoint = "st_sp_{$this->txDepth}";
            $this->txDepth--;
            $this->pdo->exec("RELEASE SAVEPOINT {$savepoint}");
            return true;
        }

        $this->txDepth = 0;
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        if (!$this->pdo->inTransaction()) {
            $this->txDepth = 0;
            return false;
        }

        if ($this->txDepth > 1) {
            $savepoint = "st_sp_{$this->txDepth}";
            $this->txDepth--;
            $this->pdo->exec("ROLLBACK TO SAVEPOINT {$savepoint}");
            $this->pdo->exec("RELEASE SAVEPOINT {$savepoint}");
            return true;
        }

        $this->txDepth = 0;
        return $this->pdo->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }

    /**
     * Thực thi một callback bên trong Database Transaction. Tự động commit hoặc rollback khi có exception.
     *
     * @template T
     * @param callable(DatabaseConnection): T $callback
     * @return T
     * @throws Throwable
     */
    public function transactional(callable $callback): mixed
    {
        $this->beginTransaction();
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
