<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Infrastructure;
use SmartThesis\Modules\Profile\Domain\ProfileOptionalEvidenceQueryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use Throwable;
final class SqlProfileOptionalEvidenceQuery implements ProfileOptionalEvidenceQueryInterface {
    public function __construct(private ?DatabaseConnection $database=null) {}
    private function db(): DatabaseConnection { return $this->database??=DatabaseConnection::getInstance(); }
    public function loadAiEvidence(int $studentId): array {
        try {
            $row=$this->db()->fetchOne("SELECT COUNT(*) suggestion_count,MAX(created_at) last_observed_at FROM ai_suggestions WHERE student_id=?",[$studentId]);
            return ['availability'=>'AVAILABLE','authority'=>'ADVISORY_ONLY','suggestion_count'=>(int)($row['suggestion_count']??0),'last_observed_at'=>$row['last_observed_at']??null];
        } catch(Throwable) { return ['availability'=>'UNAVAILABLE','authority'=>'ADVISORY_ONLY']; }
    }
    public function loadIntegrityEvidence(?int $registrationId,array $submissionIds): array {
        try {
            $tsa=['record_count'=>0,'integrity_evidence_available'=>false];
            if ($registrationId!==null && $registrationId > 0) {
                $row=$this->db()->fetchOne("SELECT COUNT(*) record_count FROM tsa_records WHERE registration_id=?",[$registrationId]);
                $count = (int)($row['record_count']??0);
                $tsa=['record_count'=>$count,'integrity_evidence_available'=>$count > 0];
            }
            $ledgerCount=0;
            $cleanIds = array_values(array_filter(array_map('intval', $submissionIds), static fn(int $id): bool => $id > 0));
            if ($cleanIds!==[]) {
                $marks=implode(',',array_fill(0,count($cleanIds),'?'));
                $row=$this->db()->fetchOne("SELECT COUNT(*) record_count FROM copyright_ledger WHERE submission_id IN ($marks)",$cleanIds);
                $ledgerCount=(int)($row['record_count']??0);
            }
            return ['availability'=>'AVAILABLE','mode'=>'VERIFICATION_ONLY','tsa'=>$tsa,'copyright_record_count'=>$ledgerCount];
        } catch(Throwable) { return ['availability'=>'UNAVAILABLE','mode'=>'VERIFICATION_ONLY']; }
    }
}
