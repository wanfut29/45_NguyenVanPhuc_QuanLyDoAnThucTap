<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
/** Policy objects and reviewed GPA values are server inputs, never browser authority. */
final readonly class SimulationRequest
{
    public function __construct(public string $kind, public array $parameters, public string $sourceRef,
        public ?WorkloadPolicy $baselineWorkload=null, public ?CouncilPolicy $baselineCouncil=null,
        public ?CouncilPolicy $simulatedCouncil=null, public array $reviewedGpa=[], public ?VersionedAcademicPolicy $academicPolicy=null)
    {
        Input::reference($sourceRef);
        $keys=match($kind) {
            'quota'=>['quotas'], 'eligibility'=>['minimum_gpa'],
            'council_structure'=>['registration_ids'], 'redistribution'=>['from_lecturer_id','quotas','eligible_ids'],
            default=>throw new DdssException('INVALID_INPUT')
        };
        $actual=array_keys($parameters);sort($actual);sort($keys);if ($actual!==$keys) { throw new DdssException('INVALID_INPUT'); }
        foreach ($reviewedGpa as $student=>$value) {
            if (!is_int($student) || $student<1 || Input::number($value)>4) { throw new DdssException('INVALID_INPUT'); }
        }
    }
}
