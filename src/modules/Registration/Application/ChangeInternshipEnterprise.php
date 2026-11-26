<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use DateTimeImmutable;
use SmartThesis\Modules\Registration\Domain\InternshipTransitionPolicy;
use SmartThesis\Modules\Registration\Domain\InternshipTransitionRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

final class ChangeInternshipEnterprise
{
    public function __construct(private InternshipTransitionRepositoryInterface $repository) {}

    public function execute(int $internshipId, int $newEnterpriseId, string $reasonType, string $comment): Result
    {
        if ($internshipId <= 0 || $newEnterpriseId <= 0 || trim($reasonType) === '') {
            return Result::failure('Dữ liệu đổi doanh nghiệp không hợp lệ.');
        }
        try {
            $normalizedReason = InternshipTransitionPolicy::normalizeReasonType($reasonType);
            if (!$this->repository->begin()) return Result::failure('Không thể bắt đầu giao dịch đổi doanh nghiệp.');
            $internship = $this->repository->lockInternship($internshipId);
            if ($internship === null) throw new \DomainException("Dữ liệu thực tập (ID: {$internshipId}) không tồn tại.");
            if (($internship['status'] ?? '') !== 'ongoing') {
                throw new \DomainException('Chỉ có thể chuyển doanh nghiệp từ đợt thực tập đang diễn ra (ongoing).');
            }
            if (!empty($internship['is_locked'])) {
                throw new \DomainException('Hồ sơ thực tập đã được doanh nghiệp đánh giá và khóa, không thể đổi doanh nghiệp.');
            }
            if (($internship['grading_status'] ?? '') === 'finalized' || ($internship['registration_grading_status'] ?? '') === 'finalized') {
                throw new \DomainException('Điểm thực tập đã chốt sổ học vụ, không thể đổi doanh nghiệp.');
            }
            if ((int)($internship['enterprise_id'] ?? 0) === $newEnterpriseId) {
                throw new \DomainException('Doanh nghiệp mới phải khác doanh nghiệp hiện tại.');
            }
            if (method_exists($this->repository, 'isEnterpriseActiveAndVerifiedForUpdate')
                && !$this->repository->isEnterpriseActiveAndVerifiedForUpdate($newEnterpriseId)) {
                throw new \DomainException('Doanh nghiệp chuyển đến chưa kích hoạt hoặc chưa được xác minh.');
            }
            $anchorDate = (string)(!empty($internship['onboarded_at'])
                ? $internship['onboarded_at']
                : (!empty($internship['start_date']) ? $internship['start_date'] : $internship['created_at']));
            InternshipTransitionPolicy::assertChangeAllowed(new DateTimeImmutable($anchorDate));
            $this->repository->revokeInternship($internshipId);
            if (method_exists($this->repository, 'cancelActiveLettersForInternship')) {
                $this->repository->cancelActiveLettersForInternship(
                    (int)$internship['student_id'],
                    (int)$internship['enterprise_id'],
                    !empty($internship['registration_id']) ? (int)$internship['registration_id'] : null,
                    !empty($internship['application_id']) ? (int)$internship['application_id'] : null
                );
            }
            $this->repository->recordExitInterview($internship, $internshipId, $normalizedReason, trim($comment));
            if (in_array($normalizedReason, ['NOT_MATCH_MAJOR', 'TOXIC_ENVIRONMENT'], true)) {
                $this->repository->reduceEnterpriseTrustScore((int)$internship['enterprise_id'], 0.5);
            }
            $newId = $this->repository->createInternship($internship, $newEnterpriseId);
            if (!$this->repository->commit()) throw new \RuntimeException('Không thể hoàn tất giao dịch đổi doanh nghiệp.');
            return Result::success(['internship_id' => $newId]);
        } catch (\Throwable $e) {
            if ($this->repository->inTransaction()) $this->repository->rollBack();
            return Result::failure($e->getMessage());
        }
    }
}
