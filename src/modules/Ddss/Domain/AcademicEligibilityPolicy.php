<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
/** Necessary registration conditions only; never grants official eligibility or substitutes a Core flag. */
final class AcademicEligibilityPolicy
{
    public function assess(VersionedAcademicPolicy $policy,string $track,array $evidence,\DateTimeImmutable $at,string $purpose): array
    {
        if (!in_array($track,['thesis','internship'],true)) { throw new DdssException('INVALID_INPUT'); }
        $result=['status'=>'NOT_VERIFIABLE','necessary_conditions_met'=>null,'official_eligible'=>null,'advisory_only'=>true,
            'policy'=>$policy->metadata(),'explanation'=>'Registration prerequisites do not decide defense eligibility or institutional assignment.'];
        $gate=$policy->admission($purpose,$at);if (!$gate['allowed']) { return array_replace($result,['status'=>$gate['reason']]); }
        $rules=$policy->record['parameters']['eligibility']??[];$rule=$rules[$track]??null;
        if (!is_array($rule) || !is_int($rule['min_gpa']??null) && !is_float($rule['min_gpa']??null)) { return array_replace($result,['status'=>'POLICY_REQUIRED']); }
        $minimum=Input::number($rule['min_gpa']);if ($minimum>4) { throw new DdssException('POLICY_INVALID'); }
        if (($evidence['student_mode']??null)!=='REGULAR') { return $result+['missing'=>'VERIFIED_STUDENT_MODE_OR_MODE_SPECIFIC_RULE']; }
        $gpa=$evidence['gpa']??[];$conduct=$evidence['conduct']??[];$order=$rules['conduct_order']??[];
        if (($gpa['verified']??null)!==true || !is_string($gpa['source_reference']??null) || trim($gpa['source_reference'])===''
            || (!is_int($gpa['value']??null) && !is_float($gpa['value']??null)) || !is_finite((float)$gpa['value']) || $gpa['value']<0 || $gpa['value']>4) { return $result+['missing'=>'VERIFIED_GPA_EVIDENCE']; }
        if (($conduct['verified']??null)!==true || !is_string($conduct['source_reference']??null) || trim($conduct['source_reference'])==='' || !is_array($order) || !array_is_list($order) || count(array_unique($order,SORT_REGULAR))!==count($order)
            || !in_array($conduct['category']??null,$order,true) || !in_array($rule['min_conduct_category']??null,$order,true)) { return $result+['missing'=>'VERIFIED_CONDUCT_CATEGORY_OR_MAPPING']; }
        $met=$gpa['value']>=$minimum && array_search($conduct['category'],$order,true)>=array_search($rule['min_conduct_category'],$order,true);
        if (($rule['research_aptitude_required']??false)===true) {
            $research=$evidence['research_aptitude']??[];
            if (($research['verified']??null)!==true || !is_bool($research['meets']??null) || !is_string($research['source_reference']??null) || trim($research['source_reference'])==='') { return $result+['missing'=>'VERIFIED_RESEARCH_APTITUDE']; }
            $met=$met && $research['meets'];
        }
        return array_replace($result,['status'=>'ASSESSED_CONDITIONS_ONLY','necessary_conditions_met'=>$met,
            'recorded_core_flag_used'=>false,'exception_review'=>$met?'NOT_REQUESTED':'INSTITUTIONAL_REVIEW_REQUIRED']);
    }
}
