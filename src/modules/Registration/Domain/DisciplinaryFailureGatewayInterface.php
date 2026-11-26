<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

use SmartThesis\Shared\Domain\Result;

interface DisciplinaryFailureGatewayInterface
{
    public function apply(int $registrationId, int $actorId, string $reason): Result;
}
