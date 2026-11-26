<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Infrastructure;

use SmartThesis\Modules\Registration\Domain\RegistrationTransactionInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlRegistrationTransaction implements RegistrationTransactionInterface
{
    public function __construct(private readonly DatabaseConnection $db) {}
    public function beginTransaction(): void { $this->db->beginTransaction(); }
    public function commit(): void { $this->db->commit(); }
    public function rollBack(): void { if ($this->db->inTransaction()) { $this->db->rollBack(); } }
}
