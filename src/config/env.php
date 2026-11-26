<?php
/**
 * config/env.php — Environment Variable Loader
 *
 * Parse file .env và nạp vào $_ENV + getenv() để toàn hệ thống dùng được.
 * Không cần cài thư viện ngoài (vlucas/phpdotenv...).
 *
 * Sử dụng:
 *   require_once __DIR__ . '/env.php';
 *   $key = env('GEMINI_API_KEY');
 */

// Chỉ load 1 lần dù require nhiều lần
if (!defined('ENV_LOADED')) {
    define('ENV_LOADED', true);

    $envFile = dirname(__DIR__) . '/.env';

    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            // Bỏ qua comment và dòng trống
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            // Tách tại dấu = đầu tiên (cho phép giá trị có dấu =)
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }
            $key   = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));

            // Loại bỏ comment phía sau giá trị (Ví dụ: SSL_VERIFY=false # CMD)
            $cPos = strpos($value, '#');
            if ($cPos !== false) {
                $value = trim(substr($value, 0, $cPos));
            }

            // Bỏ dấu nháy nếu có
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last  = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            $existing = getenv($key);
            if ($existing !== false && $existing !== '') {
                if (!array_key_exists($key, $_ENV) || $_ENV[$key] === '') {
                    $_ENV[$key] = (string)$existing;
                }
            } elseif (!array_key_exists($key, $_ENV) || $_ENV[$key] === '') {
                $_ENV[$key] = $value;
                putenv("{$key}={$value}");
            }
        }
    }
}

/**
 * Lấy giá trị biến môi trường với fallback.
 *
 * @param string $key     Tên biến
 * @param mixed  $default Giá trị mặc định nếu không tìm thấy
 */
function env(string $key, $default = null)
{
    $val = $_ENV[$key] ?? getenv($key);
    return ($val !== false && $val !== '') ? $val : $default;
}
