<?php

declare(strict_types=1);

/**
 * services/DigitalSignatureService.php
 * 
 * Phân hệ B2B Security: Dịch vụ ký số tiếp nhận sinh viên.
 * Sử dụng cơ chế HMAC-SHA256 để đảm bảo tính toàn vẹn và chống giả mạo.
 */

require_once __DIR__ . '/../includes/helpers/CryptoHelper.php';

class DigitalSignatureService
{
    private string $internalSecret;

    public function __construct()
    {
        // Bí mật hệ thống được dùng làm Salt cấp cao cho chữ ký số
        $this->internalSecret = defined('SECRET_SALT') ? SECRET_SALT : 'B2B_INTERNAL_SECRET';
    }

    /**
     * Tạo chữ ký số cho hồ sơ tiếp nhận thực tập.
     * 
     * @param array $placementData Dữ liệu hồ sơ (student_id, enterprise_id, timestamp).
     * @return string Chữ ký số SHA-256.
     */
    public function signPlacement(array $placementData): string
    {
        // Sắp xếp dữ liệu theo key để đảm bảo payload đồng nhất
        ksort($placementData);
        $payload = json_encode($placementData);

        return CryptoHelper::sign($payload, $this->internalSecret);
    }

    /**
     * Xác thực chữ ký số của hồ sơ.
     * 
     * @param array $placementData
     * @param string $signature
     * @return bool
     */
    public function verifyPlacement(array $placementData, string $signature): bool
    {
        ksort($placementData);
        $payload = json_encode($placementData);

        return CryptoHelper::verify($payload, $signature, $this->internalSecret);
    }

    /**
     * Aliases for B2B Internship Acceptance Signing
     */
    public function signInternshipAcceptance(array $data): string
    {
        return $this->signPlacement($data);
    }

    public function verifySignature(array $data, string $signature): bool
    {
        return $this->verifyPlacement($data, $signature);
    }
}

