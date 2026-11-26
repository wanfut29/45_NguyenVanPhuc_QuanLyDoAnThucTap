<?php

declare(strict_types=1);

/**
 * scripts/restore_db.php — Khôi phục Cơ sở dữ liệu an toàn cho Smart-Thesis (CLI Only).
 *
 * Tiêu chuẩn an toàn phục hồi:
 * 1. Cô lập CLI tuyệt đối (trả về 404 nếu truy cập từ Web).
 * 2. Bắt buộc cờ xác nhận rõ ràng (--confirm) để ngăn ngừa ghi đè dữ liệu ngoài ý muốn.
 * 3. Kiểm tra tính hợp lệ và toàn vẹn của tệp sao lưu trước khi thực thi.
 * 4. Không để lộ mật khẩu trong danh sách tiến trình (dùng MYSQL_PWD).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/env.php';

$restore_auth = \SmartThesis\Shared\Infrastructure\Configuration\Env::getInt('ALLOW_PRODUCTION_RESTORE', 0);
if ($restore_auth !== 1) {
    fwrite(STDERR, "[ERROR] Khôi phục CSDL yêu cầu biến môi trường ALLOW_PRODUCTION_RESTORE=1.\n");
    exit(1);
}


use SmartThesis\Shared\Infrastructure\Configuration\Env;
use SmartThesis\Shared\Infrastructure\Observability\AppLogger;

$options = getopt('', ['file:', 'confirm', 'help']);

if (isset($options['help']) || empty($options['file'])) {
    echo "====================================================\n";
    echo "       SMART-THESIS: DATABASE RESTORE UTILITY       \n";
    echo "====================================================\n";
    echo "Sử dụng:\n";
    echo "  php src/scripts/restore_db.php --file=<path_to_backup> --confirm\n\n";
    echo "Tùy chọn:\n";
    echo "  --file=<path>   Đường dẫn tới tệp sao lưu (.sql hoặc .sql.gz)\n";
    echo "  --confirm       Cờ bắt buộc xác nhận thực hiện ghi đè CSDL\n";
    echo "  --help          Hiển thị trợ giúp này\n";
    exit(1);
}

if (!isset($options['confirm'])) {
    fwrite(STDERR, "[CẢNH BÁO NGUY HIỂM] Hành động này sẽ GHI ĐÈ toàn bộ dữ liệu hiện tại!\n");
    fwrite(STDERR, "Để tiếp tục, bạn phải truyền thêm cờ --confirm\n");
    exit(2);
}

$filePath = (string)$options['file'];
if (!file_exists($filePath)) {
    fwrite(STDERR, "[ERROR] Tệp sao lưu không tồn tại: {$filePath}\n");
    exit(1);
}

if (filesize($filePath) === 0) {
    fwrite(STDERR, "[ERROR] Tệp sao lưu rỗng (0 bytes): {$filePath}\n");
    exit(1);
}

$host = Env::getString('DB_HOST', '127.0.0.1');
$port = Env::getInt('DB_PORT', 3306);
$user = Env::getString('DB_USER', Env::getString('DB_USERNAME', 'root'));
$pass = Env::getString('DB_PASS', Env::getString('DB_PASSWORD', ''));
$name = Env::getString('DB_NAME', Env::getString('DB_DATABASE', 'smart_thesis'));

echo "[!] Đang chuẩn bị phục hồi CSDL '{$name}' trên {$host}:{$port} từ tệp:\n";
echo "    {$filePath}\n";

AppLogger::info('restore.started', "Bắt đầu phục hồi CSDL '{$name}'", [
    'host' => $host,
    'port' => $port,
    'db'   => $name,
    'file' => basename($filePath),
], 'Backup');

// Kiểm tra xem mysql client có khả dụng không
$mysqlCheck = shell_exec('which mysql 2>/dev/null');
if (empty($mysqlCheck)) {
    $msg = "Tiện ích mysql client không tồn tại trong môi trường hiện tại.";
    fwrite(STDERR, "[ENVIRONMENT BLOCKED] {$msg}\n");
    AppLogger::error('restore.failed', $msg, [], null, 'Backup');
    exit(1);
}

$isGz = str_ends_with(strtolower($filePath), '.gz');

if ($isGz) {
    $gunzipCheck = shell_exec('which gunzip 2>/dev/null');
    if (empty($gunzipCheck)) {
        fwrite(STDERR, "[ERROR] Tiện ích gunzip không khả dụng để giải nén file .gz.\n");
        exit(1);
    }
    $cmd = sprintf(
        'gunzip -c %s | mysql --host=%s --port=%d --user=%s %s',
        escapeshellarg($filePath),
        escapeshellarg($host),
        $port,
        escapeshellarg($user),
        escapeshellarg($name)
    );
} else {
    $cmd = sprintf(
        'mysql --host=%s --port=%d --user=%s %s < %s',
        escapeshellarg($host),
        $port,
        escapeshellarg($user),
        escapeshellarg($name),
        escapeshellarg($filePath)
    );
}

$descriptorSpec = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

$envVars = array_merge($_ENV, [
    'MYSQL_PWD' => $pass
]);

$process = proc_open($cmd, $descriptorSpec, $pipes, null, $envVars);

if (!is_resource($process)) {
    $msg = "Không thể khởi tạo tiến trình mysql restore.";
    fwrite(STDERR, "[ERROR] {$msg}\n");
    AppLogger::error('restore.failed', $msg, [], null, 'Backup');
    exit(1);
}

fclose($pipes[0]);
$stdout = stream_get_contents($pipes[1]);
fclose($pipes[1]);
$stderr = stream_get_contents($pipes[2]);
fclose($pipes[2]);

$exitCode = proc_close($process);

if ($exitCode !== 0) {
    $msg = "Phục hồi CSDL thất bại (Exit code: {$exitCode}): " . trim((string)$stderr);
    fwrite(STDERR, "[ERROR] {$msg}\n");
    AppLogger::error('restore.failed', $msg, ['exit_code' => $exitCode], null, 'Backup');
    exit($exitCode);
}

$successMsg = "Phục hồi thành công CSDL '{$name}' từ tệp: {$filePath}";
echo "[OK] {$successMsg}\n";

AppLogger::info('restore.completed', $successMsg, [
    'file' => basename($filePath),
    'db'   => $name,
], 'Backup');

exit(0);
