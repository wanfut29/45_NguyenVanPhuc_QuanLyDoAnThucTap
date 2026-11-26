<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Port;

use SmartThesis\Modules\Trust\Domain\Model\TimestampEvidence;

interface TrustedTimestampPortInterface
{
    public function timestampSha256(string $messageImprintHex, string $targetVersion): TimestampEvidence;

    public function verifyResponseDer(string $rawResponseDer, string $expectedMessageImprintHex): bool;
}
