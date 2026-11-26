<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Application;

use SmartThesis\Modules\Academic\Domain\AcademicRound;
use SmartThesis\Modules\Academic\Domain\AcademicRoundRepositoryInterface;

/**
 * GetCurrentRound — Use Case: Lấy thông tin đợt đăng ký làm đồ án hiện hành ('open').
 */
class GetCurrentRound
{
    private AcademicRoundRepositoryInterface $repository;

    public function __construct(AcademicRoundRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(): ?AcademicRound
    {
        return $this->repository->findCurrentOpen();
    }
}
