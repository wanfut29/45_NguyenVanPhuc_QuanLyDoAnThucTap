<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;
interface UnifiedGradingRepository
{
    public function transaction(callable $operation): mixed;
    /** Resolve active account, assignment and scope; lock authority rows when writing. */
    public function context(int $registration, int $actor, bool $lock = false): ?array;
    public function history(int $registration, int $actor): array;
    public function append(int $registration, int $actor, string $assignment, array $content): array;
    public function audit(int $registration, int $actor, string $code, array $metadata): void;
}
