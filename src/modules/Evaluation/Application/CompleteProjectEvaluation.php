<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\DefenseCouncilGatewayInterface;
use SmartThesis\Modules\Evaluation\Domain\EvaluationTransactionInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeActorGatewayInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeAppealRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\GradeRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\PostDefenseRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\PostDefenseStatus;
use SmartThesis\Modules\Evaluation\Domain\RegistrationCompletionGatewayInterface;
use SmartThesis\Modules\Evaluation\Domain\PostFinalizationTrustPortInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * CompleteProjectEvaluation — Điều phối quy trình xét hoàn tất đề tài (MED-02, MED-03).
 */
class CompleteProjectEvaluation
{
    private GradeRepositoryInterface $gradeRepo;
    private PostDefenseRepositoryInterface $postDefenseRepo;
    private GradeAppealRepositoryInterface $appealRepo;
    private EvaluationTransactionInterface $tx;

    public function __construct(
        GradeRepositoryInterface $gradeRepo,
        PostDefenseRepositoryInterface $postDefenseRepo,
        GradeAppealRepositoryInterface $appealRepo,
        EvaluationTransactionInterface $tx,
        private readonly DefenseCouncilGatewayInterface $defenseCouncilGateway,
        private readonly RegistrationCompletionGatewayInterface $registrationCompletionGateway,
        private readonly ?PostFinalizationTrustPortInterface $postFinalizationTrust = null,
        private readonly ?GradeActorGatewayInterface $actorGateway = null
    ) {
        $this->gradeRepo = $gradeRepo;
        $this->postDefenseRepo = $postDefenseRepo;
        $this->appealRepo = $appealRepo;
        $this->tx = $tx;
    }

    public function execute(
        int $registrationId,
        int $actorId,
        array $actorRoles
    ): Result {
        if ($registrationId <= 0 || $actorId <= 0) {
            return Result::failure('Dữ liệu yêu cầu không hợp lệ.');
        }

        $allowedRoles = ['admin', 'dean', 'secretary', 'academic_staff'];
        $isAuthorized = false;
        foreach ($allowedRoles as $allowedRole) {
            if (in_array($allowedRole, $actorRoles, true)) {
                $isAuthorized = true;
                break;
            }
        }
        if ($isAuthorized && $this->actorGateway !== null) {
            $activeRole = $this->actorGateway->getActiveRole($actorId);
            $isAuthorized = $activeRole !== null
                && in_array($activeRole, $allowedRoles, true)
                && in_array($activeRole, $actorRoles, true);
        }

        if (!$isAuthorized) {
            return Result::failure('Bạn không có quyền hoàn tất đề tài.');
        }

        $this->tx->beginTransaction();
        try {
            // 1. Kiểm tra trạng thái điểm (Grade)
            $grade = $this->gradeRepo->findByRegistrationId($registrationId);
            if (!$grade) {
                $this->tx->rollBack();
                return Result::failure('Không tìm thấy điểm số của đề tài.');
            }
            if (!$grade->getGradingStatus()->isFinalized()) {
                $this->tx->rollBack();
                return Result::failure('Chỉ có thể hoàn tất đề tài khi điểm đã được chốt sổ (finalized).');
            }

            // 2. Kiểm tra khiếu nại (Appeals)
            $pendingAppeals = $this->appealRepo->findPendingByRegistrationId($registrationId);
            if (!empty($pendingAppeals)) {
                $this->tx->rollBack();
                return Result::failure('Không thể hoàn tất đề tài vì đang có đơn khiếu nại chờ xử lý.');
            }

            // 3. Kiểm tra tiền đề bảo vệ (Defense prerequisite)
            $meta = $this->gradeRepo->getRegistrationEvaluationMetadata($registrationId);
            $defense = $this->defenseCouncilGateway->getDefenseSessionByRegistration($registrationId);
            if ($defense && ($defense['status'] ?? '') === 'cancelled') {
                $this->tx->rollBack();
                return Result::failure('Phiên bảo vệ của đề tài đã bị hủy.');
            }
            if ($defense && ($meta['topic_type'] ?? '') === 'thesis' && ($defense['dean_approval_status'] ?? '') !== 'approved') {
                $this->tx->rollBack();
                return Result::failure('Lịch bảo vệ của đề tài chưa được Trưởng khoa phê duyệt.');
            }

            // 4. Kiểm tra hậu bảo vệ (Post-Defense: verified OR not_required)
            $revision = $this->postDefenseRepo->findByRegistrationId($registrationId);
            $postDefenseStatus = $revision ? $revision->getStatus()->getValue() : PostDefenseStatus::NOT_REQUIRED;
            if ($postDefenseStatus !== PostDefenseStatus::VERIFIED && $postDefenseStatus !== PostDefenseStatus::NOT_REQUIRED) {
                $this->tx->rollBack();
                return Result::failure('Đề tài chưa hoàn thành yêu cầu sửa chữa hậu bảo vệ.');
            }

            // 5. Kích hoạt hoàn tất qua RegistrationCompletionGateway (Registration validates lifecycle)
            $completed = $this->registrationCompletionGateway->completeRegistration($registrationId);
            if (!$completed) {
                $this->tx->rollBack();
                return Result::failure('Đề tài hiện đang ở trạng thái không hợp lệ để hoàn tất (có thể đã bị hủy, bị từ chối, hoặc đã hoàn tất).');
            }

            $this->tx->commit();
            
            $trustIssuance = ['success'=>false,'status'=>'NOT_CONFIGURED'];
            // 6. [TR02I] Trigger Timestamp & Credential issuance (Fail-open: does not rollback Core)
            try {
                if (!$this->tx->inTransaction()) {
                    if ($this->postFinalizationTrust !== null) {
                        $trustIssuance = $this->postFinalizationTrust->finalize($registrationId);
                    }
                }
            } catch (\Throwable $e) {
                $trustIssuance = ['success'=>false,'status'=>'TRUST_UNAVAILABLE'];
                // Core is already committed; this diagnostic never changes the academic decision.
            }

            return Result::success([
                'registration_id' => $registrationId,
                'message' => 'Đã xét duyệt và hoàn tất đề tài thành công.',
                'trust_issuance' => $trustIssuance
            ]);
        } catch (\Throwable $e) {
            $this->tx->rollBack();
            return Result::failure('Lỗi hệ thống khi hoàn tất đề tài: ' . $e->getMessage());
        }
    }
}
