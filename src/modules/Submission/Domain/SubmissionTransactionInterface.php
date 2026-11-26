<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Domain;
interface SubmissionTransactionInterface
{
    public function beginTransaction(): bool;
    public function commit(): bool;
    public function rollBack(): bool;
    public function lockRegistration(int $id): void;
}
