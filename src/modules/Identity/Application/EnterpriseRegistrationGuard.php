<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Identity\Application;

use SmartThesis\Shared\Domain\RateLimiterInterface;

final class EnterpriseRegistrationGuard
{
    public function __construct(private readonly RateLimiterInterface $rateLimiter) {}

    public function allow(string $ipAddress, string $email, string $browserKey): bool
    {
        $email = strtolower(trim($email));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        return $this->rateLimiter->attempt('enterprise-register-ip', $ipAddress, 5, 3600)
            && $this->rateLimiter->attempt('enterprise-register-browser', $browserKey, 5, 3600)
            && $this->rateLimiter->attempt('enterprise-register-email', $email, 2, 3600);
    }
}
