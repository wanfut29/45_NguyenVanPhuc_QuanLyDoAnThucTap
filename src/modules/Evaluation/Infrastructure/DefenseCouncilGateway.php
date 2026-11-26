<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Infrastructure;

use SmartThesis\Modules\Defense\Presentation\DefenseBridge;
use SmartThesis\Modules\Evaluation\Domain\DefenseCouncilGatewayInterface;

final class DefenseCouncilGateway implements DefenseCouncilGatewayInterface
{
    public function isLecturerInCouncil(int $registrationId, int $lecturerId): bool
    {
        return DefenseBridge::isLecturerInCouncil($registrationId, $lecturerId);
    }

    public function getDefenseSessionByRegistration(int $registrationId): ?array
    {
        return DefenseBridge::getDefenseSessionByRegistration($registrationId);
    }
}
