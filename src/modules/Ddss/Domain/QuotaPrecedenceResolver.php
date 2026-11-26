<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
final class QuotaPrecedenceResolver
{
    public function resolve(VersionedAcademicPolicy $policy,int $lecturerId,string $rank,?string $employment,string $track,
        \DateTimeImmutable $at,string $purpose,?array $override=null,?array $legacy=null): array
    {
        Input::id($lecturerId);
        if (!in_array($track,['thesis','internship','council'],true)) { throw new DdssException('INVALID_INPUT'); }
        $gate=$policy->admission($purpose,$at);
        $result=['quota'=>null,'status'=>'UNKNOWN_QUOTA','tier'=>null,'mandatory_limit'=>null,'conflicts'=>[],
            'policy'=>$policy->metadata(),'purpose'=>$purpose,'limit_authority'=>$purpose==='SIMULATION'?'HYPOTHETICAL_REFERENCE_ONLY':'ADMITTED_METADATA_REQUIRES_VERIFIED_PROVISIONING','track'=>$track,'lecturer_id'=>$lecturerId,'quota_scope'=>$policy->record['parameters']['workload']['quota_scope']??'UNKNOWN',
            'explanation'=>'Insufficient verified rank/employment/track quota evidence.'];
        if (!$gate['allowed']) { return array_replace($result,['status'=>$gate['reason'],'explanation'=>'Policy admission denied; no quota inferred.']); }
        $rules=$policy->record['parameters']['workload']??[];
        if (!in_array($employment,['FULL_TIME','PART_TIME'],true)) { return $result+['missing'=>'VERIFIED_EMPLOYMENT_CLASS']; }
        $cap=$track==='council'?($rules['council_quotas'][$lecturerId]??null):($rules['quotas_by_employment'][$employment][$rank][$track]??null);
        if ($cap!==null && (!is_int($cap) || $cap<0)) { throw new DdssException('POLICY_INVALID'); }
        $result['mandatory_limit']=$cap;
        if ($legacy!==null && isset($legacy['quota']) && (!is_int($legacy['quota']) || $legacy['quota']<0)) { throw new DdssException('INVALID_INPUT'); }
        if ($legacy!==null && $cap!==null && ($legacy['quota']??null)!==$cap) { $result['conflicts'][]='LEGACY_DB_DIFFERS_FROM_RANK_LIMIT'; }
        if ($override!==null) {
            if (!is_int($override['quota']??null) || $override['quota']<0) { throw new DdssException('INVALID_INPUT'); }
            if ($cap===null || !$this->authorizedException($override,$policy,$rules,$lecturerId,$track,$at)) {
                return array_replace($result,['status'=>'OVERRIDE_UNAUTHORIZED','explanation'=>'Individual override lacks verified authority, scope, validity or applicable mandatory cap.']);
            }
            if ($override['quota']>$cap && (($override['allows_exceedance']??null)!==true || !is_int($override['maximum']??null) || $override['maximum']<$override['quota'])) {
                return array_replace($result,['status'=>'CONFLICTING','explanation'=>'Override exceeds the mandatory cap without an explicit bounded exception.']);
            }
            return array_replace($result,['quota'=>$override['quota'],'status'=>'RESOLVED','tier'=>'INDIVIDUAL_AUTHORIZED_OVERRIDE',
                'approval_reference'=>$override['approval_reference'],'explanation'=>$override['quota']>$cap?'Explicit verified exception permits this bounded exceedance.':'Authorized individual quota does not exceed the mandatory cap.']);
        }
        if ($cap!==null) { return array_replace($result,['quota'=>$cap,'status'=>'RESOLVED','tier'=>'RANK_POLICY','explanation'=>'Applicable versioned rank/employment limit wins over legacy DB; any discrepancy remains visible.']); }
        $fallback=$rules['legacy_fallback_limits'][$track]??null;
        if (!is_int($fallback) || $fallback<0 || !$legacy || ($legacy['verified']??null)!==true
            || ($legacy['track']??null)!==$track || ($legacy['lecturer_id']??null)!==$lecturerId
            || ($legacy['policy_id']??null)!==$policy->record['policy_id'] || ($legacy['policy_version']??null)!==$policy->record['version'] || !is_string($legacy['source_reference']??null) || trim($legacy['source_reference'])==='') { return $result; }
        try { $legacyFrom=VersionedAcademicPolicy::date($legacy['effective_from']??null);$legacyTo=VersionedAcademicPolicy::date($legacy['effective_to']??null); }
        catch (DdssException) { return $result; }
        if ($legacyFrom>$at->format('Y-m-d') || $legacyTo<$at->format('Y-m-d') || $legacyFrom>$legacyTo) { return $result; }
        if (!is_int($legacy['quota']??null) || $legacy['quota']>$fallback) { return array_replace($result,['status'=>'CONFLICTING','explanation'=>'Legacy value exceeds an explicitly approved fallback bound.']); }
        return array_replace($result,['quota'=>$legacy['quota'],'mandatory_limit'=>$fallback,'status'=>'RESOLVED','tier'=>'VERIFIED_LEGACY_WITH_POLICY_BOUND',
            'source_reference'=>$legacy['source_reference'],'explanation'=>'Legacy quota admitted only under explicit versioned fallback bound and verified track provenance.']);
    }
    private function authorizedException(array $e,VersionedAcademicPolicy $p,array $rules,int $lecturer,string $track,\DateTimeImmutable $at): bool
    {
        if (($e['verified']??null)!==true || ($e['lecturer_id']??null)!==$lecturer || ($e['track']??null)!==$track
            || ($e['policy_id']??null)!==$p->record['policy_id'] || ($e['policy_version']??null)!==$p->record['version']
            || ($e['approval_scope']??null)!=='QUOTA_EXCEPTION' || !in_array($e['authority']??null,$rules['exception_authorities']??[],true)
            || !is_string($e['approval_reference']??null) || trim($e['approval_reference'])==='') { return false; }
        try { $from=VersionedAcademicPolicy::date($e['effective_from']??null);$to=VersionedAcademicPolicy::date($e['effective_to']??null); }
        catch (DdssException) { return false; }
        return $from<=$at->format('Y-m-d') && $to>=$at->format('Y-m-d') && $from<=$to;
    }
}
