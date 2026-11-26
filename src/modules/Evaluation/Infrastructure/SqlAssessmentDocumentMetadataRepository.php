<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Infrastructure;
use SmartThesis\Modules\Evaluation\Domain\AssessmentDocumentMetadataRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
final class SqlAssessmentDocumentMetadataRepository implements AssessmentDocumentMetadataRepositoryInterface
{
    public function __construct(private readonly DatabaseConnection $db) {}
    public function metadata(int $registration): array
    {
        $row=$this->db->fetchOne('SELECT u.full_name AS student_name,u.username AS student_code,u.class_name,u.department,t.title AS topic_title,l.full_name AS supervisor_name,r.round_id,p.semester,p.academic_year FROM registrations r JOIN users u ON u.id=r.student_id JOIN topics t ON t.id=r.topic_id JOIN users l ON l.id=r.lecturer_id LEFT JOIN registration_rounds p ON p.id=r.round_id WHERE r.id=?',[$registration]);
        if (!$row) throw new \DomainException('Không có dữ liệu hồ sơ.');
        $row['defenses']=$this->db->fetchAll("SELECT d.id,d.council_id,d.round_id,c.round_id AS council_round_id,d.defense_date,d.location,d.status,d.dean_approval_status,c.council_name FROM defenses d LEFT JOIN defense_councils c ON c.id=d.council_id WHERE d.registration_id=? AND d.deleted_at IS NULL AND d.status<>'cancelled' ORDER BY d.id",[$registration]);
        $row['period_status']=$row['round_id']===null?'UNMAPPED':'MAPPED';
        foreach($row['defenses'] as $defense) {
            if ($defense['round_id']===null || $defense['council_round_id']===null) $row['period_status']='UNMAPPED';
            elseif ((int)$defense['round_id']!==(int)$row['round_id'] || (int)$defense['council_round_id']!==(int)$row['round_id']) throw new \DomainException('Quan hệ kỳ học không nhất quán.');
        }
        return $row;
    }
    public function people(array $ids): array
    {
        $result=[];
        foreach (array_unique(array_map('intval',$ids)) as $id) {
            $p=$this->db->fetchOne('SELECT full_name FROM users WHERE id=?',[$id]);
            $result[$id]=$p['full_name'] ?? null;
        }
        return $result;
    }
    public function grade(int $registration): ?array
    { return $this->db->fetchOne('SELECT * FROM grades WHERE registration_id=?',[$registration]); }
    public function template(): array
    {
        $definition=__DIR__.'/../Presentation/views/assessment_document_v2.php';
        return ['bm25_template'=>['id'=>\SmartThesis\Modules\Evaluation\Domain\Bm25SourceContract::TEMPLATE_ID,'version'=>1,'effective_date'=>'2026-10-07','status'=>'SOURCE_CONFLICT','definition_sha256'=>hash_file('sha256',__DIR__.'/../Presentation/views/bm25_source_v1.php'),'source_status'=>\SmartThesis\Modules\Evaluation\Domain\Bm25SourceContract::sourceStatus(),'created_identity'=>null,'approved_identity'=>null],
            'id'=>'INTERNAL_ASSESSMENT','version'=>2,'effective_date'=>'2026-10-07','status'=>'PROJECT_INTERNAL',
            'source_form_template_id'=>'CTUT_APPENDIX_ASSESSOR','source_form_version'=>1,'source_form_sha256'=>hash_file('sha256',__DIR__.'/../Presentation/views/source_assessor_forms_v1.php'),'source_appendix_sha256'=>hash_file('sha256',dirname(__DIR__,3).'/biểu mẫu đính kèm quy định thực hiện ĐA,KLTN,TTTNKNKN (1).docx'),'definition_sha256'=>hash_file('sha256',$definition),'created_identity'=>null,'approved_identity'=>null,
            'content_definition'=>['student_identity','topic_vi','academic_period','assigned_people','score_snapshot','record_remark','approval_record']];
    }

    public function periods(): array
    {return $this->db->fetchAll('SELECT id,semester,academic_year,status FROM registration_rounds ORDER BY id');}

    public function publicationReady(int $registration,int $now): bool
    {
        $reg=$this->db->fetchOne('SELECT round_id FROM registrations WHERE id=?',[$registration]);
        if(!$reg || $reg['round_id']===null)return true; // explicitly legacy/unmapped, not an official period document
        $rows=$this->db->fetchAll("SELECT d.registration_id,d.round_id,c.round_id AS council_round_id,r.round_id AS registration_round_id,(TIMESTAMPDIFF(SECOND,'1970-01-01 00:00:00',d.defense_date)-25200) AS at,d.dean_approval_status FROM defenses d JOIN registrations r ON r.id=d.registration_id LEFT JOIN defense_councils c ON c.id=d.council_id WHERE (r.round_id=? OR c.round_id=?) AND d.deleted_at IS NULL AND d.status<>'cancelled' ORDER BY d.id",[(int)$reg['round_id'],(int)$reg['round_id']]);
        foreach($rows as$row){
            if($row['round_id']===null || $row['registration_round_id']===null || $row['council_round_id']===null || (int)$row['round_id']!==(int)$reg['round_id'] || (int)$row['council_round_id']!==(int)$reg['round_id'])return false;
            if($now<(int)$row['at'] || $row['dean_approval_status']!=='approved')return false;
            $minutes=$this->db->fetchOne("SELECT state FROM academic_assessment_records WHERE registration_id=? AND kind='MINUTES' ORDER BY id DESC LIMIT 1",[(int)$row['registration_id']]);
            if(!$minutes || $minutes['state']!=='APPROVED')return false;
        }
        return true;
    }

}
