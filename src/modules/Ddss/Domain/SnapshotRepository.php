<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
interface SnapshotRepository
{
    public function read(int $actorId, int $facultyId, int $roundId, \DateTimeImmutable $asOf): Snapshot;
}
