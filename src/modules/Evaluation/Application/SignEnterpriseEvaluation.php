<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature;
use SmartThesis\Shared\Domain\Result;

final class SignEnterpriseEvaluation
{
    public function __construct(private EnterpriseEvaluationRepositoryInterface $repository) {}
    public function execute(int $internshipId, int $enterpriseId, array $scores, string $secret): Result
    {
        if ($internshipId <= 0 || $enterpriseId <= 0) return Result::failure('Thực tập và doanh nghiệp phải hợp lệ.');
        try {
            $scores = EnterpriseEvaluationSignature::normalizeScores($scores);
            if (!$this->repository->begin()) return Result::failure('Không thể bắt đầu giao dịch đánh giá.');
            $internship = $this->repository->lockInternship($internshipId);
            if ($internship === null || (int)$internship['enterprise_id'] !== $enterpriseId) throw new \DomainException('Doanh nghiệp không sở hữu hồ sơ thực tập này.');
            if ((bool)($internship['is_locked'] ?? false)) throw new \DomainException('Bản ghi thực tập đã được ký và khóa.');
            $total = EnterpriseEvaluationSignature::total($scores);
            $signedAt = date('Y-m-d H:i:s');
            $signature = EnterpriseEvaluationSignature::sign((string)$internship['student_code'], $total, $signedAt, $secret, $scores);
            $this->repository->saveEvaluation($internshipId, $scores, $total);
            $this->repository->lockWithSignature($internshipId, $signature, $signedAt, $total);
            if (!$this->repository->commit()) throw new \RuntimeException('Không thể hoàn tất giao dịch đánh giá.');
            return Result::success(['signature' => $signature, 'total_score' => $total, 'signed_at' => $signedAt]);
        } catch (\Throwable $e) {
            if ($this->repository->inTransaction()) $this->repository->rollBack();
            return Result::failure($e->getMessage());
        }
    }
}
