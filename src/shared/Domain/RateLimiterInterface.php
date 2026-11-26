<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Domain;

interface RateLimiterInterface
{
    public function attempt(string $scope, string $subject, int $limit, int $windowSeconds): bool;
}
