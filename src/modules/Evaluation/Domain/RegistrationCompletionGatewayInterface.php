<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

/**
 * RegistrationCompletionGatewayInterface — Port for Evaluation use cases to
 * mark a registration as completed upon post-defense evaluation sign-off.
 */
interface RegistrationCompletionGatewayInterface
{
    public function completeRegistration(int $registrationId): bool;
}
