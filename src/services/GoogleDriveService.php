<?php

// Cần cấu hình composer require google/apiclient
require_once __DIR__ . '/../vendor/autoload.php';

class GoogleDriveService
{
    private $client;
    private $service;
    private $is_authenticated = false;
    private $auth_error = '';

    /** No network or credentials accessed merely by constructing a page service. */
    public function __construct() {}

    private function ensureAccessToken(): void
    {
        require_once __DIR__ . '/../config/env.php';
        $clientId = (string)env('GOOGLE_CLIENT_ID', '');
        $clientSecret = (string)env('GOOGLE_CLIENT_SECRET', '');
        $refreshToken = (string)env('GOOGLE_REFRESH_TOKEN', '');
        if ($clientId === '' || $clientSecret === '' || $refreshToken === '') {
            throw new RuntimeException('GOOGLE_DRIVE_NOT_CONFIGURED');
        }
        if (!class_exists('Google_Client')) {
            throw new RuntimeException('GOOGLE_DRIVE_SDK_UNAVAILABLE');
        }
        try {
            if ($this->client === null) {
                $this->client = new \Google_Client();
                $this->client->setApplicationName('Smart-Thesis');
                $this->client->setScopes([\Google_Service_Drive::DRIVE]);
                $this->client->setClientId($clientId);
                $this->client->setClientSecret($clientSecret);
                // Google/Guzzle defaults verify against the trusted system CA store.
                $this->client->setHttpClient(new \GuzzleHttp\Client(['verify' => true, 'timeout' => 10]));
            }
            if (!$this->is_authenticated || $this->client->isAccessTokenExpired()) {
                $token = $this->client->fetchAccessTokenWithRefreshToken($refreshToken);
                if (!is_array($token) || isset($token['error']) || empty($token['access_token'])) {
                    throw new RuntimeException('GOOGLE_DRIVE_AUTH_UNAVAILABLE');
                }
                $this->client->setAccessToken($token);
                $this->service = new \Google_Service_Drive($this->client);
                $this->is_authenticated = true;
            }
        } catch (Throwable $e) {
            $this->is_authenticated = false;
            throw new RuntimeException('GOOGLE_DRIVE_UNAVAILABLE');
        }
    }

