<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

/**
 * EvaluationTransactionInterface — Port quản lý giao dịch CSDL của phân hệ Evaluation.
 */
interface EvaluationTransactionInterface
{
    public function beginTransaction(): void;
    public function commit(): void;
    public function rollBack(): void;
    public function inTransaction(): bool;
}
