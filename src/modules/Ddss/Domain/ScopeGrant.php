<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
/** Construct only from an independently reviewed server-side authority registry. */
final readonly class ScopeGrant
{
    public array $registrationIds;
    public array $topicIds;
    public array $lecturerIds;
    public function __construct(public int $actorId, public int $facultyId, public int $roundId,
        array $registrationIds, array $topicIds, array $lecturerIds, public string $sourceRef, public string $dataClass)
    {
        Input::id($actorId); Input::id($facultyId); Input::id($roundId); Input::reference($sourceRef);
        if (!in_array($dataClass, ['VERIFIED_SYNTHETIC','VERIFIED_INSTITUTIONAL'], true)) { throw new DdssException('INVALID_INPUT'); }
        $this->registrationIds=Input::ids($registrationIds); $this->topicIds=Input::ids($topicIds); $this->lecturerIds=Input::ids($lecturerIds);
    }
}
