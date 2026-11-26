<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Domain;

/**
 * SubmissionStatusGatewayInterface — Port for Defense application use cases to
 * query final submission approval status without coupling to Submission Presentation layer.
 */
interface SubmissionStatusGatewayInterface
{
    public function isFinalSubmissionApproved(int $registrationId): bool;
}
