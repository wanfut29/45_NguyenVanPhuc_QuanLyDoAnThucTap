<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * ApprovalTokenGeneratorInterface — Hợp đồng phát sinh mã phê duyệt của Trưởng khoa (Dean Approval Token).
 *
 * Phân loại bảo mật: Type D — Opaque Pseudorandom Approval Token.
 * Lưu ý: Đây là mã xác thực trạng thái phê duyệt hành chính do ứng dụng phát sinh ngẫu nhiên,
 * KHÔNG PHẢI chữ ký số mật mã (Không dùng cơ chế khóa bất đối xứng PKI hay chứng chỉ số).
 */
interface ApprovalTokenGeneratorInterface
{
    /**
     * Phát sinh mã phê duyệt hành chính của Trưởng khoa cho phiên bảo vệ.
     */
    public function generateDeanApprovalToken(int $defenseId, int $deanId): string;
}
