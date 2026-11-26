<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\Tp3RepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ReviewTp3Proof — Xét duyệt minh chứng thành tích khoa học / tiến độ (TP3).
 *
 * Lưu ý bất biến: Thao tác này chỉ phê duyệt hoặc từ chối hồ sơ minh chứng TP3;
 * không tự động tính lại hay mở khóa điểm tổng kết đang khóa POLICY_PENDING.
 */
final class ReviewTp3Proof
{
    public function __construct(
        private readonly Tp3RepositoryInterface $tp3Repo,
        private readonly EvaluationTransactionInterface $tx
    ) {}

    /**
     * @param array<int, string> $actorRoles
     */
    public function execute(
        int $registrationId,
        int $actorId,
        array $actorRoles,
        string $decision,
        string $type = 'traditional'
    ): Result {
        if ($registrationId <= 0 || $actorId <= 0) {
            return Result::failure('Mã hồ sơ hoặc tác nhân không hợp lệ.');
        }

        if (!in_array($decision, ['approved', 'rejected'], true)) {
            return Result::failure('Quyết định duyệt minh chứng không hợp lệ.');
        }

        if (!in_array($type, ['traditional', 'b2b'], true)) {
            return Result::failure('Loại hình đăng ký không hợp lệ.');
        }

        $isSupervisorRole = in_array('lecturer', $actorRoles, true);
        $isAcademicStaffRole = count(array_intersect($actorRoles, ['secretary', 'admin', 'dean'])) > 0;
        if (!$isSupervisorRole && !$isAcademicStaffRole) {
            return Result::failure('Vai trò hiện tại không có quyền xét duyệt minh chứng TP3.');
        }

        $this->tx->beginTransaction();
        try {
            if (method_exists($this->tp3Repo, 'activeRole')) {
                $dbRole = $this->tp3Repo->activeRole($actorId);
                if ($dbRole === null || !in_array($dbRole, $actorRoles, true) || !in_array($dbRole, ['lecturer', 'secretary', 'admin', 'dean'], true)) {
                    $this->tx->rollBack();
                    return Result::failure('Tài khoản tác nhân không còn hiệu lực hoặc không khớp vai trò hệ thống.');
                }
                $isAcademicStaffRole = in_array($dbRole, ['secretary', 'admin', 'dean'], true);
            }

            $meta = $this->tp3Repo->getTp3Metadata($registrationId, $type);
            if (!$meta) {
                $this->tx->rollBack();
                return Result::failure('Không tìm thấy thông tin hồ sơ cần xét duyệt TP3.');
            }

            $status = strtolower((string)($meta['status'] ?? ''));
            $gradingStatus = strtolower((string)($meta['grading_status'] ?? ''));
            $regStatus = strtolower((string)($meta['registration_status'] ?? ''));
            $regGradingStatus = strtolower((string)($meta['registration_grading_status'] ?? ''));
            if (
                !empty($meta['is_locked'])
                || $gradingStatus === 'finalized'
                || $regGradingStatus === 'finalized'
                || in_array($status, ['completed', 'cancelled', 'rejected', 'revoked', 'suspended'], true)
                || ($regStatus !== '' && in_array($regStatus, ['completed', 'cancelled', 'rejected'], true))
            ) {
                $this->tx->rollBack();
                return Result::failure('Hồ sơ đã hoàn tất, khóa sổ hoặc chấm dứt; không thể xét duyệt minh chứng TP3.');
            }

            if (!$isAcademicStaffRole && (int)($meta['lecturer_id'] ?? 0) !== $actorId) {
                $this->tx->rollBack();
                return Result::failure('Bạn chỉ có quyền duyệt minh chứng cho sinh viên do mình hướng dẫn.');
            }

            $proofUrl = trim((string)($meta['tp3_proof_url'] ?? ''));
            if ($proofUrl === '') {
                $this->tx->rollBack();
                return Result::failure('Sinh viên chưa nộp minh chứng TP3.');
            }

            $this->tp3Repo->updateTp3Status($registrationId, $decision, $proofUrl, $type);
            $this->tx->commit();

            return Result::success([
                'registration_id' => $registrationId,
                'tp3_status' => $decision,
                'message' => $decision === 'approved'
                    ? 'Đã xác nhận minh chứng TP3 hợp lệ (chưa tác động điểm chính thức).'
                    : 'Đã từ chối minh chứng TP3.',
            ]);
        } catch (\Throwable $e) {
            if ($this->tx->inTransaction()) {
                $this->tx->rollBack();
            }
            return Result::failure('Không thể cập nhật trạng thái minh chứng TP3.');
        }
    }
}
