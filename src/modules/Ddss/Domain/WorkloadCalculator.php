<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
final class WorkloadCalculator
{
    public function calculate(Snapshot $s, ?WorkloadPolicy $policy=null): array
    {
        $admission=$policy?->versionedPolicy?->admission($policy->purpose,$s->asOf);
        $declaredPolicy=$policy;
        if ($admission!==null && !$admission['allowed']) { $policy=null; }
        $counts=[];foreach ($s->rows['lecturers'] as $l) { $counts[(int)$l['id']]=['thesis'=>0,'internship'=>0,'council'=>0]; }
        $unmapped=0;
        foreach ($s->rows['registrations'] as $r) {
            if (!in_array($r['status'],['approved','in_progress'],true)) { continue; }
            $id=(int)$r['lecturer_id'];
            if (!isset($counts[$id])) { $unmapped++; continue; }
            $counts[$id][$r['type']]++;
        }
        $seen=[];foreach ($s->rows['councils'] as $c) {
            $id=(int)$c['lecturer_id'];$key=$c['id'].':'.$id;
            if (isset($counts[$id]) && !isset($seen[$key])) { $counts[$id]['council']++;$seen[$key]=true; }
        }
        $rows=[];$total=['thesis'=>0,'internship'=>0,'council'=>0]; $configured=true;
        foreach ($counts as $id=>$count) {
            $quota=$policy?->quotas[$id]??null;$ratios=[];$score=0.0;$over=false;$below=false;$known=$quota!==null;$allComparable=$quota!==null;
            foreach ($count as $kind=>$n) {
                $total[$kind]+=$n;
                $q=$quota[$kind]??null;
                $comparable=$policy?->versionedPolicy===null || ($policy->quotaProvenance[$id][$kind]['comparable']??false)===true;
                if (!$comparable) { $q=null; }
                if ($q===null) { $allComparable=false;$configured=false; }
                $ratios[$kind]=$q!==null && $q>0?$n/$q:null;
                if ($q!==null && $n<$q && ($policy->weights[$kind]??0)>0) { $below=true; }
                if ($q!==null && $n>$q) { $over=true; }
                if ($q===null || ($q==0 && $n>0)) { $known=false; }
                elseif ($q>0) { $score+=($n/$q)*$policy->weights[$kind]; }
            }
            if (!$quota) { $configured=false; }
            $rows[]=['lecturer_id'=>$id]+$count+['quotas'=>$quota,'ratios'=>$ratios,
                'weighted_load'=>$known?$score:null,'overloaded'=>$over?true:($allComparable?false:null),'quota_provenance'=>$policy?->quotaProvenance[$id]??[],
                'underutilized'=>$allComparable && $known && array_sum(array_intersect_key($quota,$count))>0?(!$over && $below):null,
                'underutilization_basis'=>'BELOW_CONFIGURED_WEIGHTED_CAPACITY_NOT_FTE',
                'capacity_delta'=>$allComparable?array_combine(array_keys($count),array_map(static fn(string $k):float|int=>$quota[$k]-$count[$k],array_keys($count))):null,
                'comparison_status'=>$allComparable?'COMPARABLE':'NOT_VERIFIABLE'];
        }
        return ['lecturers'=>$rows,'aggregate'=>$total,'unmapped_supervision'=>$unmapped,
            'policy_ref'=>$policy?->sourceRef,'policy_complete'=>$policy!==null && $configured,
            'coverage'=>'SCOPED_PERIOD_ONLY_NOT_GLOBAL_WORKLOAD',
            'load_distribution'=>['supervision'=>AssignmentMetrics::summarize(array_map(static fn(array $l):int=>$l['thesis']+$l['internship'],$rows)),
                'council'=>AssignmentMetrics::summarize(array_column($rows,'council'))],
            'calculation'=>'Per-track count/quota; weighted sum only when comparable components are known. Below configured capacity is not available teaching time.',
            'policy_provenance'=>$declaredPolicy?->versionedPolicy?->metadata(),
            'policy_admission'=>$admission,'configuration_classification'=>$declaredPolicy?->purpose??'NOT_CONFIGURED',
            'institutional_assurance'=>$admission!==null && $admission['allowed'] && $declaredPolicy->purpose==='OPERATIONAL_ADVISORY'?'ADMITTED_METADATA_REQUIRES_AUTHENTICATED_PROVISIONING':'NOT_VERIFIABLE'];
    }
}