    /**
     * Tải tệp lên Google Drive
     * 
     * @param string $fileTmpPath Đường dẫn tạm của tệp trên máy chủ (từ $_FILES)
     * @param string $fileName Tên hiển thị gốc của tệp tin 
     * @param string $mimeType Kiểu Mime Type của tệp
     * @param string $folderId (Optional) ID của thư mục chỉ định trên Google Drive
     * @return array [file_id, webViewLink, webContentLink]
     */
    public function uploadFile($fileTmpPath, $fileName, $mimeType, $folderId = null)
    {
        require_once __DIR__ . '/../config/env.php';
        if ((string)env('APP_ENV', '') === 'test' && strtolower((string)env('GOOGLE_DRIVE_SANDBOX_MODE', '')) === 'true') {
            $fileSize = @filesize($fileTmpPath);
            if (!$fileSize) {
                throw new Exception("Tệp đính kèm trống (0 bytes). Vui lòng kiểm tra lại.");
            }
            $dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'st_gdrive_sandbox';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $id = 'gdrive_sbx_' . bin2hex(random_bytes(8)) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename((string)$fileName));
            @copy($fileTmpPath, $dir . DIRECTORY_SEPARATOR . $id);
            return [
                'file_id' => $id,
                'webViewLink' => "https://drive.google.com/file/d/{$id}/view",
                'webContentLink' => "https://drive.google.com/uc?id={$id}&export=download"
            ];
        }
        $this->ensureAccessToken();
        try {
            $fileMetaData = new \Google_Service_Drive_DriveFile([
                'name' => $fileName
            ]);

            if ($folderId) {
                $fileMetaData->setParents([$folderId]);
            }

            $fileSize = filesize($fileTmpPath);
            if ($fileSize === 0) {
                throw new Exception("Tệp đính kèm trống (0 bytes). Vui lòng kiểm tra lại.");
            }

            if (empty($mimeType)) {
                $mimeType = mime_content_type($fileTmpPath) ?: 'application/octet-stream';
            }

            // Sử dụng Resumable Upload
            $this->client->setDefer(true);
            $request = $this->service->files->create($fileMetaData, [
                'fields' => 'id, webViewLink, webContentLink',
                'supportsAllDrives' => true,
                'uploadType' => 'resumable'
            ]);

            $chunkSizeBytes = 2 * 1024 * 1024; // 2MB chunk
            $media = new \Google_Http_MediaFileUpload(
                $this->client,
                $request,
                $mimeType,
                null,
                true,
                $chunkSizeBytes
            );
            $media->setFileSize($fileSize);

            $status = false;
            $handle = fopen($fileTmpPath, "rb");
            while (!$status && !feof($handle)) {
                $chunk = fread($handle, $chunkSizeBytes);
                $status = $media->nextChunk($chunk);
            }
            fclose($handle);

            $this->client->setDefer(false);
            $result = $status;

            if (!$result) {
                throw new Exception("Quá trình truyền tải Cloud bị gián đoạn.");
            }

            // Keep uploaded academic documents private; download authorization stays server-side.
            if (empty($result->id)) {
                throw new RuntimeException('GOOGLE_DRIVE_UPLOAD_FAILED');
            }

            return [
                'file_id' => $result->id,
                'webViewLink' => $result->webViewLink,
                'webContentLink' => $result->webContentLink
            ];
        } catch (\Google_Service_Exception $e) {
            $msg = $e->getMessage();
            $errBody = json_decode($msg, true);
            $reason = $errBody['error']['errors'][0]['reason'] ?? 'unknown';
            $detail = $errBody['error']['message'] ?? $msg;

            error_log('Google Drive operation failed.');

            if ($reason === 'storageQuotaExceeded' || strpos($msg, 'storage quota') !== false) {
                throw new Exception("Lỗi: Hết dung lượng lưu trữ trên Google Drive.");
            }

            throw new RuntimeException('GOOGLE_DRIVE_UPLOAD_FAILED');
        } catch (Exception $e) {
            error_log('Google Drive operation failed.');
            throw new RuntimeException('GOOGLE_DRIVE_UPLOAD_FAILED');
        }
    }

    /**
     * Tải tệp theo luồng byte (Stream) trực tiếp từ Google Drive đóng vai trò làm proxy server.
     * 
     * @param string $fileId ID nguyên bản của File trên drive
     * @return \Psr\Http\Message\StreamInterface Luồng dữ liệu (stream bytes)
     */
    public function downloadFile($fileId)
    {
        $this->ensureAccessToken();
        try {
            // Truyền 'alt' => 'media' để lấy dữ liệu raw stream
            $response = $this->service->files->get($fileId, [
                'alt' => 'media',
                'supportsAllDrives' => true
            ]);

            return $response->getBody(); // PSR-7 StreamInterface
        } catch (Exception $e) {
            error_log('Google Drive operation failed.');
            throw new Exception("Hiện không thể thực hiện tải xuống tệp này đính kèm này.");
        }
    }

    /**
     * Xuất tệp (Dành cho Google Docs, Sheets, Slides) sang định dạng khác
     */
    public function exportFile($fileId, $mimeType)
    {
        $this->ensureAccessToken();
        try {
            $response = $this->service->files->export($fileId, $mimeType, [
                'supportsAllDrives' => true
            ]);
            return $response->getBody()->getContents();
        } catch (Exception $e) {
            error_log('Google Drive operation failed.');
            throw new Exception("Không thể xuất nội dung tệp ở định dạng yêu cầu.");
        }
    }

    /**
     * Lấy thẻ định dạng gốc và các metadata cơ bản của file
     */
    public function getFileMetadata($fileId)
    {
        $this->ensureAccessToken();
        try {
            $file = $this->service->files->get($fileId, [
                'fields' => 'name, mimeType, size, webViewLink, webContentLink',
                'supportsAllDrives' => true
            ]);
            return $file;
        } catch (Exception $e) {
            error_log('Google Drive operation failed.');
            throw new Exception("Không thể lấy dữ liệu thông tin tệp.");
        }
    }
    /**
     * Tìm thư mục theo tên trong một thư mục cha cụ thể.
     */
    public function findFolderByName($name, $parentId = null)
    {
        $this->ensureAccessToken();
        $query = "name = '" . str_replace("'", "\\'", $name) . "' and mimeType = 'application/vnd.google-apps.folder' and trashed = false";
        if ($parentId) {
            $query .= " and '" . $parentId . "' in parents";
        }

        $optParams = [
            'q' => $query,
            'fields' => 'files(id, name)',
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
        ];

        try {
            $results = $this->service->files->listFiles($optParams);
            return count($results->getFiles()) > 0 ? $results->getFiles()[0] : null;
        } catch (Exception $e) {
            error_log('Google Drive operation failed.');
            throw new RuntimeException('GOOGLE_DRIVE_LOOKUP_FAILED');
        }
    }

    /**
     * Tạo thư mục mới trên Google Drive.
     */
    public function createFolder($name, $parentId = null)
    {
        $this->ensureAccessToken();
        try {
            $fileMetadata = new \Google_Service_Drive_DriveFile([
                'name' => $name,
                'mimeType' => 'application/vnd.google-apps.folder'
            ]);

            if ($parentId) {
                $fileMetadata->setParents([$parentId]);
            }

            $folder = $this->service->files->create($fileMetadata, [
                'fields' => 'id',
                'supportsAllDrives' => true
            ]);

            return $folder->id;
        } catch (Exception $e) {
            error_log('Google Drive operation failed.');
            throw new RuntimeException('GOOGLE_DRIVE_FOLDER_FAILED');
        }
    }

    /**
     * Lấy ID của thư mục cuối cùng trong đường dẫn. Nếu chưa có thì tự động tạo.
     * 
     * @param array $pathParts Mảng các tên thư mục (VD: ['2024-2025', 'CNTT', 'sv01'])
     * @param string $rootId ID thư mục gốc bắt đầu duyệt
     * @return string ID của thư mục đích
     */
    public function getOrCreateFolderByPath(array $pathParts, $rootId = 'root')
    {
        $this->ensureAccessToken();

        $currentParentId = $rootId;

        foreach ($pathParts as $part) {
            $part = trim($part);
            if (empty($part)) continue;

            $folder = $this->findFolderByName($part, $currentParentId);
            if ($folder) {
                $currentParentId = $folder->id;
            } else {
                $currentParentId = $this->createFolder($part, $currentParentId);
            }
        }

        return $currentParentId;
    }

    /**
     * Tạo đường dẫn thư mục chuẩn Smart-Thesis CTUT Production.
     * 
     * @param array $meta [semester, type, class, student_id, student_name]
     * @return array Mảng các phần tử đường dẫn
     */
    public function buildSubmissionPathParts(array $meta): array
    {
        $semester = $meta['semester'] ?? 'HK_LOG';
        $typeFolder = ($meta['type'] === 'thesis') ? '01_Luong_Do_An' : '02_Luong_Thuc_Tap';
        $classFolder = "LOP_" . ($meta['class'] ?? 'UNCATEGORIZED');

        $path = [$semester, $typeFolder, $classFolder];

        // Nếu là Đồ án (Thesis), tạo thêm thư mục riêng cho từng SV để chứa nhiều file
        if ($meta['type'] === 'thesis') {
            $path[] = "[{$meta['student_id']}]_" . str_replace(' ', '_', $meta['student_name']);
        }

        return $path;
    }

    /**
     * Xóa tệp vĩnh viễn khỏi Google Drive.
     * 
     * @param string $fileId ID của tệp tin cần xóa
     * @return bool Trả về true nếu thành công
     */
    public function deleteFile($fileId)
    {
        $this->ensureAccessToken();
        try {
            if (empty($fileId)) return false;
            $this->service->files->delete($fileId, ['supportsAllDrives' => true]);
            return true;
        } catch (Exception $e) {
            error_log('Google Drive operation failed.');
            return false;
        }
    }
}
