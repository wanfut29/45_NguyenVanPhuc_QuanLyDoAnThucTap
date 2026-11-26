<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Registration\Domain\GaleShapleyMatcher;

/**
 * services/StableMarriageMatcher.php
 *
 * Legacy Adapter cho thuật toán Gale-Shapley (Stable Marriage Problem).
 * Kế thừa trực tiếp từ Domain Service GaleShapleyMatcher của Registration Module (M5.4).
 * Duy trì 100% khả năng tương thích ngược cho các bộ test và caller kế thừa.
 */
class StableMarriageMatcher extends GaleShapleyMatcher
{
}


