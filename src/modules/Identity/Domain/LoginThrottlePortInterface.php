<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Domain;

/**
 * Port for login brute-force throttling without leaking Infrastructure storage details into Domain/Application.
 */
interface LoginThrottlePortInterface
{
    public function isBlocked(string $ipAddress, string $identifier): bool;

    /**
     * Records a failed authentication attempt. Returns true if another attempt is still allowed, false when throttled.
     */
    public function recordFailure(string $ipAddress, string $identifier): bool;

    public function clear(string $ipAddress, string $identifier): void;
}
