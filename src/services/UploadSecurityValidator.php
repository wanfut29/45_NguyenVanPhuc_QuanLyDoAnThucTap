<?php

declare(strict_types=1);

/**
 * UploadSecurityValidator
 * Centralized fail-closed validator for uploaded files (BUG-REG-038).
 * Verifies PHP upload status, file size bounds, extension whitelist,
 * real finfo MIME type, and binary magic-byte signatures.
 */
final class UploadSecurityValidator
{
    /**
     * Validate a single $_FILES entry against allowed extensions, MIME types, and max byte size.
     *
     * @param array<string, mixed> $file
     * @param string[] $allowedExts
     * @param string[] $allowedMimes
     * @return array{ok: bool, error: ?string}
     */
    public static function validateFile(array $file, array $allowedExts, array $allowedMimes, int $maxBytes): array
    {
        if (!isset($file['error'], $file['tmp_name'], $file['name'])) {
            return ['ok' => false, 'error' => 'Dữ liệu tệp tải lên không hợp lệ.'];
        }

        $uploadError = (int)$file['error'];
        if ($uploadError !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => self::describeUploadError($uploadError)];
        }

        $origName = is_string($file['name']) ? trim($file['name']) : '';
        if ($origName === '' || str_contains($origName, "\0")) {
            return ['ok' => false, 'error' => 'Tên tệp không hợp lệ.'];
        }

        // Reject double/executable extensions disguised before a safe suffix (e.g. shell.php.pdf)
        if (preg_match('/\.(?:php\d*|phtml|phar|shtml|cgi|pl|py|sh|bat|cmd|exe|dll|jsp|asp|aspx)(?:\.|$)/i', $origName)) {
            return ['ok' => false, 'error' => 'Tên tệp chứa phần mở rộng thực thi bị cấm.'];
        }

        $tmpName = is_string($file['tmp_name']) ? $file['tmp_name'] : '';
        if ($tmpName === '' || !is_file($tmpName) || !is_readable($tmpName)) {
            return ['ok' => false, 'error' => 'Không tìm thấy tệp tạm hợp lệ sau khi tải lên.'];
        }

        $realSize = @filesize($tmpName);
        $reportedSize = isset($file['size']) ? (int)$file['size'] : (int)$realSize;
        $effectiveSize = ($realSize !== false && $realSize > 0) ? (int)$realSize : $reportedSize;

        if ($effectiveSize <= 0) {
            return ['ok' => false, 'error' => 'Tệp tải lên bị rỗng hoặc không hợp lệ.'];
        }

        if ($maxBytes > 0 && $effectiveSize > $maxBytes) {
            return [
                'ok' => false,
                'error' => 'Dung lượng tệp vượt quá giới hạn cho phép (' . self::formatBytes($maxBytes) . ').',
            ];
        }

        $normalizedExts = array_values(array_unique(array_filter(array_map(
            static fn($ext): string => ltrim(strtolower(trim((string)$ext)), '.'),
            $allowedExts
        ), static fn(string $ext): bool => $ext !== '')));

        $ext = strtolower((string)pathinfo($origName, PATHINFO_EXTENSION));
        if ($ext === '' || !in_array($ext, $normalizedExts, true)) {
            return ['ok' => false, 'error' => 'Phần mở rộng tệp không nằm trong danh sách cho phép.'];
        }

        $normalizedMimes = array_values(array_unique(array_filter(array_map(
            static fn($mime): string => strtolower(trim((string)$mime)),
            $allowedMimes
        ), static fn(string $mime): bool => $mime !== '')));

