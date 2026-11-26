<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Application;

use SmartThesis\Modules\Academic\Domain\AcademicSettings;
use SmartThesis\Modules\Academic\Domain\AcademicSettingsRepositoryInterface;

/**
 * GetAcademicSettings — Use Case: Lấy toàn bộ các cấu hình và ngưỡng học vụ hệ thống.
 */
class GetAcademicSettings
{
    private AcademicSettingsRepositoryInterface $repository;

    public function __construct(AcademicSettingsRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function execute(): AcademicSettings
    {
        return $this->repository->getSettings();
    }
}
