<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Registration\Domain;
interface ProjectStartRepositoryInterface
{
    public function lockProjectRegistration(int $id): ?Registration;
    public function recordProjectStart(int $id): void;
    public function recordGuidanceFeedback(int $id, ?string $reason): void;
}
