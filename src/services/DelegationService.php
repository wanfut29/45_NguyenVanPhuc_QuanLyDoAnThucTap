<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;

/** @deprecated Thin adapter to the Registration supervisor-transfer use case. */
final class DelegationService
{
    public function transferRegistration($registration_id, $new_lecturer_id, $force_bypass_quota = false, $actor_id = null)
    {
        $resolvedActorId = $actor_id !== null
            ? (int)$actor_id
            : (int)(function_exists('currentUser') ? (currentUser() ?? 0) : ($_SESSION['user_id'] ?? 0));
        $result = RegistrationBridge::transferSupervisor((int)$registration_id, (int)$new_lecturer_id, $resolvedActorId, (bool)$force_bypass_quota);
        if ($result->isFailure()) {
            throw new RuntimeException($result->getMessage());
        }
        return true;
    }
}
