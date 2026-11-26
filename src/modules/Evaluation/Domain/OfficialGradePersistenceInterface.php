<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

/**
 * Optional Domain persistence port for syncing approved QĐ 369 calculations to canonical grade storage.
 */
interface OfficialGradePersistenceInterface
{
    /**
     * @param array<string, mixed> $calculation
     */
    public function persistOfficialGrade(int $registration, array $calculation, string $remark, bool $finalize): void;

    public function unlockOfficialGrade(int $registration): void;
}
