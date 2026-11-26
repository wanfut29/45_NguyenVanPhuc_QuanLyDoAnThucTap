<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

enum TimestampVerificationStatus: string
{
    case NOT_REQUESTED = 'NOT_REQUESTED';
    case PENDING = 'PENDING';
    case VERIFIED = 'VERIFIED';
    case FAILED = 'FAILED';
    case UNVERIFIED = 'UNVERIFIED';
}
