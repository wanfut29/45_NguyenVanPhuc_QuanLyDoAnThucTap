<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
/** Every role has reviewed candidate IDs and acceptable exact rank values. Limits are ADDITIONAL assignments. */
final readonly class CouncilPolicy
{
    /**
     * @param array<int, array<int, float>> $expertiseScores Optional reviewed suitability [regId => [lecturerId => 0..1]]
     * @param array<int, string> $registrationSlots Optional schedule slot per registration [regId => slotKey]
     * @param array<int, array<int, string>> $lecturerBusySlots Optional unavailable slots [lecturerId => slotKey[]]
     */
    public function __construct(public array $roles, public array $forbiddenSupervisorRoles, public array $maxAdditional,
        public string $sourceRef, public int $searchLimit=10000, public array $relationshipEvidence=[], public ?array $policyProvenance=null,
        public array $expertiseScores=[], public array $registrationSlots=[], public array $lecturerBusySlots=[])
    {
        Input::reference($sourceRef);
        if (!$roles || count($roles)>10 || $searchLimit<1 || $searchLimit>100000) { throw new DdssException('INVALID_INPUT'); }
        foreach ($roles as $role=>$rule) {
            if (!is_string($role) || !preg_match('/^[a-z][a-z0-9_]{0,39}$/D',$role) || !is_array($rule)
                || !is_array($rule['ranks']??null) || !$rule['ranks']) { throw new DdssException('INVALID_INPUT'); }
            Input::ids($rule['eligible_ids']??[]);
            foreach ($rule['ranks'] as $rank) { if (!is_string($rank) || $rank==='') { throw new DdssException('INVALID_INPUT'); } }
        }
        foreach ($forbiddenSupervisorRoles as $role) { if (!array_key_exists($role,$roles)) { throw new DdssException('INVALID_INPUT'); } }
        foreach ($relationshipEvidence as $id=>$evidence) { if (!is_int($id) || $id<1 || !is_array($evidence)) { throw new DdssException('INVALID_INPUT'); } }
        foreach ($maxAdditional as $id=>$limit) { if (!is_int($id) || $id<1 || !is_int($limit) || $limit<0) { throw new DdssException('INVALID_INPUT'); } }
        foreach ($expertiseScores as $rid=>$scores) {
            if (!is_int($rid) || $rid<1 || !is_array($scores)) { throw new DdssException('INVALID_INPUT'); }
            foreach ($scores as $lid=>$val) {
                $f = Input::number($val, 0);
                if (!is_int($lid) || $lid<1 || $f>1.0) { throw new DdssException('INVALID_INPUT'); }
            }
        }
        foreach ($registrationSlots as $rid=>$slot) {
            if (!is_int($rid) || $rid<1 || !is_string($slot) || trim($slot)==='') { throw new DdssException('INVALID_INPUT'); }
        }
        foreach ($lecturerBusySlots as $lid=>$slots) {
            if (!is_int($lid) || $lid<1 || !is_array($slots)) { throw new DdssException('INVALID_INPUT'); }
            foreach ($slots as $slot) { if (!is_string($slot) || trim($slot)==='') { throw new DdssException('INVALID_INPUT'); } }
        }
    }

    public static function fromVersioned(VersionedAcademicPolicy $policy,Snapshot $snapshot,string $track,array $roles,array $maxAdditional,
        array $facultyMembership=[],array $relationshipEvidence=[],string $purpose='OPERATIONAL_ADVISORY',
        array $expertiseScores=[], array $registrationSlots=[], array $lecturerBusySlots=[]): self
    {
        $gate=$policy->admission($purpose,$snapshot->asOf);
        if (!$gate['allowed']) { throw new DdssException($gate['reason']); }
        $rules=$policy->record['parameters']['council']??[];
        if ($track==='internship' && ($rules['internship_board_required']??null)===false) { throw new DdssException('COUNCIL_NOT_APPLICABLE'); }
        if ($track!=='thesis' || !is_array($rules['thesis_roles']??null) || !is_int($rules['thesis_member_count']??null)) { throw new DdssException('POLICY_REQUIRED'); }
        $expected=$rules['thesis_roles'];$actual=array_keys($roles);sort($expected);sort($actual);
        if ($actual!==$expected || count($actual)!==$rules['thesis_member_count']) { throw new DdssException('POLICY_REQUIRED'); }
        foreach ($roles as $role=>$definition) {
            if (!is_string($definition['source_reference']??null) || trim($definition['source_reference'])==='') { throw new DdssException('CANDIDATE_ELIGIBILITY_NOT_VERIFIABLE'); }
        }
        if (($rules['secretary_faculty_membership_required']??false)===true) {
            if (!isset($roles['secretary'])) { throw new DdssException('POLICY_INVALID'); }
            foreach (Input::ids($roles['secretary']['eligible_ids']??[]) as $id) {
                $membership=$facultyMembership[$id]??[];
                if (($membership['verified']??null)!==true || ($membership['faculty_id']??null)!==$snapshot->scope->facultyId
                    || !is_string($membership['source_reference']??null) || trim($membership['source_reference'])==='') {
                    throw new DdssException('COUNCIL_MEMBERSHIP_NOT_VERIFIABLE');
                }
            }
        }
        $forbidden=($rules['supervisor_excluded_from_all_roles']??null)===true?array_keys($roles):[];
        return new self($roles,$forbidden,$maxAdditional,$policy->record['source_reference'],relationshipEvidence:$relationshipEvidence,policyProvenance:['policy'=>$policy->metadata(),'admission'=>$gate,'snapshot_id'=>$snapshot->id],expertiseScores:$expertiseScores,registrationSlots:$registrationSlots,lecturerBusySlots:$lecturerBusySlots);
    }
}
