<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Storage;

use RuntimeException;
use SmartThesis\Shared\Infrastructure\Configuration\Env;

/**
 * LocalStorageAdapter — Lưu trữ tệp trên hệ thống tệp cục bộ máy chủ (Local Filesystem).
 *
 * Tự động tạo thư mục con, bảo vệ chống Path Traversal và hỗ trợ kiểm tra tính toàn vẹn SHA-256.
 */
class LocalStorageAdapter implements StorageInterface
{
    private string $baseDirectory;
    private string $baseUrl;

    public static function resolveBaseDirectory(?string $defaultDir = null): string
    {
        if ($defaultDir === null) {
            $defaultDir = dirname(__DIR__, 4) . '/src/uploads';
            if (!is_dir($defaultDir) && is_dir('/var/www/html/uploads')) {
                $defaultDir = '/var/www/html/uploads';
            }
        }
        $forcePath = getenv('FORCE_STORAGE_LOCAL_PATH');
        if ($forcePath !== false && $forcePath !== '') {
            return rtrim($forcePath, '/\\');
        }
        $osPath = getenv('STORAGE_LOCAL_PATH');
        $activePath = Env::getString('ACTIVE_STORAGE_LOCAL_PATH', '');
        if ($osPath !== false && $osPath !== '' && $osPath !== '/twin-storage') {
            return rtrim($osPath, '/\\');
        }
        if ($activePath !== '') {
            return rtrim($activePath, '/\\');
        }
        return rtrim(Env::getString('STORAGE_LOCAL_PATH', $defaultDir), '/\\');
    }

    public function __construct(?string $baseDirectory = null, ?string $baseUrl = null)
    {
        $defaultDir = dirname(__DIR__, 4) . '/src/uploads';
        if (!is_dir($defaultDir) && is_dir('/var/www/html/uploads')) {
            $defaultDir = '/var/www/html/uploads';
        }

        $this->baseDirectory = $baseDirectory !== null
            ? rtrim($baseDirectory, '/\\')
            : self::resolveBaseDirectory($defaultDir);
        $this->baseUrl = rtrim($baseUrl ?? Env::getString('STORAGE_BASE_URL', '/uploads'), '/\\');

        if (!is_dir($this->baseDirectory)) {
            @mkdir($this->baseDirectory, 0775, true);
        }
    }

    /**
     * Chuẩn hóa và làm sạch đường dẫn để ngăn chặn Directory Traversal.
     */
    private function sanitizePath(string $path): string
    {
        $path = str_replace(["\0", "\\"], ['', '/'], $path);
        $segments = explode('/', $path);
        $safeSegments = [];

        foreach ($segments as $segment) {
            $segment = trim($segment);
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                // Ngăn chặn leo thư mục cha
                continue;
            }
            $safeSegments[] = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $segment);
        }

        return implode('/', $safeSegments);
    }

    private function getFullPath(string $identifier): string
    {
        $cleanPath = $this->sanitizePath($identifier);
        return $this->baseDirectory . '/' . $cleanPath;
    }

    public function store(string $path, string $content): string
    {
        $cleanPath = $this->sanitizePath($path);
        if (empty($cleanPath)) {
            throw new RuntimeException("Invalid storage path provided.");
        }

        $fullPath = $this->baseDirectory . '/' . $cleanPath;
        $dir = dirname($fullPath);

        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException("Unable to create storage directory: {$dir}");
            }
        }

        if (file_put_contents($fullPath, $content) === false) {
            throw new RuntimeException("Failed to write content to: {$fullPath}");
        }

        return $cleanPath;
    }

    /**
     * Sao chép trực tiếp tệp từ đường dẫn tạm vào Local Storage nhằm tránh nạp toàn bộ tệp lớn vào RAM.
     */
    public function storeFromPath(string $path, string $sourceFilePath): string
    {
        if (!is_file($sourceFilePath) || !is_readable($sourceFilePath)) {
            throw new RuntimeException("Source file is missing or unreadable.");
        }

        $cleanPath = $this->sanitizePath($path);
        if (empty($cleanPath)) {
            throw new RuntimeException("Invalid storage path provided.");
        }

        $fullPath = $this->baseDirectory . '/' . $cleanPath;
        $dir = dirname($fullPath);

        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new RuntimeException("Unable to create storage directory: {$dir}");
            }
        }

        if (!@copy($sourceFilePath, $fullPath)) {
            throw new RuntimeException("Failed to stream copy file to: {$fullPath}");
        }

        return $cleanPath;
    }

    public function get(string $identifier): ?string
    {
        $fullPath = $this->getFullPath($identifier);
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            return null;
        }

        $content = file_get_contents($fullPath);
        return $content === false ? null : $content;
    }

    public function exists(string $identifier): bool
    {
        $fullPath = $this->getFullPath($identifier);
        return file_exists($fullPath) && is_file($fullPath);
    }

    public function delete(string $identifier): bool
    {
        $fullPath = $this->getFullPath($identifier);
        if (file_exists($fullPath) && is_file($fullPath)) {
            return @unlink($fullPath);
        }
        return false;
    }

    public function getUrl(string $identifier): string
    {
        $cleanPath = $this->sanitizePath($identifier);
        return $this->baseUrl . '/' . $cleanPath;
    }

    public function getSha256(string $identifier): ?string
    {
        $fullPath = $this->getFullPath($identifier);
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            return null;
        }
        return hash_file('sha256', $fullPath) ?: null;
    }
}
