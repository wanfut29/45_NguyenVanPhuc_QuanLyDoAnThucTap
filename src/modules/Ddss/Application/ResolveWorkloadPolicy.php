<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Application;
use SmartThesis\Modules\Ddss\Domain\{VersionedAcademicPolicy,QuotaPrecedenceResolver,WorkloadPolicy,Snapshot};
/** Server-side policy resolution only. No registry reads, SQL writes, or implicit employment/scope inference. */
final class ResolveWorkloadPolicy
{
    public function execute(Snapshot $snapshot,VersionedAcademicPolicy $policy,string $purpose,array $employmentByLecturer=[],array $overrides=[],array $legacyEvidence=[],array $scopeEvidence=[]): array
    {
        $gate=$policy->admission($purpose,$snapshot->asOf);$quotas=[];$provenance=[];$resolver=new QuotaPrecedenceResolver();
        if (!$gate['allowed']) { return ['policy'=>null,'admission'=>$gate,'quota_resolutions'=>[]]; }
        $scopeVerified=($scopeEvidence['verified']??null)===true && ($scopeEvidence['scope_type']??null)==='PER_ACADEMIC_COUNCIL'
            && ($scopeEvidence['faculty_id']??null)===$snapshot->scope->facultyId && ($scopeEvidence['round_id']??null)===$snapshot->scope->roundId
            && is_string($scopeEvidence['source_reference']??null) && trim($scopeEvidence['source_reference'])!=='';
        foreach ($snapshot->rows['lecturers'] as $lecturer) {
            $id=(int)$lecturer['id'];foreach (['thesis','internship','council'] as $track) {
                $resolution=$resolver->resolve($policy,$id,(string)($lecturer['academic_rank']??''),$employmentByLecturer[$id]??null,$track,$snapshot->asOf,$purpose,$overrides[$id][$track]??null,$legacyEvidence[$id][$track]??null);
                $resolution['comparable']=$scopeVerified && $resolution['quota_scope']==='PER_ACADEMIC_COUNCIL';
                $quotas[$id][$track]=$resolution['quota'];$provenance[$id][$track]=$resolution;
            }
        }
        $rules=$policy->record['parameters']['workload']??[];$weights=$rules['weights']??null;
        if (!is_array($weights) || ($purpose==='OPERATIONAL_ADVISORY' && empty($rules['weights_approval_reference']))) {
            return ['policy'=>null,'admission'=>array_replace($gate,['allowed'=>false,'reason'=>'WEIGHT_POLICY_REQUIRED']),'quota_resolutions'=>$provenance];
        }
        return ['policy'=>new WorkloadPolicy($quotas,$weights,$policy->record['source_reference'],$policy,$provenance,$purpose),'admission'=>$gate,'quota_resolutions'=>$provenance];
    }
}
