<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * DigitalSignatureServiceInterface — Hợp đồng dịch vụ tạo token phê duyệt của Trưởng khoa (kế thừa từ phiên bản cũ).
 *
 * @deprecated Sử dụng ApprovalTokenGeneratorInterface. Token phát sinh là Type D Opaque Pseudorandom Approval Token,
 * không phải chữ ký số mật mã PKI. Giữ lại giao diện này để tương thích ngược với các caller cũ.
 */
interface DigitalSignatureServiceInterface extends ApprovalTokenGeneratorInterface
{
    /**
     * @deprecated Thay bằng generateDeanApprovalToken().
     */
    public function generateDeanSignatureToken(int $defenseId, int $deanId): string;
}
