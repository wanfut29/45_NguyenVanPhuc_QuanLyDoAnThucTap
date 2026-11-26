<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

interface RegistrationTransactionInterface
{
    public function beginTransaction(): void;
    public function commit(): void;
    public function rollBack(): void;
}
