<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
final readonly class Snapshot
{
    public string $id;
    public function __construct(public ScopeGrant $scope, public \DateTimeImmutable $asOf, public array $rows)
    {
        foreach (['registrations','topics','lecturers','milestones','internships','councils','skills','credentials'] as $key) {
            if (!isset($rows[$key]) || !array_is_list($rows[$key])) { throw new DdssException('DATA_UNAVAILABLE'); }
        }
        $this->id=Input::hash(['scope'=>get_object_vars($scope),'as_of'=>$asOf->format('c'),'rows'=>$rows]);
    }
    public function metadata(): array
    {
        return ['id'=>$this->id,'faculty_id'=>$this->scope->facultyId,'round_id'=>$this->scope->roundId,
            'as_of'=>$this->asOf->format('c'),'source_ref'=>$this->scope->sourceRef,'data_class'=>$this->scope->dataClass,
            'freshness'=>'SNAPSHOT'];
    }
}
