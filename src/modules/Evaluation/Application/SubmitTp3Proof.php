<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\Tp3RepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * SubmitTp3Proof — Gửi minh chứng thành tích khoa học / tiến độ (TP3) (MED-06).
 */
class SubmitTp3Proof
{
    private Tp3RepositoryInterface $tp3Repo;
    private EvaluationTransactionInterface $tx;

    public function __construct(
        Tp3RepositoryInterface $tp3Repo,
        EvaluationTransactionInterface $tx
    ) {
        $this->tp3Repo = $tp3Repo;
        $this->tx = $tx;
    }

    public function execute(
        int $registrationId,
        int $actorStudentId,
        string $filePath,
        string $type = 'traditional'
    ): Result {
        if ($registrationId <= 0 || $actorStudentId <= 0 || empty($filePath)) {
            return Result::failure('Dữ liệu yêu cầu không hợp lệ.');
        }

        if (!in_array($type, ['traditional', 'b2b'], true)) {
            return Result::failure('Loại hình đăng ký không hợp lệ.');
        }

        $this->tx->beginTransaction();
        try {
            if (method_exists($this->tp3Repo, 'activeRole')) {
                $dbRole = $this->tp3Repo->activeRole($actorStudentId);
                if ($dbRole !== 'student') {
                    $this->tx->rollBack();
                    return Result::failure('Tài khoản sinh viên không hợp lệ hoặc không còn hiệu lực.');
                }
            }

            $meta = $this->tp3Repo->getTp3Metadata($registrationId, $type);
            if (!$meta) {
                $this->tx->rollBack();
                return Result::failure('Không tìm thấy thông tin đăng ký.');
            }

            if ((int)$meta['student_id'] !== $actorStudentId) {
                $this->tx->rollBack();
                return Result::failure('Bạn không có quyền cập nhật minh chứng cho đề tài này.');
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
                return Result::failure('Hồ sơ đã hoàn tất, khóa sổ hoặc chấm dứt; không thể nộp hoặc cập nhật minh chứng TP3.');
            }

            if (strtolower((string)($meta['tp3_status'] ?? '')) === 'approved') {
                $this->tx->rollBack();
                return Result::failure('Minh chứng TP3 đã được phê duyệt; không thể ghi đè.');
            }

            // Ghi nhận URL và đặt trạng thái về pending trên repository chuyên biệt (MED-06)
            $this->tp3Repo->updateTp3Status($registrationId, 'pending', $filePath, $type);

            $this->tx->commit();

            return Result::success([
                'registration_id' => $registrationId,
                'message' => 'Đã nộp minh chứng thành tích khoa học thành công.'
            ]);
        } catch (\Throwable $e) {
            $this->tx->rollBack();
            return Result::failure('Không thể lưu minh chứng: ' . $e->getMessage());
        }
    }
}
