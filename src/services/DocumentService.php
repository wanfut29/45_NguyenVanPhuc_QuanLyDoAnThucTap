<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/GoogleDriveService.php';
require_once __DIR__ . '/../config/db.php';

class DocumentService
{
    private $driveService;

    // Cấu hình Folder ID gốc mặc định cho toàn bộ hệ thống lưu trữ (ưu tiên GOOGLE_DRIVE_FOLDER_ID từ .env)
    private const SUBMISSIONS_ROOT_ID = '1wQP-DWOplkxAkOz1uH2nPR-7OzTNvSZh';

    public function __construct()
    {
        $this->driveService = new GoogleDriveService();
    }

    private function getSubmissionsRootId(): string
    {
        require_once __DIR__ . '/../config/env.php';
        $configured = trim((string)env('GOOGLE_DRIVE_FOLDER_ID', ''));
        return $configured !== '' ? $configured : self::SUBMISSIONS_ROOT_ID;
    }

    /**
     * Lưu trữ dự phòng trên hệ thống tệp cục bộ khi Google Drive chưa cấu hình / ngoại tuyến.
     */
    private function storeLocally(string $source_tmp_file, string $original_name, string $category): string
    {
        $content = @file_get_contents($source_tmp_file);
        if ($content === false) {
            throw new RuntimeException('LOCAL_STORAGE_READ_FAILED');
        }

        $safeCategory = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '_', $category) ?: 'general');
        $safeFilename = preg_replace('/[^a-zA-Z0-9_.-]/', '_', basename($original_name)) ?: ('artifact_' . bin2hex(random_bytes(4)));
        $relativePath = $safeCategory . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '_' . $safeFilename;

        $adapter = new \SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter();
        $storedPath = $adapter->store($relativePath, $content);
        return 'local://' . $storedPath;
    }

    private function shouldFallbackToLocal(\RuntimeException $e): bool
    {
        $msg = $e->getMessage();
        return str_starts_with($msg, 'GOOGLE_DRIVE_');
    }

    /**
     * Lấy ngữ cảnh sinh viên (Niên khóa, Năm học, Lớp, MSSV) phục vụ phân cấp thư mục.
     */
    private function getStudentContext(int $student_id): array
    {
        // 1. Phân định năm học hiện tại (Lấy từ đợt đăng ký đang mở)
        $round = fetchOne("SELECT academic_year FROM registration_rounds WHERE status = 'open' ORDER BY id DESC LIMIT 1");
        $academic_year = $round['academic_year'] ?? date('Y') . '-' . (date('Y') + 1);

        // 2. Phân định thông tin sinh viên
        $user = fetchOne("SELECT username, class_name FROM users WHERE id = ?", [$student_id]);
        $username = $user['username'] ?? 'unknown_' . $student_id;
        $class_name = $user['class_name'] ?? 'General';

        // 3. Xử lý "Niên khóa" (Trích xuất từ mã lớp hoặc username, ví dụ: KTPM23 -> K2023)
        $cohort = 'Unknown';
        if (preg_match('/(\d{2})/', $class_name, $matches)) {
            $cohort = 'K20' . $matches[1];
        } elseif (preg_match('/(\d{2})/', $username, $matches)) {
            $cohort = 'K20' . $matches[1];
        }

        return [
            'cohort'   => $cohort,
            'year'     => preg_replace('/[^a-zA-Z0-9_-]/', '_', $academic_year),
            'class'    => preg_replace('/[^a-zA-Z0-9_-]/', '_', $class_name),
            'username' => $username
        ];
    }

    /**
     * Tải tệp lên Google Drive theo cấu trúc: Niên khóa / Năm học / Lớp học / MSSV / {danh_mục}
     */
    public function uploadToCloudStorage(string $source_tmp_file, string $original_name, string $mime_type, string $category = 'general', ?int $student_id = null): string
    {
        if (!$student_id && session_status() === PHP_SESSION_ACTIVE) {
            require_once __DIR__ . '/../includes/auth.php';
            $student_id = currentUser();
        }

        $context = $this->getStudentContext($student_id ?: 0);
        
        // Xây dựng mảng đường dẫn thư mục theo chuẩn hành chính mới:
        // [Niên khóa] / [Năm học] / [Khoa/Lớp] / [MSSV] / [Hạng mục]
        $pathParts = [
            'STUDENT_ARCHIVE',
            $context['cohort'],
            $context['year'],
            $context['class'],
            $context['username'],
            strtoupper($category)
        ];

        try {
            // Độ phân giải ID thư mục đích (Tự động tạo phân cấp nếu thiếu)
            $target_folder_id = $this->driveService->getOrCreateFolderByPath($pathParts, $this->getSubmissionsRootId());

            // Upload trực tiếp vào thư mục MSSV/Category
            $result = $this->driveService->uploadFile($source_tmp_file, $original_name, $mime_type, $target_folder_id);
            
            $id = $result['file_id'] ?? '';
            if (!is_string($id) || $id === '' || str_starts_with($id, 'mock_')) {
                throw new RuntimeException('GOOGLE_DRIVE_UPLOAD_NOT_DURABLE');
            }
            return 'gdrive://' . $id;
        } catch (\RuntimeException $e) {
            if ($this->shouldFallbackToLocal($e)) {
                return $this->storeLocally($source_tmp_file, $original_name, $category);
            }
            throw $e;
        }
    }

    /**
     * Tải tệp lên Google Drive cho Doanh nghiệp (B2B).
     * Cấu trúc: B2B_PARTNERS / [Tên Doanh nghiệp] / [Loại hồ sơ]
     */
    public function uploadEnterpriseFile(string $source_tmp_file, string $original_name, string $mime_type, string $category, int $enterprise_id): string
    {
        $ent = fetchOne("SELECT name FROM enterprises WHERE id = ?", [$enterprise_id]);
        $entName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $ent['name'] ?? 'Unknown_Enterprise');

        $pathParts = [
            'B2B_PARTNERS',
            $entName,
            strtoupper($category)
        ];

        try {
            $target_folder_id = $this->driveService->getOrCreateFolderByPath($pathParts, $this->getSubmissionsRootId());
            $result = $this->driveService->uploadFile($source_tmp_file, $original_name, $mime_type, $target_folder_id);
            
            $id = $result['file_id'] ?? '';
            if (!is_string($id) || $id === '' || str_starts_with($id, 'mock_')) {
                throw new RuntimeException('GOOGLE_DRIVE_UPLOAD_NOT_DURABLE');
            }
            return 'gdrive://' . $id;
        } catch (\RuntimeException $e) {
            if ($this->shouldFallbackToLocal($e)) {
                return $this->storeLocally($source_tmp_file, $original_name, 'enterprise_' . $category);
            }
            throw $e;
        }
    }

    /**
     * Chuyển URI gdrive:// thành URL Proxy nội bộ.
     */
    public function getCdnUrl(?string $storage_uri): ?string
    {
        if (empty($storage_uri)) {
            return null;
        }

        if (str_starts_with($storage_uri, 'gdrive://')) {
            require_once __DIR__ . '/../includes/security.php';
            $file_id = substr($storage_uri, strlen('gdrive://'));
            $token = mask($file_id);
            $baseRaw = defined('BASE_URL')
                ? (string)BASE_URL
                : (function_exists('env') ? (string)env('BASE_URL', '') : '');
            $base = rtrim(trim($baseRaw), '/');
            return $base . '/download.php?token=' . rawurlencode($token);
        }

        $reference = \SmartThesis\Modules\Submission\Domain\ArtifactReference::canonical($storage_uri);
        if ($reference !== null && str_starts_with($reference, 'local://')) {
            return '../includes/proxy_download.php?id=' . rawurlencode($reference);
        }

        return null;
    }

    /**
     * Xóa tệp khỏi bộ nhớ Cloud (gdrive://) hoặc cục bộ (local://)
     */
    public function deleteFile(?string $storage_uri): bool
    {
        if (empty($storage_uri)) {
            return false;
        }

        if (str_starts_with($storage_uri, 'local://')) {
            $adapter = new \SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter();
            return $adapter->delete(substr($storage_uri, strlen('local://')));
        }

        if (!str_starts_with($storage_uri, 'gdrive://')) {
            return false;
        }

        $file_id = substr($storage_uri, strlen('gdrive://'));
        return $this->driveService->deleteFile($file_id);
    }
}

