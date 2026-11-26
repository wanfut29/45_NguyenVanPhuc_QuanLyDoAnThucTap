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
 * VerifyPostDefenseRevision — Thẩm định bản chỉnh sửa hậu bảo vệ và hoàn tất đề tài (INV-EVA-05).
 */
class VerifyPostDefenseRevision
{
    private PostDefenseRepositoryInterface $postDefenseRepo;
    private GradeRepositoryInterface $gradeRepo;
    private GradeAppealRepositoryInterface $appealRepo;
    private EvaluationTransactionInterface $tx;

    public function __construct(
        PostDefenseRepositoryInterface $postDefenseRepo,
        GradeRepositoryInterface $gradeRepo,
        GradeAppealRepositoryInterface $appealRepo,
        EvaluationTransactionInterface $tx,
        private readonly DefenseCouncilGatewayInterface $defenseCouncilGateway,
        private readonly RegistrationCompletionGatewayInterface $registrationCompletionGateway,
        private readonly ?PostFinalizationTrustPortInterface $postFinalizationTrust = null,
        private readonly ?GradeActorGatewayInterface $actorGateway = null
    ) {
        $this->postDefenseRepo = $postDefenseRepo;
        $this->gradeRepo = $gradeRepo;
        $this->appealRepo = $appealRepo;
        $this->tx = $tx;
    }

    public function execute(
        int $registrationId,
        int $actorId,
        array $actorRoles,
        ?string $targetStatus = null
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
            return Result::failure('Bạn không có quyền thẩm định hồ sơ hậu bảo vệ.');
        }

        $this->tx->beginTransaction();
        try {
            $revision = $this->postDefenseRepo->findByRegistrationId($registrationId);
            if (!$revision) {
                $this->tx->rollBack();
                return Result::failure('Không tìm thấy hồ sơ hậu bảo vệ.');
            }

            if ($targetStatus !== null) {
                $newStatus = new PostDefenseStatus($targetStatus);
                if ($revision->isVerified() && $newStatus->isSubmitted()) {
                    $meta = $this->gradeRepo->getRegistrationEvaluationMetadata($registrationId);
                    if ($meta && ($meta['status'] ?? '') === 'completed') {
                        $this->tx->rollBack();
                        return Result::failure('Không thể chuyển ngược trạng thái hậu bảo vệ của hồ sơ đã hoàn tất.');
                    }
                }
                $this->postDefenseRepo->updateStatus($registrationId, $newStatus);
                $statusVal = $newStatus->getValue();
            } else {
                $revision->verify();
                $this->postDefenseRepo->save($revision);
                $statusVal = PostDefenseStatus::VERIFIED;
            }

            // Nếu đã thẩm định đạt (verified) -> kích hoạt xét duyệt hoàn tất đề tài (INV-EVA-05)
            if ($statusVal === PostDefenseStatus::VERIFIED) {
                $completer = new CompleteProjectEvaluation(
                    $this->gradeRepo,
                    $this->postDefenseRepo,
                    $this->appealRepo,
                    $this->tx,
                    $this->defenseCouncilGateway,
                    $this->registrationCompletionGateway,
                    null,
                    $this->actorGateway
                );
                $completeResult = $completer->execute($registrationId, $actorId, $actorRoles);
                if (!$completeResult->isSuccess()) {
                    $this->tx->rollBack();
                    return $completeResult; // Return the specific failure reason
                }
            }

            $this->tx->commit();
            // Nested completion receives no Trust hook; invoke only after this workflow commits.
            if ($statusVal === PostDefenseStatus::VERIFIED && !$this->tx->inTransaction()) {
                try {
                    $this->postFinalizationTrust?->finalize($registrationId);
                } catch (\Throwable $error) {
                    // Provenance failure cannot invalidate the already committed academic fact.
                }
            }

            return Result::success([
                'registration_id' => $registrationId,
                'status' => $statusVal,
                'message' => 'Đã thẩm định thành công bản chỉnh sửa hậu bảo vệ.'
            ]);
        } catch (\Throwable $e) {
            $this->tx->rollBack();
            return Result::failure('Lỗi hệ thống khi thẩm định hồ sơ hậu bảo vệ: ' . $e->getMessage());
        }
    }
}
