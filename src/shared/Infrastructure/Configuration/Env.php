<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Configuration;

use InvalidArgumentException;

/**
 * Env — Lớp truy xuất biến môi trường an toàn, có kiểm tra kiểu dữ liệu và fallback.
 */
class Env
{
    private static bool $loaded = false;

    public static function load(?string $envPath = null): void
    {
        if (self::$loaded) {
            return;
        }

        $path = $envPath ?? dirname(__DIR__, 4) . '/src/.env';
        if (!file_exists($path)) {
            // Fallback sang root dir nếu không nằm trong src/
            $path = dirname(__DIR__, 4) . '/.env';
        }

        if (file_exists($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }

                $pos = strpos($line, '=');
                if ($pos === false) {
                    continue;
                }

                $key   = trim(substr($line, 0, $pos));
                $value = trim(substr($line, $pos + 1));

                // Bỏ comment inline nếu có
                $cPos = strpos($value, '#');
                if ($cPos !== false) {
                    $value = trim(substr($value, 0, $cPos));
                }

                // Loại bỏ nháy kép/đơn
                if (strlen($value) >= 2) {
                    $first = $value[0];
                    $last  = $value[-1];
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

        self::$loaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::load();
        $val = $_ENV[$key] ?? getenv($key);
        if ($val === false || $val === null || $val === '') {
            return $default;
        }
        return $val;
    }

    public static function getString(string $key, string $default = ''): string
    {
        $val = self::get($key, $default);
        return is_string($val) ? $val : (string)$val;
    }

    public static function getInt(string $key, int $default = 0): int
    {
        $val = self::get($key, $default);
        return is_numeric($val) ? (int)$val : $default;
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $val = self::get($key, $default);
        if (is_bool($val)) {
            return $val;
        }
        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public static function require(string $key): string
    {
        $val = self::get($key);
        if ($val === null || $val === '') {
            throw new InvalidArgumentException("Required environment variable '{$key}' is missing or empty.");
        }
        return (string)$val;
    }

    public static function isProduction(): bool
    {
        return strtolower(self::getString('APP_ENV', 'production')) === 'production';
    }

    public static function isDebug(): bool
    {
        return self::getBool('APP_DEBUG', false);
    }
}