        if (!class_exists(\finfo::class)) {
            return ['ok' => false, 'error' => 'Hệ thống thiếu extension fileinfo để kiểm tra tệp.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower(trim((string)($finfo->file($tmpName) ?: '')));
        if ($detectedMime === '') {
            return ['ok' => false, 'error' => 'Không thể xác định loại MIME thực của tệp.'];
        }

        if (str_contains($detectedMime, 'php') || in_array($detectedMime, ['text/html', 'application/xhtml+xml', 'application/x-executable', 'application/x-dosexec'], true)) {
            if (!in_array($detectedMime, $normalizedMimes, true)) {
                return ['ok' => false, 'error' => 'Loại nội dung tệp bị chặn vì lý do bảo mật (' . $detectedMime . ').'];
            }
        }

        if (!self::isMimeAllowedForExtension($ext, $detectedMime, $normalizedMimes)) {
            return [
                'ok' => false,
                'error' => 'Loại tệp thực tế (' . $detectedMime . ') không khớp với định dạng được phép.',
            ];
        }

        if (!self::matchesMagicSignature($tmpName, $ext)) {
            return [
                'ok' => false,
                'error' => 'Chữ ký nhị phân (magic bytes) của tệp không khớp với định dạng .' . $ext . '.',
            ];
        }

        if (self::containsEmbeddedPhpTag($tmpName)) {
            return [
                'ok' => false,
                'error' => 'Tệp chứa mã thực thi PHP nhúng không hợp lệ.',
            ];
        }

        return ['ok' => true, 'error' => null];
    }

    /**
     * @param string[] $allowedMimes
     */
    private static function isMimeAllowedForExtension(string $ext, string $detectedMime, array $allowedMimes): bool
    {
        if (in_array($detectedMime, $allowedMimes, true)) {
            return true;
        }

        if ($ext === 'pdf' && $detectedMime === 'application/x-pdf' && in_array('application/pdf', $allowedMimes, true)) {
            return true;
        }

        if ($ext === 'jpg' || $ext === 'jpeg') {
            if ($detectedMime === 'image/pjpeg' && (in_array('image/jpeg', $allowedMimes, true) || in_array('image/jpg', $allowedMimes, true))) {
                return true;
            }
        }

        $ooxmlMap = [
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        ];
        if (isset($ooxmlMap[$ext]) && $detectedMime === 'application/zip' && in_array($ooxmlMap[$ext], $allowedMimes, true)) {
            return true;
        }

        if ($ext === 'csv' && in_array($detectedMime, ['text/plain', 'text/csv', 'application/csv'], true)) {
            foreach (['text/csv', 'application/csv', 'text/plain'] as $csvMime) {
                if (in_array($csvMime, $allowedMimes, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function matchesMagicSignature(string $tmpName, string $ext): bool
    {
        $handle = @fopen($tmpName, 'rb');
        if ($handle === false) {
            return false;
        }
        $head = (string)fread($handle, 1024);
        fclose($handle);

        return match ($ext) {
            'pdf' => str_contains($head, '%PDF-'),
            'png' => str_starts_with($head, "\x89PNG\r\n\x1a\n"),
            'jpg', 'jpeg' => str_starts_with($head, "\xFF\xD8\xFF"),
            'gif' => str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a'),
            'webp' => strlen($head) >= 12 && str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP',
            'zip', 'docx', 'xlsx', 'pptx' => str_starts_with($head, "PK\x03\x04")
                || str_starts_with($head, "PK\x05\x06")
                || str_starts_with($head, "PK\x07\x08"),
            'doc', 'xls', 'ppt' => str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1"),
            default => true,
        };
    }

    private static function containsEmbeddedPhpTag(string $tmpName): bool
    {
        $handle = @fopen($tmpName, 'rb');
        if ($handle === false) {
            return false;
        }
        $chunk = (string)fread($handle, 8192);
        fclose($handle);

        return stripos($chunk, '<?php') !== false;
    }

    private static function describeUploadError(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Dung lượng tệp vượt quá giới hạn cho phép của máy chủ.',
            UPLOAD_ERR_PARTIAL => 'Tệp chỉ được tải lên một phần, vui lòng thử lại.',
            UPLOAD_ERR_NO_FILE => 'Vui lòng chọn một tệp để tải lên.',
            UPLOAD_ERR_NO_TMP_DIR => 'Máy chủ thiếu thư mục tạm để xử lý tệp.',
            UPLOAD_ERR_CANT_WRITE => 'Không thể ghi tệp tải lên vào ổ đĩa.',
            UPLOAD_ERR_EXTENSION => 'Tiện ích mở rộng PHP đã chặn quá trình tải tệp.',
            default => 'Lỗi tải tệp lên (mã ' . $errorCode . ').',
        };
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . 'MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . 'KB';
        }
        return $bytes . 'B';
    }
}
