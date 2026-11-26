<?php

declare(strict_types=1);

/**
 * includes/security.php - Hệ thống Bảo vệ & Mã hóa URL Token
 * 
 * SECURITY REMEDIATION (M7.1B1 - P1-04):
 * - Loại bỏ hoàn toàn Nonce cố định trong mã hóa chuỗi (Static AES-CTR Nonce Vulnerability).
 * - Nâng cấp lên chuẩn mã hóa xác thực AEAD (AES-256-GCM) kèm Nonce ngẫu nhiên 12-byte và Auth Tag 16-byte.
 * - Định dạng token phiên bản: v2.<base64url(nonce)>.<base64url(ciphertext)>.<base64url(tag)>.
 * - Khóa bí mật (Key Material) được dẫn xuất từ SECRET_SALT thông qua hàm băm SHA-256 (32 bytes).
 * - Cơ chế Fail-Closed: Nếu SECRET_SALT rỗng hoặc chưa được cấu hình, hệ thống lập tức từ chối mã hóa/giải mã.
 * - Khả năng tương thích ngược (Backward Compatibility): Hỗ trợ giải mã tạm thời các token legacy cũ
 *   nhưng bắt buộc mọi truy cập tải file vẫn phải qua bước xác thực quyền tài nguyên tại download.php (M7.1A).
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../classes/CsrfManager.php';

use Hashids\Hashids;
use SmartThesis\Shared\Infrastructure\Configuration\Env;

if (!defined('SECRET_SALT')) {
    $salt = env('SECRET_SALT', '');
    if (empty($salt) && class_exists(Env::class)) {
        $salt = Env::getString('SECRET_SALT', '');
    }
    define('SECRET_SALT', $salt);
}

class SecurityHelper
{
    private static ?Hashids $hashids = null;

    /**
     * Dẫn xuất khóa mã hóa 256-bit từ SECRET_SALT (Fail-Closed nếu chưa cấu hình).
     */
    private static function getEncryptionKey(): string
    {
        $salt = defined('SECRET_SALT') ? (string)SECRET_SALT : '';
        if (trim($salt) === '') {
            error_log("[SecurityHelper Error] SECRET_SALT is not configured. Crypto fails closed.");
            throw new \RuntimeException("Bảo mật hệ thống bị gián đoạn: SECRET_SALT chưa được cấu hình trong môi trường.");
        }
        return hash('sha256', $salt, true); // 32 bytes binary
    }

    private static function initHashids(): void
    {
        if (self::$hashids === null) {
            $salt = defined('SECRET_SALT') ? (string)SECRET_SALT : 'DEFAULT_SALT';
            self::$hashids = new Hashids($salt, 8);
        }
    }

    /**
     * Mã hóa ID số (Database IDs)
     */
    public static function encodeId(int $id): string
    {
        self::initHashids();
        return self::$hashids->encode($id);
    }

    /**
     * Giải mã ID số
     */
    public static function decodeId(string $hash): ?int
    {
        self::initHashids();
        $numbers = self::$hashids->decode($hash);
        return !empty($numbers) ? (int)$numbers[0] : null;
    }

    /**
     * Mã hóa chuỗi nhạy cảm (Google Drive File IDs, download tokens)
     * Chuẩn bảo mật AEAD: AES-256-GCM với 12-byte random nonce và 16-byte authentication tag.
     */
    public static function mask(string $string): string
    {
        if ($string === '') {
            return '';
        }

        $key = self::getEncryptionKey();
        $nonce = random_bytes(12); // 96-bit nonce theo chuẩn NIST SP 800-38D cho GCM
        $tag = '';

        $ciphertext = openssl_encrypt(
            $string,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            16
        );

        if ($ciphertext === false || strlen($tag) !== 16) {
            error_log("[SecurityHelper Error] Failed to encrypt string with AES-256-GCM.");
            return '';
        }

        return 'v2.' . self::base64url_encode($nonce) . '.' . self::base64url_encode($ciphertext) . '.' . self::base64url_encode($tag);
    }

    /**
     * Giải mã chuỗi token bảo vệ.
     * Xác thực toàn vẹn (Tamper Proofing) qua Authentication Tag.
     * Trả về null nếu token bị sửa đổi, sai tag, sai khóa hoặc sai định dạng.
     */
    public static function unmask(string $hash): ?string
    {
        $hash = trim($hash);
        if ($hash === '') {
            return null;
        }

        // 1. Phân tích token v2 (AEAD AES-256-GCM)
        if (str_starts_with($hash, 'v2.')) {
            $parts = explode('.', $hash);
            if (count($parts) !== 4) {
                return null;
            }

            $nonce = self::base64url_decode($parts[1]);
            $ciphertext = self::base64url_decode($parts[2]);
            $tag = self::base64url_decode($parts[3]);

            if (strlen($nonce) !== 12 || strlen($tag) !== 16 || $ciphertext === false) {
                return null;
            }

            try {
                $key = self::getEncryptionKey();
            } catch (\Throwable $e) {
                return null;
            }

            $plaintext = openssl_decrypt(
                $ciphertext,
                'aes-256-gcm',
                $key,
                OPENSSL_RAW_DATA,
                $nonce,
                $tag
            );

            // openssl_decrypt trả về false nếu ciphertext hoặc tag bị giả mạo
            return $plaintext !== false ? $plaintext : null;
        }

        // 2. Tương thích ngược: Giải mã token legacy v1 (AES-256-CTR với nonce cũ)
        $salt = defined('SECRET_SALT') ? (string)SECRET_SALT : '';
        if ($salt === '') {
            return null;
        }

        $decoded = self::base64url_decode($hash);
        if ($decoded === false || $decoded === '') {
            return null;
        }

        $legacyNonce = "1234567890123456";
        $legacyPlaintext = openssl_decrypt($decoded, 'aes-256-ctr', $salt, 0, $legacyNonce);

        if (is_string($legacyPlaintext) && $legacyPlaintext !== '') {
            return $legacyPlaintext;
        }

        return null;
    }

    /**
     * Helper: Base64 URL Safe Encoding
     */
    public static function base64url_encode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Helper: Base64 URL Safe Decoding
     */
    public static function base64url_decode(string $data): string|false
    {
        $remainder = strlen($data) % 4;
        if ($remainder !== 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * Tạo chuỗi ngẫu nhiên (Dùng cho Mật khẩu tạm thời hoặc Mã khôi phục)
     */
    public static function generateRandomString(int $length = 8): string
    {
        $characters = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[random_int(0, $charactersLength - 1)];
        }
        return $randomString;
    }
}

/**
 * Global Shorthand Functions
 */
function encodeId(int $id): string { return SecurityHelper::encodeId($id); }
function decodeId(string $hash): ?int { return SecurityHelper::decodeId($hash); }
function mask(string $str): string { return SecurityHelper::mask($str); }
function unmask(string $hash): string { return SecurityHelper::unmask($hash) ?? ''; }
function generateRandomString(int $len = 8): string { return SecurityHelper::generateRandomString($len); }
