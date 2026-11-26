<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Storage;

use Exception;
use RuntimeException;
use SmartThesis\Shared\Infrastructure\Configuration\Env;

/**
 * GoogleDriveStorageAdapter — Triển khai lưu trữ đám mây Google Drive tuân thủ StorageInterface.
 *
 * TOÀN BỘ thông tin xác thực được nạp an toàn từ biến môi trường (.env),
 * tuyệt đối không hardcode Client Secret hoặc Refresh Token trong mã nguồn.
 */
class GoogleDriveStorageAdapter implements StorageInterface
{
    private ?object $client = null;
    private ?object $service = null;
    private bool $isAuthenticated = false;
    private ?string $defaultFolderId;

    public function __construct(?string $folderId = null)
    {
        $this->defaultFolderId = $folderId ?? Env::get('GOOGLE_DRIVE_FOLDER_ID');
    }

    private function isSandboxMode(): bool
    {
        $appEnv = Env::getString('APP_ENV', getenv('APP_ENV') ?: '');
        $sandbox = Env::getString('GOOGLE_DRIVE_SANDBOX_MODE', getenv('GOOGLE_DRIVE_SANDBOX_MODE') ?: '');
        return $appEnv === 'test' && strtolower($sandbox) === 'true';
    }

    private function sandboxPath(string $identifier): string
    {
        $safeId = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($identifier));
        if ($safeId === '' || $safeId === '.' || $safeId === '..') {
            throw new RuntimeException('Invalid Google Drive sandbox file identifier.');
        }
        $dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'st_gdrive_sandbox';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir . DIRECTORY_SEPARATOR . $safeId;
    }

    private function initClient(): void
    {
        if ($this->isAuthenticated && $this->service !== null) {
            return;
        }

        if (!class_exists('\Google_Client')) {
            throw new RuntimeException("Thư viện google/apiclient chưa được nạp.");
        }

        $clientId     = Env::getString('GOOGLE_CLIENT_ID');
        $clientSecret = Env::getString('GOOGLE_CLIENT_SECRET');
        $refreshToken = Env::getString('GOOGLE_REFRESH_TOKEN');

        if (empty($clientId) || empty($clientSecret) || empty($refreshToken)) {
            throw new RuntimeException("Google Drive credentials chưa được cấu hình đầy đủ trong biến môi trường (.env).");
        }

        $client = new \Google_Client();
        $client->setApplicationName(Env::getString('APP_NAME', 'Smart-Thesis'));
        $client->setScopes([\Google_Service_Drive::DRIVE]);
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);

        try {
            $tokenResult = $client->fetchAccessTokenWithRefreshToken($refreshToken);
            if (isset($tokenResult['error'])) {
                throw new RuntimeException("Lỗi làm mới Access Token Google Drive: " . ($tokenResult['error_description'] ?? $tokenResult['error']));
            }
            $client->setAccessToken($tokenResult);
            $this->client = $client;
            $this->service = new \Google_Service_Drive($client);
            $this->isAuthenticated = true;
        } catch (Exception $e) {
            $this->isAuthenticated = false;
            throw new RuntimeException("Không thể xác thực Google Drive: " . $e->getMessage(), 0, $e);
        }
    }

    private function ensureToken(): void
    {
        $this->initClient();
        if ($this->client !== null && method_exists($this->client, 'isAccessTokenExpired') && $this->client->isAccessTokenExpired()) {
            $refreshToken = $this->client->getRefreshToken() ?: Env::getString('GOOGLE_REFRESH_TOKEN');
            if ($refreshToken) {
                $this->client->fetchAccessTokenWithRefreshToken($refreshToken);
            }
        }
    }

    public function store(string $path, string $content): string
    {
        if ($this->isSandboxMode()) {
            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($path));
            $id = 'gdrive_sbx_' . bin2hex(random_bytes(8)) . '_' . $safeName;
            file_put_contents($this->sandboxPath($id), $content);
            return $id;
        }
        $this->ensureToken();

        $fileMetadata = new \Google_Service_Drive_DriveFile([
            'name' => basename($path),
        ]);

        if (!empty($this->defaultFolderId)) {
            $fileMetadata->setParents([$this->defaultFolderId]);
        }

        $createdFile = $this->service->files->create($fileMetadata, [
            'data' => $content,
            'mimeType' => 'application/octet-stream',
            'uploadType' => 'multipart',
            'fields' => 'id, webViewLink',
        ]);

        return $createdFile->id;
    }

    public function get(string $identifier): ?string
    {
        if ($this->isSandboxMode()) {
            $p = $this->sandboxPath($identifier);
            return is_file($p) ? (string)file_get_contents($p) : null;
        }
        $this->ensureToken();
        try {
            $response = $this->service->files->get($identifier, [
                'alt' => 'media',
            ]);
            return (string)$response->getBody();
        } catch (Exception $e) {
            error_log("GoogleDrive get error: " . $e->getMessage());
            return null;
        }
    }

    public function exists(string $identifier): bool
    {
        if ($this->isSandboxMode()) {
            return is_file($this->sandboxPath($identifier));
        }
        $this->ensureToken();
        try {
            $this->service->files->get($identifier, ['fields' => 'id, trashed']);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public function delete(string $identifier): bool
    {
        if ($this->isSandboxMode()) {
            $p = $this->sandboxPath($identifier);
            return is_file($p) ? @unlink($p) : false;
        }
        $this->ensureToken();
        try {
            $this->service->files->delete($identifier);
            return true;
        } catch (Exception $e) {
            error_log("GoogleDrive delete error: " . $e->getMessage());
            return false;
        }
    }

    public function getUrl(string $identifier): string
    {
        if ($this->isSandboxMode()) {
            $safeId = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($identifier));
            return "https://drive.google.com/file/d/{$safeId}/view";
        }
        $this->ensureToken();
        try {
            $file = $this->service->files->get($identifier, ['fields' => 'webViewLink']);
            return $file->webViewLink ?? "https://drive.google.com/file/d/{$identifier}/view";
        } catch (Exception $e) {
            return "https://drive.google.com/file/d/{$identifier}/view";
        }
    }
}
