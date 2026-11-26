<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use SmartThesis\Modules\Registration\Domain\SupervisorTransferRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

final class TransferRegistrationSupervisor
{
    public function __construct(private SupervisorTransferRepositoryInterface $repository) {}

    public function execute(int $registrationId, int $newLecturerId, int $actorId = 0, bool $forceQuota = false): Result
    {
        if ($registrationId <= 0 || $newLecturerId <= 0) {
            return Result::failure('Mã đăng ký và giảng viên đích phải hợp lệ.');
        }
        try {
            if (!$this->repository->begin()) {
                return Result::failure('Không thể bắt đầu giao dịch điều chuyển.');
            }
            if (method_exists($this->repository, 'isActiveLecturer') && !$this->repository->isActiveLecturer($newLecturerId)) {
                throw new \DomainException('Giảng viên đích không tồn tại hoặc đã bị ngừng kích hoạt.');
            }
            if (!$forceQuota && !$this->repository->canAccept($newLecturerId)) {
                throw new \DomainException('Giảng viên đích đã đạt giới hạn chỉ tiêu hướng dẫn.');
            }
            $registration = $this->repository->lockRegistration($registrationId);
            if ($registration === null) {
                throw new \DomainException('Không tìm thấy bản ghi khóa luận/thực tập.');
            }
            $oldLecturerId = $registration->getLecturerId();
            $newTopicId = $this->repository->cloneTopicForLecturer($registration->getTopicId(), $newLecturerId);
            $registration->transferSupervisor($newTopicId, $newLecturerId);
            $this->repository->save($registration);
            $this->repository->recordAudit($actorId, $registrationId, $oldLecturerId, $newLecturerId, $forceQuota);
            if (!$this->repository->commit()) {
                throw new \RuntimeException('Không thể hoàn tất giao dịch điều chuyển.');
            }
            return Result::success(['registration_id' => $registrationId, 'topic_id' => $newTopicId, 'lecturer_id' => $newLecturerId]);
        } catch (\Throwable $e) {
            if ($this->repository->inTransaction()) {
                $this->repository->rollBack();
            }
            return Result::failure($e->getMessage());
        }
    }
}
