<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\DisciplinaryFailureGatewayInterface;
use SmartThesis\Modules\Registration\Domain\InternshipTransitionRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

final class SuspendInternship
{
    public function __construct(
        private InternshipTransitionRepositoryInterface $repository,
        private DisciplinaryFailureGatewayInterface $discipline
    ) {}

    public function execute(int $studentId, int $actorId): Result
    {
        if ($studentId <= 0 || $actorId <= 0) {
            return Result::failure('Sinh viên và người thực thi phải hợp lệ.');
        }

        try {
            if (!$this->repository->begin()) {
                return Result::failure('Không thể bắt đầu giao dịch đình chỉ.');
            }

            if (method_exists($this->repository, 'assertActorAuthorizedForSuspension')) {
                $this->repository->assertActorAuthorizedForSuspension($studentId, $actorId);
            }

            $registrationId = $this->repository->findApprovedInternshipRegistration($studentId);
            if ($registrationId !== null) {
                $discipline = $this->discipline->apply($registrationId, $actorId, 'Bị đình chỉ thực tập do tự ý bỏ việc sau 21 ngày.');
                if ($discipline->isFailure()) {
                    if ($this->repository->inTransaction()) {
                        $this->repository->rollBack();
                    }
                    return $discipline;
                }
            }

            $affected = $this->repository->suspendOngoing($studentId);
            if (method_exists($this->repository, 'cancelInternshipRegistrationAndArtifacts')) {
                $this->repository->cancelInternshipRegistrationAndArtifacts($studentId, $registrationId);
            }

            if (!$this->repository->commit()) {
                throw new \RuntimeException('Không thể hoàn tất giao dịch đình chỉ.');
            }
            return Result::success(['suspended_count' => $affected, 'registration_id' => $registrationId]);
        } catch (\Throwable $e) {
            if ($this->repository->inTransaction()) {
                $this->repository->rollBack();
            }
            return Result::failure($e->getMessage());
        }
    }
}
