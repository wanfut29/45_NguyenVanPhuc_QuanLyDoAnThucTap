<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Registration\Application;
use SmartThesis\Modules\Registration\Domain\ProjectStartRepositoryInterface;
use SmartThesis\Shared\Domain\Result;

/** Compatibility for the existing shared feedback field, owned by Registration. */
final class RecordGuidanceFeedback
{
    public function __construct(private ProjectStartRepositoryInterface $repository) {}
    public function execute(int $id, int $actorId, ?string $reason, bool $isAdminOrDean = false): Result
    {
        try {
            $reg = $this->repository->lockProjectRegistration($id);
            $studentClear = $reg && $reason === null && $reg->getStudentId() === $actorId;
            if ($actorId <= 0 || !$reg || !$reg->isApproved() ||
                (!$isAdminOrDean && !$studentClear && $reg->getLecturerId() !== $actorId)) {
                return Result::failure('Không có quyền cập nhật phản hồi hướng dẫn.');
            }
            $this->repository->recordGuidanceFeedback($id, $reason);
            return Result::success();
        } catch (\Throwable $e) {
            return Result::failure('Không thể lưu phản hồi hướng dẫn: ' . $e->getMessage());
        }
    }
}
