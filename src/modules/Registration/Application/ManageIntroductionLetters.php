<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\IntroductionLetterPolicy;
use SmartThesis\Modules\Registration\Domain\IntroductionLetterRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

final class ManageIntroductionLetters
{
    public function __construct(private IntroductionLetterRepositoryInterface $repository) {}

    public function request(int $studentId, int $enterpriseId, ?int $registrationId, ?int $topicApplicationId): Result
    {
        if ($studentId <= 0 || $enterpriseId <= 0) return Result::failure('Sinh viên và doanh nghiệp phải hợp lệ.');
        try {
            if (!$this->repository->begin()) return Result::failure('Không thể bắt đầu giao dịch cấp thư.');
            IntroductionLetterPolicy::assertRequestAllowed(
                $this->repository->findActiveForStudent($studentId, true),
                $this->repository->isStudentEligible($studentId, $registrationId, $topicApplicationId),
                $this->repository->enterpriseCapacity($enterpriseId, true),
                $this->repository->hasCompleteStudentProfile($studentId)
            );
            $id = $this->repository->createRequest($studentId, $enterpriseId, $registrationId, $topicApplicationId);
            if (!$this->repository->commit()) throw new \RuntimeException('Không thể hoàn tất giao dịch cấp thư.');
            return Result::success(['letter_id' => $id]);
        } catch (\Throwable $e) {
            if ($this->repository->inTransaction()) $this->repository->rollBack();
            return Result::failure($e->getMessage());
        }
    }

    public function issue(int $letterId, string $batch): Result
    {
        if ($letterId <= 0 || trim($batch) === '') return Result::failure('Thư và số lô phải hợp lệ.');
        return $this->transition($letterId, 'pending', 'issued', null, trim($batch), bin2hex(random_bytes(16)));
    }

    public function cancel(int $letterId, string $reason): Result
    {
        try { $reason = IntroductionLetterPolicy::assertReason($reason); }
        catch (\Throwable $e) { return Result::failure($e->getMessage()); }
        if ($letterId <= 0) return Result::failure('Mã thư không hợp lệ.');
        $detail = $this->repository->findDetail($letterId);
        try {
            IntroductionLetterPolicy::assertNotOnboarded($detail, 'hủy');
        } catch (\Throwable $e) {
            return Result::failure($e->getMessage());
        }
        foreach (['issued', 'lost', 'pending'] as $from) {
            if ($this->repository->transition($letterId, $from, 'canceled', $reason)) {
                return Result::success(['letter_id' => $letterId, 'status' => 'canceled']);
            }
        }
        return Result::failure('Thư không tồn tại hoặc không ở trạng thái cho phép.');
    }

    public function reportLost(int $letterId, string $reason): Result
    {
        try { $reason = IntroductionLetterPolicy::assertReason($reason); }
        catch (\Throwable $e) { return Result::failure($e->getMessage()); }
        if ($letterId <= 0) return Result::failure('Mã thư không hợp lệ.');
        $detail = $this->repository->findDetail($letterId);
        try {
            IntroductionLetterPolicy::assertNotOnboarded($detail, 'báo mất');
        } catch (\Throwable $e) {
            return Result::failure($e->getMessage());
        }
        return $this->transition($letterId, 'issued', 'lost', $reason);
    }

    private function transition(int $letterId, string $from, string $to, ?string $reason = null, ?string $batch = null, ?string $token = null): Result
    {
        if ($letterId <= 0) return Result::failure('Mã thư không hợp lệ.');
        $changed = $this->repository->transition($letterId, $from, $to, $reason, $batch, $token);
        return $changed ? Result::success(['letter_id' => $letterId, 'status' => $to]) : Result::failure('Thư không tồn tại hoặc không ở trạng thái cho phép.');
    }
}
