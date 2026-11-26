<?php
/**
 * config/db.php — Legacy Database Bridge (Milestone 1)
 *
 * Cầu nối tương thích ngược 100% cho toàn bộ hệ thống legacy,
 * ủy quyền kết nối và truy vấn CSDL cho SmartThesis\Shared\Infrastructure\Database\DatabaseConnection.
 *
 * TUYỆT ĐỐI KHÔNG XÓA tệp này khi còn mã nguồn legacy gọi trực tiếp.
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/env.php';

use SmartThesis\Shared\Infrastructure\Configuration\Env;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

date_default_timezone_set('Asia/Ho_Chi_Minh');

if (!defined('DB_HOST')) {
    define('DB_HOST', Env::getString('DB_HOST', 'mysql'));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', (string)Env::getInt('DB_PORT', 3306));
}
if (!defined('DB_USER')) {
    define('DB_USER', Env::getString('DB_USER', Env::getString('DB_USERNAME', 'root')));
}
if (!defined('DB_PASS')) {
    define('DB_PASS', Env::getString('DB_PASSWORD', Env::getString('DB_PASS', '')));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', DatabaseConnection::resolveDatabaseName());
}

// Khởi tạo $conn toàn cục tương thích ngược cho các trang gọi trực tiếp $conn
global $conn;
try {
    $conn = DatabaseConnection::getInstance()->getPdo();
} catch (Throwable $e) {
    error_log("Database connection error: " . $e->getMessage());
    $isDebug = Env::isDebug();
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Database connection failed: " . $e->getMessage() . "\n");
        exit(1);
    }
    http_response_code(500);
    if ($isDebug) {
        die("Database connection failed: " . $e->getMessage() . "\n");
    }
    die("Database connection failed. Please contact administrator.");
}

if (!function_exists('query')) {
    function query(string $sql, array $params = []): PDOStatement
    {
        return DatabaseConnection::getInstance()->query($sql, $params);
    }
}

if (!function_exists('fetchOne')) {
    function fetchOne(string $sql, array $params = []): ?array
    {
        return DatabaseConnection::getInstance()->fetchOne($sql, $params);
    }
}

if (!function_exists('fetch')) {
    function fetch(string $sql, array $params = []): ?array
    {
        return fetchOne($sql, $params);
    }
}

if (!function_exists('fetchAll')) {
    function fetchAll(string $sql, array $params = []): array
    {
        return DatabaseConnection::getInstance()->fetchAll($sql, $params);
    }
}

if (!function_exists('execute')) {
    function execute(string $sql, array $params = []): int
    {
        return DatabaseConnection::getInstance()->execute($sql, $params);
    }
}

if (!function_exists('lastId')) {
    function lastId(?string $name = null): int
    {
        return DatabaseConnection::getInstance()->lastInsertId($name);
    }
}
