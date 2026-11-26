<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Application;

use SmartThesis\Modules\Academic\Domain\StudentProfile;
use SmartThesis\Modules\Academic\Domain\StudentProfileRepositoryInterface;

/**
 * GetStudentProfile — Use Case: Lấy thông tin hồ sơ học vụ sinh viên.
 */
class GetStudentProfile
{
    private StudentProfileRepositoryInterface $repository;

    public function __construct(StudentProfileRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(int $userId): ?StudentProfile
    {
        return $this->repository->findByUserId($userId);
    }
}
