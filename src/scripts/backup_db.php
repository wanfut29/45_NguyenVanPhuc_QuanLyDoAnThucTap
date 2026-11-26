<?php

declare(strict_types=1);

/**
 * scripts/backup_db.php — Sao lưu Cơ sở dữ liệu tự động cho Smart-Thesis (CLI Only).
 *
 * Tiêu chí an toàn:
 * 1. Cô lập tuyệt đối: Chỉ chạy qua CLI, trả về 404 nếu truy cập từ Web.
 * 2. Bảo mật thông tin: Không truyền mật khẩu CSDL trong tham số dòng lệnh (sử dụng biến môi trường MYSQL_PWD).
 * 3. Vị trí an toàn: Thư mục lưu trữ backups/ nằm ngoài DocumentRoot (src/).
 * 4. Nén gzip và kiểm tra tính toàn vẹn (dung lượng file > 0).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/env.php';

use SmartThesis\Shared\Infrastructure\Configuration\Env;
use SmartThesis\Shared\Infrastructure\Observability\AppLogger;

$host = Env::getString('DB_HOST', '127.0.0.1');
$port = Env::getInt('DB_PORT', 3306);
$user = Env::getString('DB_USER', Env::getString('DB_USERNAME', 'root'));
$pass = Env::getString('DB_PASS', Env::getString('DB_PASSWORD', ''));
$name = Env::getString('DB_NAME', Env::getString('DB_DATABASE', 'smart_thesis'));

$backupDir = dirname(__DIR__, 2) . '/backups';
if (!is_dir($backupDir)) {
    if (!mkdir($backupDir, 0750, true) && !is_dir($backupDir)) {
        fwrite(STDERR, "[ERROR] Không thể tạo thư mục sao lưu: {$backupDir}\n");
        exit(1);
    }
}

// Tạo file .htaccess bảo vệ thư mục nếu chưa có
$htaccessFile = $backupDir . '/.htaccess';
if (!file_exists($htaccessFile)) {
    file_put_contents($htaccessFile, "Require all denied\n");
}

$timestamp = date('Ymd-His');
$rawSqlPath = $backupDir . "/smart-thesis-{$timestamp}.sql";
$gzPath = $rawSqlPath . '.gz';

AppLogger::info('backup.started', "Bắt đầu sao lưu cơ sở dữ liệu: {$name}", [
    'host' => $host,
    'port' => $port,
    'db'   => $name,
], 'Backup');

// Kiểm tra xem mysqldump có khả dụng không
$mysqldumpCheck = shell_exec('which mysqldump 2>/dev/null');
if (empty($mysqldumpCheck)) {
    $msg = "Tiện ích mysqldump không tồn tại trong môi trường hiện tại.";
    fwrite(STDERR, "[ENVIRONMENT BLOCKED] {$msg}\n");
    AppLogger::error('backup.failed', $msg, [], null, 'Backup');
    exit(1);
}

// Xây dựng lệnh mysqldump an toàn (KHÔNG in mật khẩu ra CLI args)
$cmd = sprintf(
    'mysqldump --no-tablespaces --host=%s --port=%d --user=%s --single-transaction --quick --routines --triggers %s',
    escapeshellarg($host),
    $port,
    escapeshellarg($user),
    escapeshellarg($name)
);

$descriptorSpec = [
    0 => ['pipe', 'r'],
    1 => ['file', $rawSqlPath, 'w'],
    2 => ['pipe', 'w']
];

$envVars = array_merge($_ENV, [
    'MYSQL_PWD' => $pass
]);

$process = proc_open($cmd, $descriptorSpec, $pipes, null, $envVars);

if (!is_resource($process)) {
    $msg = "Không thể khởi tạo tiến trình mysqldump.";
    fwrite(STDERR, "[ERROR] {$msg}\n");
    AppLogger::error('backup.failed', $msg, [], null, 'Backup');
    exit(1);
}

fclose($pipes[0]);
$stderrOutput = stream_get_contents($pipes[2]);
fclose($pipes[2]);

$exitCode = proc_close($process);

if ($exitCode !== 0 || !file_exists($rawSqlPath) || filesize($rawSqlPath) === 0) {
    if (file_exists($rawSqlPath)) {
        unlink($rawSqlPath);
    }
    $msg = "Sao lưu CSDL thất bại (Exit code: {$exitCode}): " . trim((string)$stderrOutput);
    fwrite(STDERR, "[ERROR] {$msg}\n");
    AppLogger::error('backup.failed', $msg, ['exit_code' => $exitCode], null, 'Backup');
    exit($exitCode !== 0 ? $exitCode : 1);
}

// Nén file bằng gzip nếu tiện ích gzip khả dụng
$gzipCheck = shell_exec('which gzip 2>/dev/null');
$finalPath = $rawSqlPath;
if (!empty($gzipCheck)) {
    exec('gzip -f ' . escapeshellarg($rawSqlPath), $gzipOut, $gzipCode);
    if ($gzipCode === 0 && file_exists($gzPath)) {
        $finalPath = $gzPath;
    }
}

$fileSize = filesize($finalPath);
$fileSizeMb = round($fileSize / (1024 * 1024), 2);

$successMsg = "Sao lưu thành công CSDL '{$name}' vào: {$finalPath} ({$fileSizeMb} MB)";
echo "[OK] {$successMsg}\n";

AppLogger::info('backup.completed', $successMsg, [
    'file'      => basename($finalPath),
    'size_byte' => $fileSize,
    'size_mb'   => $fileSizeMb,
], 'Backup');

exit(0);
