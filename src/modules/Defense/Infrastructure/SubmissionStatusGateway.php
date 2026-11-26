<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Infrastructure;

use SmartThesis\Modules\Defense\Domain\SubmissionStatusGatewayInterface;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;

final class SubmissionStatusGateway implements SubmissionStatusGatewayInterface
{
    public function isFinalSubmissionApproved(int $registrationId): bool
    {
        return SubmissionBridge::isFinalSubmissionApproved($registrationId);
    }
}
