<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Infrastructure;

use SmartThesis\Modules\Defense\Domain\DigitalSignatureServiceInterface;

/**
 * DigitalSignatureAdapter — Bộ điều hợp tương thích ngược cho việc tạo token phê duyệt của Trưởng khoa.
 *
 * @deprecated Thay thế bằng OpaqueApprovalTokenAdapter. Phân loại chuẩn: Type D Opaque Pseudorandom Approval Token.
 * Không thực thi chữ ký số mật mã.
 */
class DigitalSignatureAdapter extends OpaqueApprovalTokenAdapter implements DigitalSignatureServiceInterface
{
    public function generateDeanSignatureToken(int $defenseId, int $deanId): string
    {
        return $this->generateDeanApprovalToken($defenseId, $deanId);
    }
}
