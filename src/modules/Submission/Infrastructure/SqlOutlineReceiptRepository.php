<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Infrastructure;
use SmartThesis\Modules\Submission\Domain\OutlineReceiptRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlOutlineReceiptRepository extends SqlSubmissionRepository implements OutlineReceiptRepositoryInterface
{
    public function __construct(private DatabaseConnection $connection)
    { parent::__construct($connection); }
    private function lockName(string $hash): string
    {
        if (!preg_match('/^[a-f0-9]{64}$/D',$hash)) throw new \DomainException('INVALID_CONTENT_HASH');
        return 'st:outline:v1:'.substr($hash,0,48);
    }
    public function acquireContentLock(string $hash): void
    {
        $r=$this->connection->fetchOne('SELECT GET_LOCK(?,10) AS acquired',[$this->lockName($hash)]);
        if ((int)($r['acquired']??0)!==1) throw new \DomainException('CONTENT_LOCK_TIMEOUT');
    }
    public function releaseContentLock(string $hash): void
    {
        $r=$this->connection->fetchOne('SELECT RELEASE_LOCK(?) AS released',[$this->lockName($hash)]);
        if ((int)($r['released']??0)!==1) throw new \RuntimeException('CONTENT_LOCK_RELEASE_FAILED');
    }
    public function findRegistrationByOutlineHash(string $hash,int $excludeRegId): ?array
    {
        // Current/locking read under the named hash lock; never a stale RR snapshot.
        $suffix=$this->connection->inTransaction()?' FOR UPDATE':'';
        return $this->connection->fetchOne('SELECT id,student_id FROM registrations WHERE outline_content_hash=? AND id<>? ORDER BY id LIMIT 1'.$suffix,[$hash,$excludeRegId]);
    }
    public function version(int $registrationId): string
    {
        $r=$this->connection->fetchOne('SELECT id,student_id,topic_id,lecturer_id,round_id,status,outline_file,outline_content_hash,outline_status FROM registrations WHERE id=?',[$registrationId]);
        if (!$r) throw new \DomainException('OBJECT_SCOPE_DENIED');
        return \SmartThesis\Modules\Submission\Domain\OutlineReceiptVersion::fields($r);
    }
    public function receipt(int $registrationId): ?array
    {
        $row=$this->connection->fetchOne('SELECT plagiarism_report FROM registrations WHERE id=?',[$registrationId]);
        $v=json_decode((string)($row['plagiarism_report']??''),true);
        return is_array($v) && ($v['format']??'')==='OUTLINE_RECEIPT_V1' && is_array($v['receipt']??null)?$v['receipt']:null;
    }
    public function recordPendingOutlineCheck(int $registrationId,string $report): void
    {
        $old=$this->receipt($registrationId);
        parent::recordPendingOutlineCheck($registrationId,$report);
        if ($old!==null) $this->writeEnvelope($registrationId,$report,$old);
    }
    private function writeEnvelope(int $registrationId,string $report,array $receipt): void
    {
        $json=json_encode(['format'=>'OUTLINE_RECEIPT_V1','message'=>$report,'receipt'=>$receipt],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        $this->connection->execute('UPDATE registrations SET plagiarism_report=? WHERE id=?',[$json,$registrationId]);
    }
    public function saveReceipt(int $registrationId,array $receipt,int $actorId,string $address): void
    {
        if (!$this->connection->inTransaction()) throw new \RuntimeException('RECEIPT_TRANSACTION_REQUIRED');
        if (!filter_var($address,FILTER_VALIDATE_IP)) throw new \DomainException('AUDIT_CONTEXT_REQUIRED');
        $r=$this->connection->fetchOne('SELECT plagiarism_report FROM registrations WHERE id=?',[$registrationId]);
        $v=json_decode((string)($r['plagiarism_report']??''),true);
        $message=is_array($v)&&($v['format']??'')==='OUTLINE_RECEIPT_V1'?(string)$v['message']:(string)($r['plagiarism_report']??'');
        $this->writeEnvelope($registrationId,$message,$receipt);
        // Deliberately not the legacy best-effort AuditService: errors must roll back receipt.
        try {
            $this->connection->execute("INSERT INTO audit_logs(user_id,action,entity_type,entity_id,new_value,ip_address) VALUES(?,'SUBMIT_OUTLINE','registrations',?,?,?)",
                [$actorId,$registrationId,json_encode($receipt,JSON_THROW_ON_ERROR),$address]);
        } catch (\PDOException $e) {
            if ($e->getCode()==='40001') throw new \DomainException('VERSION_CONFLICT',0,$e);
            throw new \DomainException('AUDIT_WRITE_FAILED',0,$e);
        }
    }
    public function isPointerReferenced(string $pointer): bool
    {
        return $this->connection->fetchOne('SELECT id FROM registrations WHERE outline_file=? LIMIT 1',[$pointer])!==null;
    }
    public function cleanupFailed(int $registrationId,int $actorId,string $pointer,string $address): void
    {
        $this->connection->execute("INSERT INTO audit_logs(user_id,action,entity_type,entity_id,new_value,ip_address) VALUES(?,'OUTLINE_CLEANUP_FAILED','registrations',?,?,?)",
            [$actorId,$registrationId,json_encode(['unreferenced_pointer'=>$pointer],JSON_THROW_ON_ERROR),$address]);
    }
}
