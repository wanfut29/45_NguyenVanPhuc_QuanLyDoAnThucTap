<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Academic\Infrastructure;
use PDO;
use SmartThesis\Modules\Academic\Domain\AcademicDocumentRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\AcademicDocumentPolicy;
use SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority;

final class SqlAcademicDocumentRepository implements AcademicDocumentRepositoryInterface
{
    private ?array $placementColumns = null;

    public function __construct(private readonly PDO $db) {}
    private function rows(string $sql,array $args=[]): array { $s=$this->db->prepare($sql);$s->execute($args);return $s->fetchAll(PDO::FETCH_ASSOC); }
    public function transaction(callable $operation): mixed
    {
        if($this->db->inTransaction()) throw new \LogicException('NESTED_TRANSACTION');
        $this->db->beginTransaction();
        try{$out=$operation();$this->db->commit();return $out;}catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    private function placementColumns(): array
    {
        return $this->placementColumns ??= array_column($this->rows("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'enterprise_internships'
            AND COLUMN_NAME IN ('registration_id', 'start_date', 'end_date')"), 'COLUMN_NAME');
    }

    public function enterpriseScopeOptions(int $actor): array
    {
        $enterprise = (new SqlEnterpriseAuthority($this->db))->resolve($actor);
        if (!in_array('registration_id', $this->placementColumns(), true)) {
            throw new \DomainException('ENTERPRISE_DOCUMENT_SCOPE_UNAVAILABLE');
        }

        return $this->rows("SELECT r.id, u.full_name AS student_name, u.username AS student_code, t.title AS topic_title,
                (SELECT dc.council_name FROM defenses d JOIN defense_councils dc ON dc.id = d.council_id WHERE d.registration_id = r.id AND d.deleted_at IS NULL AND d.status <> 'cancelled' ORDER BY d.id DESC LIMIT 1) AS council_name,
                COALESCE(dcnt.cnt, 0) AS doc_count
            FROM registrations r
            JOIN users u ON u.id = r.student_id
            JOIN topics t ON t.id = r.topic_id AND t.deleted_at IS NULL
            LEFT JOIN (
                SELECT CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.scope.registration_id')) AS UNSIGNED) AS reg_id,
                       COUNT(*) AS cnt
                FROM documents doc
                WHERE JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.schema')) = 'smart-thesis-academic-document/v1'
                  AND (JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.template.code')) = 'BM26A'
                      OR CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.created_by')) AS UNSIGNED) = ?)
                GROUP BY reg_id
                HAVING reg_id > 0
            ) dcnt ON dcnt.reg_id = r.id
            WHERE (SELECT COUNT(*) FROM enterprise_internships ei
                WHERE ei.registration_id = r.id AND ei.student_id = r.student_id
                AND ei.enterprise_id = ? AND ei.status IN ('ongoing','approved','completed')) = 1
            ORDER BY (COALESCE(dcnt.cnt, 0) > 0) DESC, r.id DESC LIMIT 40", [$actor, $enterprise->enterpriseId]);
    }

    public function context(int $actor,array $scope): array
    {
        if(array_diff(array_keys($scope),['registration_id','round_id']))throw new \InvalidArgumentException('INVALID_SCOPE');
        foreach($scope as $value) if(!is_int($value) || $value<1)throw new \InvalidArgumentException('INVALID_SCOPE');
        $reg=$scope['registration_id'] ?? 0;$round=$scope['round_id'] ?? 0;
        if(($reg>0)==($round>0))throw new \InvalidArgumentException('INVALID_SCOPE');
        $users=$this->rows("SELECT id,full_name,username,role,department FROM users WHERE id=? AND is_active=1 AND account_status IN ('active','graduated') AND deleted_at IS NULL AND is_deleted=0".($this->db->inTransaction()?" FOR UPDATE":""),[$actor]);
        if(!$users)throw new \DomainException('AUTH_REQUIRED');$user=$users[0];$role=$user['role'];
        if($role==='it_admin')throw new \DomainException('OBJECT_SCOPE_DENIED');
        $slots=[];$rows=[];$metadata=[];
        if($reg>0){
            // Read only the identity needed for scope before selecting private academic content.
            $ids=$this->rows('SELECT r.id,r.student_id,r.lecturer_id,r.round_id,u.department FROM registrations r JOIN users u ON u.id=r.student_id WHERE r.id=?',[$reg]);
            if(!$ids)throw new \DomainException('OBJECT_SCOPE_DENIED');$identity=$ids[0];
            $actorDepartment = AcademicDocumentPolicy::normalizeDepartment($user['department'] ?? null);
            $identityDepartment = AcademicDocumentPolicy::normalizeDepartment($identity['department'] ?? null);
            $management=$role==='admin' || (in_array($role,['dean','secretary'],true) && $actorDepartment!==null && $identityDepartment!==null && $identityDepartment===$actorDepartment);
            $members=$this->rows("SELECT m.lecturer_id,m.council_role,d.id AS defense_id FROM defense_council_members m JOIN defenses d ON d.id=m.defense_id WHERE d.registration_id=? AND d.deleted_at IS NULL AND d.status<>'cancelled'",[$reg]);
            foreach($members as $member){$slot=match($member['council_role']){'Chủ tịch'=>'chair','Thư ký'=>'secretary','Phản biện'=>'examiner',default=>null};
                if($slot!==null){if(isset($slots[$slot]) && $slots[$slot] !== (int)$member['lecturer_id'])throw new \DomainException('AMBIGUOUS_ASSIGNMENT');$slots[$slot]=(int)$member['lecturer_id'];}}
            $isStudent=$role==='student' && (int)$identity['student_id']===$actor;
            $isLecturer=$role==='lecturer' && ((int)$identity['lecturer_id']===$actor || in_array($actor,$slots,true));
            $enterprise=false;
            if($role==='enterprise'){
                $context=(new SqlEnterpriseAuthority($this->db))->resolve($actor);
                $placementColumns=$this->placementColumns();
                if(!in_array('registration_id',$placementColumns,true))throw new \DomainException('ENTERPRISE_DOCUMENT_SCOPE_UNAVAILABLE');
                $placements=$this->rows("SELECT id FROM enterprise_internships WHERE registration_id=? AND student_id=? AND enterprise_id=? AND status IN ('ongoing','approved','completed')",[$reg,$identity['student_id'],$context->enterpriseId]);
                $enterprise=count($placements)===1;if($enterprise)$slots['enterprise']=$actor;
            }
            if(!$management && !$isStudent && !$isLecturer && !$enterprise)throw new \DomainException('OBJECT_SCOPE_DENIED');
            $rows=$this->rows('SELECT r.id,r.student_id,r.lecturer_id,r.round_id,r.status,r.grading_status,u.full_name AS student_name,NULL AS student_code,u.class_name,u.department,t.title AS topic_title,t.type AS track,l.full_name AS supervisor_name,rr.semester,rr.academic_year FROM registrations r JOIN users u ON u.id=r.student_id JOIN users l ON l.id=r.lecturer_id JOIN topics t ON t.id=r.topic_id LEFT JOIN registration_rounds rr ON rr.id=r.round_id WHERE r.id=? AND t.deleted_at IS NULL',[$reg]);
            if(!$rows)throw new \DomainException('OBJECT_SCOPE_DENIED');$metadata=$rows[0];
            $slots['student']=(int)$identity['student_id'];$slots['supervisor']=(int)$identity['lecturer_id'];
            if(isset($slots['examiner']) && $slots['examiner']===$slots['supervisor'])throw new \DomainException('ASSIGNMENT_CONFLICT');
            $metadata['reports']=$this->rows('SELECT week_number,report_paper,report_product,lecturer_comment,status FROM weekly_reports WHERE registration_id=? ORDER BY week_number',[$reg]);
            $metadata['internship']=null;
            $placementColumns ??= $this->placementColumns();
            if (in_array('registration_id', $placementColumns, true)) {
                $start = in_array('start_date', $placementColumns, true) ? 'ei.start_date' : 'NULL';
                $end = in_array('end_date', $placementColumns, true) ? 'ei.end_date' : 'NULL';
                $periodSql = "SELECT $start AS start_date, $end AS end_date, e.name AS enterprise_name
                    FROM enterprise_internships ei JOIN enterprises e ON e.id=ei.enterprise_id
                    WHERE ei.registration_id=? AND ei.student_id=? AND ei.status IN ('ongoing','approved','completed')";
                $periodArgs = [$reg, $identity['student_id']];
                if ($enterprise) {
                    $periodSql .= ' AND ei.enterprise_id=?';
                    $periodArgs[] = $context->enterpriseId;
                }
                $periods = $this->rows($periodSql, $periodArgs);
                $metadata['internship'] = count($periods) === 1 ? $periods[0] : null;
            }
            $metadata['issued_letters']=$this->rows("SELECT id,status,issued_at FROM introduction_letters WHERE registration_id=? AND student_id=? AND status='issued'",[$reg,$identity['student_id']]);
        }else{
            if(!in_array($role,['admin','dean','secretary'],true))throw new \DomainException('OBJECT_SCOPE_DENIED');
            if($role!=='admin' && AcademicDocumentPolicy::normalizeDepartment($user['department'] ?? null)===null)throw new \DomainException('OBJECT_SCOPE_DENIED');
            $period=$this->rows('SELECT id,semester,academic_year,start_date,end_date,status FROM registration_rounds WHERE id=?',[$round]);
            if(!$period)throw new \DomainException('OBJECT_SCOPE_DENIED');$metadata=$period[0];
            $sql='SELECT r.id,r.status,r.student_id,u.full_name AS student_name,NULL AS student_code,u.class_name,u.department,t.title AS topic_title,t.approval_status,r.lecturer_id,l.full_name AS supervisor_name,t.type AS track FROM registrations r JOIN users u ON u.id=r.student_id JOIN topics t ON t.id=r.topic_id JOIN users l ON l.id=r.lecturer_id WHERE r.round_id=? AND t.deleted_at IS NULL';$args=[$round];
            if($role!=='admin'){$sql.=' AND u.department=?';$args[]=$user['department'];}
            $rows=$this->rows($sql.' ORDER BY r.id',$args);
            // Explicitly bounded before a human prepares a batch document.
            if(count($rows)>500)throw new \DomainException('SCOPE_TOO_LARGE');
        }
        return ['actor'=>$user,'scope'=>$reg>0?['registration_id'=>$reg]:['round_id'=>$round], 'metadata'=>$metadata,'rows'=>$rows,'slots'=>$slots];
    }
    public function find(int $id,int $actor,bool $lock=false): array
    {
        $expr="IF(JSON_VALID(content),content,'{}')";
        $rows=$this->rows("SELECT JSON_UNQUOTE(JSON_EXTRACT($expr,'$.schema')) AS schema_id,JSON_EXTRACT($expr,'$.payload.scope') AS scope_json,JSON_EXTRACT($expr,'$.payload.created_by') AS creator,JSON_UNQUOTE(JSON_EXTRACT($expr,'$.payload.template.code')) AS template_code,JSON_UNQUOTE(JSON_EXTRACT($expr,'$.status')) AS app_status FROM documents WHERE id=?",[$id]);
        if(!$rows || $rows[0]['schema_id']!==AcademicDocumentPolicy::SCHEMA)throw new \DomainException('OBJECT_SCOPE_DENIED');
        $rowsMeta=$rows[0];
        $scope=json_decode($rows[0]['scope_json'],true,32,JSON_THROW_ON_ERROR);$context=$this->context($actor,$scope);
        $this->assertDocumentAccess($actor,(int)$rows[0]['creator'],(string)$rows[0]['template_code'],(string)($rows[0]['app_status'] ?? ''),$context);
        $rows=$this->rows('SELECT content FROM documents WHERE id=?'.($lock?' FOR UPDATE':''),[$id]);
        $document=json_decode($rows[0]['content'],true,128,JSON_THROW_ON_ERROR);
        // Reject a changed scope even if another transaction changed the envelope after preflight.
        if($document['payload']['scope']!==$scope
            || $document['payload']['created_by']!==(int)$rowsMeta['creator']
            || $document['payload']['template']['code']!==$rowsMeta['template_code']
            || ($document['status'] ?? '')!==(string)($rowsMeta['app_status'] ?? ''))throw new \DomainException('VERSION_CONFLICT');
        $this->assertSnapshotAccess($document['payload']['source'],$context);
        $document['id']=$id;
        $document['history']=$this->rows("SELECT user_id,action,new_value,created_at FROM audit_logs WHERE entity_type='ACADEMIC_DOCUMENT' AND entity_id=? ORDER BY id",[$id]);
        return $document;
    }
    private function assertSnapshotAccess(array $source,array $context): void
    {
        if(!in_array($context['actor']['role'],['dean','secretary'],true))return;
        $department=AcademicDocumentPolicy::normalizeDepartment($context['actor']['department'] ?? null);
        if($department===null)throw new \DomainException('OBJECT_SCOPE_DENIED');
        $bound=array_key_exists('department_scope',$source);
        if($bound && AcademicDocumentPolicy::normalizeDepartment($source['department_scope'])!==$department)throw new \DomainException('OBJECT_SCOPE_DENIED');
        $rows=$source['rows'] ?? null;
        // Old empty snapshots have no provable faculty; never promote creator/role to scope.
        if(!is_array($rows) || (!$bound && $rows===[]))throw new \DomainException('OBJECT_SCOPE_DENIED');
        if(isset($source['metadata']['department']) && AcademicDocumentPolicy::normalizeDepartment($source['metadata']['department'])!==$department)throw new \DomainException('OBJECT_SCOPE_DENIED');
        $current=[];
        foreach($context['rows'] as $row)$current[(int)$row['id']]=$row;
        foreach($rows as $row){
            if(!is_array($row) || AcademicDocumentPolicy::normalizeDepartment($row['department'] ?? null)!==$department)throw new \DomainException('OBJECT_SCOPE_DENIED');
            $live=$current[(int)($row['id'] ?? 0)] ?? null;
            if($live===null || AcademicDocumentPolicy::normalizeDepartment($live['department'] ?? null)!==$department || (int)$live['student_id']!==(int)($row['student_id'] ?? 0))throw new \DomainException('OBJECT_SCOPE_DENIED');
        }
    }
    private function assertDocumentAccess(int $actor,int $creator,string $code,string $documentStatus,array $context): void
    {
        if($creator===$actor || in_array($context['actor']['role'],['admin','dean','secretary'],true))return;
        $template=\SmartThesis\Modules\Academic\Domain\AcademicDocumentTemplateCatalog::get($code);
        foreach($template['signature_slots'] as $slot){
            if(($context['slots'][$slot] ?? null)===$actor)return;
        }
        if(AcademicDocumentPolicy::studentMayReadDocument($code,$documentStatus,$context))return;
        throw new \DomainException('OBJECT_SCOPE_DENIED');
    }
    public function listing(int $actor,array $scope): array
    {
        $context=$this->context($actor,$scope);$expr="IF(JSON_VALID(content),content,'{}')";
        $key=isset($scope['registration_id'])?'registration_id':'round_id';
        $rows=$this->rows("SELECT id,JSON_EXTRACT($expr,'$.payload.created_by') AS creator,JSON_UNQUOTE(JSON_EXTRACT($expr,'$.payload.template.code')) AS template_code FROM documents WHERE JSON_UNQUOTE(JSON_EXTRACT($expr,'$.schema'))=? AND CAST(JSON_UNQUOTE(JSON_EXTRACT($expr,'$.payload.scope.$key')) AS UNSIGNED)=? ORDER BY id DESC",[AcademicDocumentPolicy::SCHEMA,$scope[$key]]);
        $visible=[];
        foreach($rows as $row){
            // Use the same saved-snapshot authorization as view/PDF/proof, before titles.
            try{$this->find((int)$row['id'],$actor);}
            catch(\DomainException){continue;}
            $item=$this->rows("SELECT d.id,d.title,d.updated_at,u.full_name AS creator_name,JSON_UNQUOTE(JSON_EXTRACT($expr,'$.status')) AS app_status,JSON_EXTRACT($expr,'$.revision') AS revision FROM documents d LEFT JOIN users u ON u.id=? WHERE d.id=?",[(int)$row['creator'],(int)$row['id']])[0];
            $item['template_code']=$row['template_code'];$visible[]=$item;
            if(count($visible)===100)break;
        }
        return $visible;
    }
    public function create(array $document): int
    {
        $s=$this->db->prepare("INSERT INTO documents(title,content,status) VALUES(?,?,'draft')");
        $s->execute([$document['payload']['template']['title'],json_encode($document,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);return (int)$this->db->lastInsertId();
    }
    public function save(int $id,array $document): void
    {
        unset($document['id'],$document['history']);$s=$this->db->prepare('UPDATE documents SET content=?,status=?,updated_at=CURRENT_TIMESTAMP WHERE id=?');
        $s->execute([json_encode($document,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$document['status']==='SIGNED_APP_DOCUMENT'?'finalized':'draft',$id]);
    }
    public function audit(int $actor,int $id,string $action,array $detail): void
    {
        $s=$this->db->prepare("INSERT INTO audit_logs(user_id,action,entity_type,entity_id,old_value,new_value,ip_address) VALUES(?,?,'ACADEMIC_DOCUMENT',?,NULL,?,?)");
        $s->execute([$actor,$action,$id,json_encode($detail,JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
    }
    public function findRequest(int $actor,string $requestId): ?array
    {
        $rows=$this->rows("SELECT entity_id,new_value FROM audit_logs WHERE user_id=? AND entity_type='ACADEMIC_DOCUMENT' AND action='DOC_CREATE' AND JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(new_value),new_value,'{}'),'$.request_id'))=? ORDER BY id DESC LIMIT 1",[$actor,$requestId]);
        return $rows[0] ?? null;
    }
}
