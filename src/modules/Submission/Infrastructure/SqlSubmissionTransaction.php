<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Infrastructure;
use SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
final class SqlSubmissionTransaction implements SubmissionTransactionInterface
{
    private bool $owned = false;
    public function __construct(private DatabaseConnection $db) {}
    public function beginTransaction(): bool {
        if ($this->db->inTransaction()) throw new \RuntimeException('Nested Submission workflow is unsupported.');
        return $this->owned = $this->db->beginTransaction();
    }
    public function commit(): bool { if (!$this->owned) return false; $result=$this->db->commit(); $this->owned=false; return $result; }
    public function rollBack(): bool { if (!$this->owned) return false; $result=$this->db->rollBack(); $this->owned=false; return $result; }
    public function lockRegistration(int $id): void {
        if (!$this->db->inTransaction()) throw new \RuntimeException('Transaction required.');
        $row=$this->db->fetchOne("SELECT id FROM registrations WHERE id=? FOR UPDATE",[$id]);
        if (!$row) throw new \DomainException('Registration missing.');
    }
}
