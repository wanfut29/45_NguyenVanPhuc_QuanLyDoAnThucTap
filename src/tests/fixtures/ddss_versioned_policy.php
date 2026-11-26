<?php
declare(strict_types=1);
use SmartThesis\Modules\Ddss\Domain\VersionedAcademicPolicy;
function rc11Policy(array $changes=[]): VersionedAcademicPolicy
{
 $record=['schema_version'=>'2.0.0','policy_id'=>'POLICY-SYNTHETIC-TEST','version'=>'1.0.0','status'=>'INSTITUTIONALLY_APPROVED',
  'effective_from'=>'2026-01-01','effective_to'=>'2026-12-31','document_number'=>'SYNTHETIC-TEST-001','document_date'=>'2026-01-01',
  'source_reference'=>'SYNTHETIC_TEST_SOURCE_NOT_REGULATION','source_document_hash'=>hash('sha256','SYNTHETIC_TEST_SOURCE_NOT_REGULATION'),
  'approval_reference'=>'SYNTHETIC_TEST_APPROVAL','approval_scope'=>'OPERATIONAL_ADVISORY','conflict_status'=>'NONE','source_state'=>'SIGNED_SOURCE_VERIFIED',
  'source_verification_reference'=>'SYNTHETIC_TEST_VERIFICATION','institutional_verification_reference'=>'SYNTHETIC_TEST_ATTESTATION',
  'parameters'=>['workload'=>['quota_scope'=>'PER_ACADEMIC_COUNCIL','quotas_by_employment'=>[
   'FULL_TIME'=>['TS'=>['thesis'=>6,'internship'=>12],'GS'=>['thesis'=>9,'internship'=>18],'ThS'=>['thesis'=>3,'internship'=>6]],
   'PART_TIME'=>['TS'=>['thesis'=>4,'internship'=>8]]],
   'exception_authorities'=>['RECTOR'],'legacy_fallback_limits'=>[],'council_quotas'=>null,
   'weights'=>['thesis'=>0.5,'internship'=>0.2,'council'=>0.3],'weights_approval_reference'=>'SYNTHETIC_TECHNICAL_POLICY'],
   'eligibility'=>['thesis'=>['min_gpa'=>2.8,'min_conduct_category'=>'TOT','research_aptitude_required'=>true],
    'internship'=>['min_gpa'=>2.2,'min_conduct_category'=>'KHA'],'conduct_order'=>['YEU','TRUNG_BINH','KHA','TOT','XUAT_SAC']],
   'warning'=>['near_deadline_days'=>3,'basis'=>'INTERNAL_EARLY_WARNING','unit'=>'CALENDAR_DAYS','approval_reference'=>'SYNTHETIC_WARNING_POLICY'],
   'academic_timeline'=>['extension_max_working_days'=>7]]];
 return new VersionedAcademicPolicy(array_replace($record,$changes));
}
