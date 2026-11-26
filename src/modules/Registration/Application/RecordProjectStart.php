<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Registration\Application;
use SmartThesis\Modules\Registration\Domain\ProjectStartRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/** Joins the caller's transaction; never commits another module's workflow. */
final class RecordProjectStart
{
    public function __construct(private ProjectStartRepositoryInterface $repository) {}
    public function execute(int $id, int $actorId, bool $isAdminOrDean = false): Result
    {
        try {
            $registration = $this->repository->lockProjectRegistration($id);
            if ($actorId <= 0 || !$registration || !$registration->isApproved() ||
                (!$isAdminOrDean && $registration->getLecturerId() !== $actorId)) {
                return Result::failure('Không có quyền bắt đầu thực hiện đề tài.');
            }
            $this->repository->recordProjectStart($id);
            return Result::success();
        } catch (\Throwable $e) {
            return Result::failure('Không thể ghi nhận ngày bắt đầu: ' . $e->getMessage());
        }
    }
}
