<?php

declare(strict_types=1);

/**
 * Disabled compatibility tombstone for an unowned CLI-only prototype.
 * The HTTP endpoint is fail-closed; no academic or enterprise mutation remains here.
 */
final class B2BPortalService
{
    public function approveInternship(int $studentId, int $enterpriseId, int $registrationId): bool
    {
        throw new LogicException('Legacy B2B approval prototype is retired; use an authorized canonical workflow.');
    }

    public function registerEnterprise(string $name, string $taxCode, string $email): int
    {
        throw new LogicException('Legacy enterprise registration prototype is retired.');
    }
}
