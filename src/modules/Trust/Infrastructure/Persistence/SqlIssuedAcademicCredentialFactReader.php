<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Infrastructure\Persistence;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
/** No private snapshot payload, names, titles, marks or documents enter Trust. */
final class SqlIssuedAcademicCredentialFactReader implements FinalizedAcademicFactReaderInterface
{
    public function __construct(private readonly DatabaseConnection $db,private readonly string $referenceKey)
    {if (strlen($referenceKey)<32) throw new \InvalidArgumentException('REFERENCE_KEY_REQUIRED');}
    public function findEligibleFact(string $credentialType,string $coreRecordRef): ?FinalizedAcademicFact
    {
        if ($credentialType!==FinalizedAcademicFact::TYPE_ACADEMIC_CREDENTIAL || !ctype_digit($coreRecordRef) || (int)$coreRecordRef<=0) return null;
        $c=$this->db->fetchOne("SELECT id,registration_id,version,snapshot_hash FROM academic_credentials
            WHERE id=? AND status IN ('ISSUED','ACTIVE') AND issued_at IS NOT NULL AND signature IS NOT NULL",[(int)$coreRecordRef]);
        if (!$c || !preg_match('/^[a-f0-9]{64}$/D',(string)$c['snapshot_hash'])) return null;
        $revoked=$this->db->fetchOne('SELECT setting_value FROM system_settings WHERE setting_key=? LIMIT 1',['cred_revoked_'.(int)$c['id']]);
        if ($revoked && trim((string)($revoked['setting_value'] ?? '')) !== '') return null;
        $r=$this->db->fetchOne('SELECT r.student_id, r.section_id, t.type FROM registrations r JOIN topics t ON t.id = r.topic_id WHERE r.id=?',[(int)$c['registration_id']]);
        if (!$r || !empty($r['section_id']) || !in_array($r['type'] ?? '', ['thesis', 'internship'], true)) return null;
        $opaque=fn(string $kind,string $value)=>'urn:smart-thesis:'.$kind.':hmac-sha256:'.hash_hmac('sha256','smart-thesis:credential-reference:v1:'.$value,$this->referenceKey);
        return new FinalizedAcademicFact($opaque('academic-fact','credential:'.$c['id'].':'.$c['version'].':'.$c['snapshot_hash']),
            $opaque('subject','student:'.$r['student_id']),$credentialType,['completion_status'=>'COMPLETED','track'=>'ACADEMIC_CREDENTIAL']);
    }
}
