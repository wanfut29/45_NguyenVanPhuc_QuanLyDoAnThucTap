<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Infrastructure;

use SmartThesis\Modules\Defense\Domain\ApprovalTokenGeneratorInterface;

/**
 * OpaqueApprovalTokenAdapter — Phát sinh Type D Opaque Pseudorandom Approval Token cho quyết định phê duyệt của Trưởng khoa.
 *
 * Định dạng: SIG-<HEX4>-<YYYYMMDDHHIISS>
 * Lưu ý: Đây là mã đánh dấu quy trình phê duyệt hành chính của Trưởng khoa đã hoàn tất,
 * KHÔNG PHẢI chữ ký số mật mã (Không sử dụng PKI hay chứng chỉ số).
 */
class OpaqueApprovalTokenAdapter implements ApprovalTokenGeneratorInterface
{
    public function generateDeanApprovalToken(int $defenseId, int $deanId): string
    {
        $entropy = bin2hex(random_bytes(4));
        $timestamp = date('YmdHis');
        return sprintf("SIG-%s-%s", strtoupper($entropy), $timestamp);
    }
}
