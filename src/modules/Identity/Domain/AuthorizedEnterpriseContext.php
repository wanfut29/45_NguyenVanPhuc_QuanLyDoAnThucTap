<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Identity\Domain;
/** Issued only by authoritative membership resolution; never deserialized from HTTP. */
final class AuthorizedEnterpriseContext
{
    public function __construct(public readonly int $accountId, public readonly int $enterpriseId,
        public readonly int $membershipId, public readonly string $membershipRole) {}
}
