<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Identity\Infrastructure;
use PDO;
use DomainException;
use SmartThesis\Modules\Identity\Domain\AuthorizedEnterpriseContext;
/** Resolves a fresh account role and exactly one active institutional binding. */
final class SqlEnterpriseAuthority
{
    public function __construct(private readonly PDO $db) {}
    public function resolve(int $accountId, bool $lock = false): AuthorizedEnterpriseContext
    {
        $stmt = $this->db->prepare("SELECT m.id,m.enterprise_id,m.membership_role,e.status AS enterprise_status,e.is_verified FROM users u
            JOIN enterprise_memberships m ON m.account_id=u.id
            JOIN enterprises e ON e.id=m.enterprise_id
            WHERE u.id=? AND u.role='enterprise' AND u.is_active=1 AND u.account_status='active'
            AND u.deleted_at IS NULL AND u.is_deleted=0 AND m.status='active'
            ORDER BY m.id" . ($lock ? ' FOR UPDATE' : ''));
        try { $stmt->execute([$accountId]); $rows=$stmt->fetchAll(PDO::FETCH_ASSOC); }
        catch (\PDOException $e) { throw new DomainException('ENTERPRISE_CONTEXT_UNAVAILABLE',0,$e); }
        if (count($rows)!==1 || $rows[0]['enterprise_status']!=='active' || !(bool)$rows[0]['is_verified']) throw new DomainException('ENTERPRISE_CONTEXT_DENIED');
        return new AuthorizedEnterpriseContext($accountId,(int)$rows[0]['enterprise_id'],(int)$rows[0]['id'],$rows[0]['membership_role']);
    }
    public function ownEnterprise(int $accountId,int $enterpriseId): AuthorizedEnterpriseContext
    {
        $context=$this->resolve($accountId);
        if ($context->enterpriseId!==$enterpriseId) throw new DomainException('ENTERPRISE_RESOURCE_DENIED');
        return $context;
    }
    public function ownInternship(int $accountId,int $internshipId): array
    {
        $context=$this->resolve($accountId);
        $stmt=$this->db->prepare('SELECT * FROM enterprise_internships WHERE id=? AND enterprise_id=?');
        $stmt->execute([$internshipId,$context->enterpriseId]);$row=$stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new DomainException('ENTERPRISE_RESOURCE_DENIED');
        return $row;
    }
    public function ownApplication(int $accountId,int $applicationId): array
    {
        $context=$this->resolve($accountId);
        $stmt=$this->db->prepare('SELECT a.*,t.enterprise_id FROM topic_applications a JOIN enterprise_topics t ON t.id=a.topic_id WHERE a.id=? AND t.enterprise_id=?');
        $stmt->execute([$applicationId,$context->enterpriseId]);$row=$stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new DomainException('ENTERPRISE_RESOURCE_DENIED');
        return $row;
    }
    public function dashboard(int $accountId): array
    {
        $context=$this->resolve($accountId);$id=$context->enterpriseId;
        $query=function(string $sql,array $params): array {$s=$this->db->prepare($sql);$s->execute($params);return $s->fetchAll(PDO::FETCH_ASSOC);};
        $company=$query('SELECT name,trust_score,is_verified FROM enterprises WHERE id=?',[$id])[0];
        $topics=$query('SELECT et.*,(SELECT COUNT(*) FROM topic_applications a WHERE a.topic_id=et.id) AS applicant_count FROM enterprise_topics et WHERE et.enterprise_id=? ORDER BY et.created_at DESC',[$id]);
        $pending=$query("SELECT COUNT(*) AS n FROM topic_applications a JOIN enterprise_topics t ON t.id=a.topic_id WHERE t.enterprise_id=? AND a.enterprise_status='pending'",[$id])[0]['n'];
        $interns=$query("SELECT COUNT(*) AS n FROM enterprise_internships WHERE enterprise_id=? AND status='ongoing'",[$id])[0]['n'];
        $activities=$query("SELECT 'application' AS type,a.application_date AS event_date,u.full_name AS subject,t.title AS context,a.enterprise_status AS status FROM topic_applications a JOIN enterprise_topics t ON t.id=a.topic_id JOIN users u ON u.id=a.student_id WHERE t.enterprise_id=? ORDER BY a.application_date DESC LIMIT 5",[$id]);
        return ['company'=>$company,'topics'=>$topics,'activities'=>$activities,'stats'=>['total_topics'=>count($topics),'active_interns'=>(int)$interns,'pending_applications'=>(int)$pending]];
    }
    /** Existing verification capability, using fresh administrative identity; never account/company ID inference. */
    public function verifyEnterprise(int $actorId,int $enterpriseId,bool $verified): void
    {
        if ($this->db->inTransaction()) throw new DomainException('TRANSACTION_ALREADY_ACTIVE');
        $this->db->beginTransaction();
        try {
            $s=$this->db->prepare("SELECT role FROM users WHERE id=? AND is_active=1 AND account_status='active' AND deleted_at IS NULL AND is_deleted=0 FOR UPDATE");$s->execute([$actorId]);
            if(!in_array($s->fetchColumn(),['admin','dean','secretary','it_admin'],true))throw new DomainException('VERIFICATION_AUTHORITY_DENIED');
            $s=$this->db->prepare("SELECT id FROM enterprises WHERE id=? AND status='active' FOR UPDATE");$s->execute([$enterpriseId]);
            if(!$s->fetchColumn())throw new DomainException('ENTERPRISE_REQUIRED');
            $s=$this->db->prepare('UPDATE enterprises SET is_verified=? WHERE id=?');$s->execute([(int)$verified,$enterpriseId]);
            $s=$this->db->prepare("INSERT INTO audit_logs (user_id,action,entity_type,entity_id,new_value,ip_address) VALUES (?,'ENTERPRISE_VERIFY','enterprises',?,?,?)");$s->execute([$actorId,$enterpriseId,json_encode(['is_verified'=>$verified]),'LOCAL_OR_SERVER']);
            $this->db->commit();
        }catch(\Throwable $e){$this->db->rollBack();throw $e;}
    }
    /** Administrative operation: no inference or self-binding. */
    public function bind(int $actorId,int $accountId,int $enterpriseId): void
    {
        if ($this->db->inTransaction()) throw new DomainException('TRANSACTION_ALREADY_ACTIVE');
        $this->db->beginTransaction();
        try {
            $stmt=$this->db->prepare("SELECT role FROM users WHERE id=? AND is_active=1 AND account_status='active' AND deleted_at IS NULL AND is_deleted=0 FOR UPDATE");
            $stmt->execute([$actorId]);
            if (!in_array($stmt->fetchColumn(),['admin','dean','secretary'],true)) throw new DomainException('BINDING_AUTHORITY_DENIED');
            $stmt->execute([$accountId]);
            if ($stmt->fetchColumn()!=='enterprise') throw new DomainException('ENTERPRISE_ACCOUNT_REQUIRED');
            $stmt=$this->db->prepare("SELECT id FROM enterprises WHERE id=? AND status='active' FOR UPDATE");$stmt->execute([$enterpriseId]);
            if (!$stmt->fetchColumn()) throw new DomainException('ENTERPRISE_REQUIRED');
            $stmt=$this->db->prepare("SELECT enterprise_id FROM enterprise_memberships WHERE account_id=? AND status='active' FOR UPDATE");$stmt->execute([$accountId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $bound) if ((int)$bound!==$enterpriseId) throw new DomainException('AMBIGUOUS_MEMBERSHIP_DENIED');
            $stmt=$this->db->prepare("INSERT INTO enterprise_memberships (account_id,enterprise_id,created_by) VALUES (?,?,?) ON DUPLICATE KEY UPDATE status='active'");$stmt->execute([$accountId,$enterpriseId,$actorId]);
            $stmt=$this->db->prepare("INSERT INTO audit_logs (user_id,action,entity_type,entity_id,new_value,ip_address) VALUES (?,'ENTERPRISE_BIND','enterprise_memberships',?,?,?)");
            $stmt->execute([$actorId,$accountId,json_encode(['enterprise_id'=>$enterpriseId]),'LOCAL_OR_SERVER']);
            $this->db->commit();
        } catch (\Throwable $e) { $this->db->rollBack();throw $e; }
    }
}
