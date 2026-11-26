<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
/** Evidence references are inputs authenticated by the provisioning layer, not by this structural gate. */
final readonly class VersionedAcademicPolicy
{
    public function __construct(public array $record)
    {
        $required=['schema_version','policy_id','version','status','effective_from','effective_to','document_number','document_date','source_reference','source_document_hash','approval_reference','approval_scope','parameters','conflict_status','source_state','source_verification_reference','institutional_verification_reference'];
        foreach ($required as $key) { if (!array_key_exists($key,$record)) { throw new DdssException('POLICY_INVALID'); } }
        if ($record['schema_version']!=='2.0.0' || !is_string($record['policy_id']) || !preg_match('/^POLICY-[A-Z0-9_.-]+$/D',$record['policy_id'])
            || !is_string($record['version']) || !preg_match('/^\d+\.\d+\.\d+(?:-[A-Za-z0-9.]+)?$/D',$record['version'])
            || !in_array($record['status'],['SOURCE_VERIFIED','PROJECT_APPROVED','INSTITUTIONALLY_APPROVED','PROPOSED','MISSING','CONFLICTING'],true)
            || !in_array($record['approval_scope'],['NONE','SIMULATION_ONLY','OPERATIONAL_ADVISORY'],true)
            || !in_array($record['conflict_status'],['NONE','UNRESOLVED','RESOLVED'],true)
            || !in_array($record['source_state'],['UNVERIFIED','DRAFT_CONFIRMED','SIGNED_SOURCE_VERIFIED'],true)
            || !is_array($record['parameters'])) { throw new DdssException('POLICY_INVALID'); }
        foreach (['source_reference','source_verification_reference','institutional_verification_reference','approval_reference','document_number'] as $key) {
            if ($record[$key]!==null && (!is_string($record[$key]) || trim($record[$key])==='' || strlen($record[$key])>1024)) { throw new DdssException('POLICY_INVALID'); }
        }
        if ($record['source_reference']===null) { throw new DdssException('POLICY_INVALID'); }
        if ($record['source_document_hash']!==null && (!is_string($record['source_document_hash']) || !preg_match('/^[a-f0-9]{64}$/D',$record['source_document_hash']))) { throw new DdssException('POLICY_INVALID'); }
        foreach (['effective_from','effective_to','document_date'] as $key) { if ($record[$key]!==null) { self::date($record[$key]); } }
        if ($record['effective_from']!==null && $record['effective_to']!==null && $record['effective_from']>$record['effective_to']) { throw new DdssException('POLICY_INVALID'); }
    }
    public static function date(mixed $value): string
    {
        if (!is_string($value)) { throw new DdssException('POLICY_INVALID'); }
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$value);
        if (!$date || $date->format('Y-m-d')!==$value) { throw new DdssException('POLICY_INVALID'); }return $value;
    }
    public function metadata(): array
    {
        return array_intersect_key($this->record,array_flip(['policy_id','version','status','approval_scope','source_reference','source_document_hash','approval_reference','source_state','conflict_status']));
    }
    public function admission(string $purpose,\DateTimeImmutable $at): array
    {
        if (!in_array($purpose,['SIMULATION','OPERATIONAL_ADVISORY'],true)) { throw new DdssException('INVALID_INPUT'); }
        $p=$this->record;$date=$at->format('Y-m-d');$reason='READY';
        if ($p['status']==='MISSING') { $reason='POLICY_REQUIRED'; }
        elseif ($p['status']==='CONFLICTING' || $p['conflict_status']==='UNRESOLVED') { $reason='POLICY_CONFLICTING'; }
        elseif ($p['effective_from']!==null && $date<$p['effective_from']) { $reason='POLICY_NOT_EFFECTIVE'; }
        elseif ($p['effective_to']!==null && $date>$p['effective_to']) { $reason='POLICY_EXPIRED'; }
        elseif ($p['status']==='PROJECT_APPROVED' && !$p['approval_reference']) { $reason='APPROVAL_EVIDENCE_REQUIRED'; }
        elseif ($p['status']==='SOURCE_VERIFIED' && (!$p['source_verification_reference'] || !$p['source_document_hash'])) { $reason='SOURCE_EVIDENCE_REQUIRED'; }
        elseif ($p['status']==='INSTITUTIONALLY_APPROVED' && !$this->institutionalEvidenceComplete()) { $reason='INSTITUTIONAL_VERIFICATION_REQUIRED'; }
        elseif ($purpose==='OPERATIONAL_ADVISORY' && ($p['status']!=='INSTITUTIONALLY_APPROVED' || $p['approval_scope']!=='OPERATIONAL_ADVISORY')) { $reason='INSTITUTIONAL_VERIFICATION_REQUIRED'; }
        elseif ($purpose==='SIMULATION' && $p['approval_scope']==='NONE') { $reason='POLICY_REQUIRED'; }
        return ['allowed'=>$reason==='READY','reason'=>$reason,'purpose'=>$purpose,'policy'=>$this->metadata(),
            'warnings'=>$purpose==='SIMULATION'?['HYPOTHETICAL_ONLY','NOT_AN_ACADEMIC_DECISION']:[]];
    }
    private function institutionalEvidenceComplete(): bool
    {
        $p=$this->record;
        return $p['source_state']==='SIGNED_SOURCE_VERIFIED' && $p['document_number']!==null && $p['document_date']!==null
            && $p['source_document_hash']!==null && $p['source_verification_reference']!==null
            && $p['institutional_verification_reference']!==null && $p['approval_reference']!==null && $p['effective_from']!==null;
    }
}
