<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Registration\Infrastructure;
use PDO;
use DomainException;
use SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority;
/** Persistence adapter for existing B2B applications, academic registrations and logbook. */
final class SqlEnterpriseInternshipWorkflow
{
    public function __construct(private readonly PDO $db) {}
    private function one(string $sql,array $args): array
    {
        $s=$this->db->prepare($sql);$s->execute($args);$row=$s->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new DomainException('RESOURCE_DENIED');return $row;
    }
    private function write(string $sql,array $args): void { $s=$this->db->prepare($sql);$s->execute($args); }
    private function transaction(callable $fn): mixed
    {
        if ($this->db->inTransaction()) throw new DomainException('TRANSACTION_ALREADY_ACTIVE');
        $this->db->beginTransaction();
        try {$result=$fn();$this->db->commit();return $result;}
        catch (\Throwable $e) {$this->db->rollBack();throw $e;}
    }
    private function actor(int $id): array
    {return $this->one("SELECT id,role FROM users WHERE id=? AND is_active=1 AND account_status='active' AND deleted_at IS NULL AND is_deleted=0 FOR UPDATE",[$id]);}
    private function assertTopicSlotAvailableForUpdate(int $topicId, ?int $excludeApplicationId = null): void
    {
        $this->one('SELECT id FROM enterprise_topics WHERE id=? FOR UPDATE', [$topicId]);
        $s = $this->db->prepare('SELECT setting_value FROM system_settings WHERE setting_key=? LIMIT 1');
        $s->execute(['ent_topic_max_slots_' . $topicId]);
        $rawSlots = $s->fetchColumn();
        $maxSlots = ($rawSlots !== false && is_numeric($rawSlots)) ? max(1, (int)$rawSlots) : 2;

        $s = $this->db->prepare("SELECT COUNT(*) FROM enterprise_internships WHERE topic_id=? AND status IN ('approved','ongoing','completed') FOR UPDATE");
        $s->execute([$topicId]);
        $confirmedCount = (int)$s->fetchColumn();

        if ($excludeApplicationId !== null && $excludeApplicationId > 0) {
            $s = $this->db->prepare("SELECT COUNT(*) FROM topic_applications WHERE topic_id=? AND id<>? AND enterprise_status='approved' AND status='pending' FOR UPDATE");
            $s->execute([$topicId, $excludeApplicationId]);
        } else {
            $s = $this->db->prepare("SELECT COUNT(*) FROM topic_applications WHERE topic_id=? AND enterprise_status='approved' AND status='pending' FOR UPDATE");
            $s->execute([$topicId]);
        }
        $reservedPendingCount = (int)$s->fetchColumn();

        if (($confirmedCount + $reservedPendingCount) >= $maxSlots) {
            throw new DomainException('ENTERPRISE_TOPIC_SLOTS_FULL');
        }
    }
    public function apply(int $studentId,int $registrationId,int $enterpriseTopicId): int
    {
        return $this->transaction(function()use($studentId,$registrationId,$enterpriseTopicId){
            if ($this->actor($studentId)['role']!=='student') throw new DomainException('STUDENT_REQUIRED');
            $reg=$this->one("SELECT r.*,t.type FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE r.id=? AND r.student_id=? FOR UPDATE",[$registrationId,$studentId]);
            if ($reg['type']!=='internship' || $reg['status']!=='approved' || $reg['grading_status']==='finalized') throw new DomainException('APPROVED_ACADEMIC_INTERNSHIP_REQUIRED');
            $this->one("SELECT t.id FROM enterprise_topics t JOIN enterprises e ON e.id=t.enterprise_id WHERE t.id=? AND t.status='active' AND t.audit_status='approved' AND e.status='active' AND e.is_verified=1",[$enterpriseTopicId]);
            $s=$this->db->prepare("SELECT id FROM enterprise_internships WHERE student_id=? AND status IN ('approved','ongoing','completed') FOR UPDATE");$s->execute([$studentId]);
            if ($s->fetchColumn()) throw new DomainException('ALREADY_ASSIGNED');
            $s=$this->db->prepare("SELECT id FROM topic_applications WHERE student_id=? AND status IN ('pending','accepted') FOR UPDATE");$s->execute([$studentId]);
            if ($s->fetchColumn()) throw new DomainException('APPLICATION_ALREADY_EXISTS');
            $this->write("INSERT INTO topic_applications(student_id,topic_id,lecturer_id,status) VALUES(?,?,?,'pending')",[$studentId,$enterpriseTopicId,$reg['lecturer_id']]);
            return (int)$this->db->lastInsertId();
        });
    }
    public function rejectAcademic(int $actorId,int $applicationId): void
    {
        $this->transaction(function()use($actorId,$applicationId){
            $actor=$this->actor($actorId);
            $app=$this->one('SELECT * FROM topic_applications WHERE id=? FOR UPDATE',[$applicationId]);
            if (!in_array($actor['role'],['admin','dean','secretary'],true) && !($actor['role']==='lecturer' && (int)$app['lecturer_id']===$actorId)) throw new DomainException('ACADEMIC_CONFIRMATION_DENIED');
            if ($app['status']!=='pending') throw new DomainException('APPLICATION_NOT_PENDING');
            $this->write("UPDATE topic_applications SET mentor_status='rejected',status='rejected' WHERE id=?",[$applicationId]);
        });
    }
    public function offers(int $studentId,int $registrationId): array
    {
        $this->one("SELECT r.id FROM registrations r JOIN users u ON u.id=r.student_id JOIN topics t ON t.id=r.topic_id WHERE r.id=? AND r.student_id=? AND u.role='student' AND u.is_active=1 AND u.account_status='active' AND u.deleted_at IS NULL AND u.is_deleted=0 AND r.status='approved' AND r.grading_status<>'finalized' AND t.type='internship'",[$registrationId,$studentId]);
        $s=$this->db->query("SELECT t.id,t.title,e.name AS enterprise_name FROM enterprise_topics t JOIN enterprises e ON e.id=t.enterprise_id WHERE t.status='active' AND t.audit_status='approved' AND e.status='active' AND e.is_verified=1 ORDER BY t.id LIMIT 100");
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    public function decide(int $actorId,int $applicationId,string $decision,string $feedback=''): void
    {
        if (!in_array($decision,['approved','rejected'],true)) throw new DomainException('INVALID_DECISION');
        $this->transaction(function()use($actorId,$applicationId,$decision,$feedback){
            $context=(new SqlEnterpriseAuthority($this->db))->resolve($actorId,true);
            $app=$this->one("SELECT a.* FROM topic_applications a JOIN enterprise_topics t ON t.id=a.topic_id
                WHERE a.id=? AND t.enterprise_id=? FOR UPDATE",[$applicationId,$context->enterpriseId]);
            if ($app['status']!=='pending' || $app['enterprise_status']!=='pending') throw new DomainException('APPLICATION_NOT_PENDING');
            if ($decision==='approved') {
                $this->assertTopicSlotAvailableForUpdate((int)$app['topic_id'], $applicationId);
            }
            $this->write("UPDATE topic_applications SET enterprise_status=?,feedback=?,status=? WHERE id=?",[$decision,$feedback,$decision==='rejected'?'rejected':'pending',$applicationId]);
        });
    }
    public function confirm(int $actorId,int $applicationId,int $registrationId,string $start,string $end): int
    {
        foreach ([$start,$end] as $date) { $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);if (!$d || $d->format('Y-m-d')!==$date) throw new DomainException('INVALID_PERIOD'); }
        if ($start>$end) throw new DomainException('INVALID_PERIOD');
        return $this->transaction(function()use($actorId,$applicationId,$registrationId,$start,$end){
            $actor=$this->actor($actorId);
            $app=$this->one("SELECT a.*,t.enterprise_id,t.audit_status,t.status AS topic_status,e.status AS enterprise_state,e.is_verified AS enterprise_verified
                FROM topic_applications a JOIN enterprise_topics t ON t.id=a.topic_id JOIN enterprises e ON e.id=t.enterprise_id WHERE a.id=? FOR UPDATE",[$applicationId]);
            $reg=$this->one("SELECT r.*,t.type FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE r.id=? FOR UPDATE",[$registrationId]);
            if (!in_array($actor['role'],['admin','dean','secretary'],true)
                && !($actor['role']==='lecturer' && (int)$app['lecturer_id']===$actorId && (int)$reg['lecturer_id']===$actorId)) throw new DomainException('ACADEMIC_CONFIRMATION_DENIED');
            if ($app['status']!=='pending' || $app['enterprise_status']!=='approved' || $app['mentor_status']==='rejected'
                || $app['audit_status']!=='approved' || $app['topic_status']!=='active' || $app['enterprise_state']!=='active' || (int)$app['enterprise_verified']!==1
                || (int)$reg['student_id']!==(int)$app['student_id'] || (int)$reg['lecturer_id']!==(int)$app['lecturer_id']
                || $reg['type']!=='internship' || $reg['status']!=='approved' || $reg['grading_status']==='finalized') throw new DomainException('ASSIGNMENT_PREREQUISITES_REQUIRED');
            $this->one("SELECT id FROM users WHERE id=? AND role='student' AND is_active=1 AND account_status='active' AND deleted_at IS NULL AND is_deleted=0",[(int)$app['student_id']]);
            $this->assertTopicSlotAvailableForUpdate((int)$app['topic_id'], $applicationId);
            $this->write("INSERT INTO enterprise_internships (enterprise_id,student_id,topic_id,registration_id,application_id,start_date,end_date,status) VALUES (?,?,?,?,?,?,?,'approved')",[$app['enterprise_id'],$app['student_id'],$app['topic_id'],$registrationId,$applicationId,$start,$end]);
            $id=(int)$this->db->lastInsertId();
            $this->write("UPDATE topic_applications SET mentor_status='approved',status='accepted' WHERE id=?",[$applicationId]);
            return $id;
        });
    }
    public function start(int $studentId,int $id,string $today): void
    {
        $this->transaction(function()use($studentId,$id,$today){
            if ($this->actor($studentId)['role']!=='student') throw new DomainException('STUDENT_REQUIRED');
            $i=$this->one('SELECT * FROM enterprise_internships WHERE id=? AND student_id=? FOR UPDATE',[$id,$studentId]);
            if ($i['status']!=='approved' || !$i['start_date'] || $today<$i['start_date'] || $today>$i['end_date']) throw new DomainException('INTERNSHIP_NOT_STARTABLE');
            $this->write("UPDATE enterprise_internships SET status='ongoing' WHERE id=?",[$id]);
            if (!empty($i['registration_id'])) {
                $this->write("UPDATE registrations SET status='in_progress' WHERE id=? AND student_id=? AND status='approved'",[(int)$i['registration_id'],$studentId]);
            }
        });
    }
    public function log(int $studentId,int $id,int $week,string $paper,string $product,string $today): void
    {
        $this->transaction(function()use($studentId,$id,$week,$paper,$product,$today){
            if ($this->actor($studentId)['role']!=='student') throw new DomainException('STUDENT_REQUIRED');
            $i=$this->one('SELECT * FROM enterprise_internships WHERE id=? AND student_id=? FOR UPDATE',[$id,$studentId]);
            $start=$i['start_date'];$end=$i['end_date'];
            if (!$start || !$end || $i['status']!=='ongoing' || $i['is_locked'] || $week<1 || trim($paper)==='' || $today<$start || $today>$end
                || (new \DateTimeImmutable($start))->modify('+'.(($week-1)*7).' days')->format('Y-m-d')>$today) throw new DomainException('LOG_OUTSIDE_VALID_PERIOD');
            $s=$this->db->prepare('SELECT id FROM enterprise_weekly_reports WHERE internship_id=? AND week_number=? FOR UPDATE');$s->execute([$id,$week]);
            if ($s->fetchColumn()) throw new DomainException('LOG_WEEK_ALREADY_EXISTS');
            $this->write('INSERT INTO enterprise_weekly_reports (internship_id,week_number,report_paper,report_product) VALUES (?,?,?,?)',[$id,$week,$paper,$product]);
        });
    }
    public function feedback(int $actorId,int $reportId,string $comment): void
    {
        $this->transaction(function()use($actorId,$reportId,$comment){
            $context=(new SqlEnterpriseAuthority($this->db))->resolve($actorId,true);
            $row=$this->one('SELECT w.id,i.is_locked,i.status FROM enterprise_weekly_reports w JOIN enterprise_internships i ON i.id=w.internship_id WHERE w.id=? AND i.enterprise_id=? FOR UPDATE',[$reportId,$context->enterpriseId]);
            if ($row['status']!=='ongoing' || $row['is_locked']) throw new DomainException('LOG_FEEDBACK_LOCKED');
            $this->write('UPDATE enterprise_weekly_reports SET company_comment=? WHERE id=?',[$comment,$reportId]);
        });
    }
    public function evaluate(int $actorId,int $id,array $scores,string $comment): float
    {
        $scores=\SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature::normalizeScores($scores);
        return $this->transaction(function()use($actorId,$id,$scores,$comment){
            $context=(new SqlEnterpriseAuthority($this->db))->resolve($actorId,true);
            $i=$this->one('SELECT i.*,u.username AS student_code,r.final_submission_status,r.grading_status AS academic_grading FROM enterprise_internships i JOIN users u ON u.id=i.student_id LEFT JOIN registrations r ON r.id=i.registration_id WHERE i.id=? AND i.enterprise_id=? FOR UPDATE',[$id,$context->enterpriseId]);
            if ($i['status']!=='ongoing' || !empty($i['is_locked'])) throw new DomainException('EVALUATION_STAGE_REQUIRED');
            if ($i['registration_id']!==null) {
                if ($i['academic_grading']==='finalized' || !in_array($i['final_submission_status'],['submitted','approved'],true)) {
                    throw new DomainException('EVALUATION_STAGE_REQUIRED');
                }
            }
            $this->one('SELECT id FROM submissions WHERE internship_id=? LIMIT 1',[$id]);
            $s=$this->db->prepare('SELECT id FROM enterprise_evaluations WHERE internship_id=? FOR UPDATE');$s->execute([$id]);
            if ($s->fetchColumn()) throw new DomainException('EVALUATION_ALREADY_EXISTS');
            $total=\SmartThesis\Modules\Evaluation\Domain\OfficialGradingPolicyQd369::convertEnterpriseBm26b($scores);
            $signedAt=date('Y-m-d H:i:s');
            $secret=(defined('SECRET_SALT') && is_string(SECRET_SALT) && SECRET_SALT!=='')
                ? SECRET_SALT
                : ((string)getenv('SECRET_SALT') ?: 'ST_EVAL_RECEIPT_HMAC_FALLBACK');
            $studentCode=(string)($i['student_code'] ?? ('STU_'.$i['student_id']));
            $receiptHash=\SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature::sign($studentCode,$total,$signedAt,$secret);
            $hmacSig=hash_hmac('sha256',$studentCode.'|'.number_format($total,2,'.','').'|'.$signedAt,$secret);
            $signatureEnvelope=json_encode(['alg'=>'HMAC-SHA256','at'=>$signedAt,'sig'=>$hmacSig],JSON_UNESCAPED_SLASHES);
            $cols=implode(',',array_map(fn($n)=>'criteria_'.$n,range(1,13)));
            $this->write('INSERT INTO enterprise_evaluations (internship_id,score_json,'.$cols.',total_score,comment) VALUES ('.implode(',',array_fill(0,17,'?')).')',[$id,json_encode($scores),...array_values($scores),$total,$comment]);
            $this->write("UPDATE enterprise_internships SET status='ongoing',score=?,comment=?,signed_at=?,digital_signature=?,digital_signature_hash=?,is_locked=1 WHERE id=?",[$total,$comment,$signedAt,$signatureEnvelope,$receiptHash,$id]);
            // Administrative HMAC receipt, not Ed25519 PKI and not an academic grade.
            return $total;
        });
    }
    public function syncCompletion(int $actorId,int $id): void
    {
        $this->transaction(function()use($actorId,$id){
            if (!in_array($this->actor($actorId)['role'],['admin','dean','secretary'],true)) throw new DomainException('ACADEMIC_AUTHORITY_REQUIRED');
            $i=$this->one('SELECT i.*,r.status AS academic_status,r.grading_status AS academic_grading,g.final_score FROM enterprise_internships i JOIN registrations r ON r.id=i.registration_id JOIN grades g ON g.registration_id=r.id WHERE i.id=? FOR UPDATE',[$id]);
            if ($i['academic_status']!=='completed' || $i['academic_grading']!=='finalized' || $i['final_score']===null || (float)$i['final_score']<5 || !$i['is_locked']) throw new DomainException('FINALIZED_ACADEMIC_COMPLETION_REQUIRED');
            $this->one('SELECT id FROM enterprise_evaluations WHERE internship_id=?',[$id]);
            $this->write("UPDATE enterprise_internships SET status='completed',grading_status='finalized' WHERE id=?",[$id]);
        });
    }
}
