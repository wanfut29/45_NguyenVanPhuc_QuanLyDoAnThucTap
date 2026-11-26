<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

interface GradeActorGatewayInterface
{
    /** Return the single active role stored for this actor, or null. */
    public function getActiveRole(int $actorId): ?string;
}