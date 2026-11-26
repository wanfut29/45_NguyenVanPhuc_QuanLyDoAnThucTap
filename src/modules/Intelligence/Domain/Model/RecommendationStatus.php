<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

/**
 * RecommendationStatus — Domain enum for candidate recommendation viability.
 */
final class RecommendationStatus
{
    public const ACTIONABLE          = 'ACTIONABLE';
    public const INELIGIBLE          = 'INELIGIBLE';
    public const SLOTS_FULL          = 'SLOTS_FULL';
    public const ALREADY_REGISTERED  = 'ALREADY_REGISTERED';
    public const INSUFFICIENT_DATA   = 'INSUFFICIENT_DATA';
    public const RESTRICTED_SCOPE    = 'RESTRICTED_SCOPE';
}
