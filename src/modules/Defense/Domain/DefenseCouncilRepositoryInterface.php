<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * DefenseCouncilRepositoryInterface — Hợp đồng truy xuất và lưu trữ Hội đồng đợt (defense_councils).
 */
interface DefenseCouncilRepositoryInterface
{
    public function findCouncilById(int $id): ?DefenseCouncil;

    public function saveCouncil(DefenseCouncil $council): int;

    public function findActiveCouncils(): array;
}
