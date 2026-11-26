<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Domain;
interface ProfileAccessQueryInterface {
    /** @return array{id:int,role:string}|null */
    public function findActiveActor(int $actorId): ?array;
    /** @return array{registrations:int[], internships:int[]} */
    public function getSupervisedScopes(int $lecturerId,int $studentId): array;
}
