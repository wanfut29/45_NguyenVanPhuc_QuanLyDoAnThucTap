<?php
declare(strict_types=1);

namespace SmartThesis\Modules\Profile\Domain;

final class AuthorizedProfileScope {
    public function __construct(
        public readonly string $projection,
        public readonly bool $isUnrestricted,
        public readonly array $allowedRegistrationIds = [],
        public readonly array $allowedInternshipIds = []
    ) {}
}
