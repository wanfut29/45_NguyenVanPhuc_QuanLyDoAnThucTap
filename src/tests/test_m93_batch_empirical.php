<?php
declare(strict_types=1);
require_once __DIR__ . '/OptionalSuitePreflight.php';
protocolResearchPreflight('EXP_TRUST_BATCH_SCALING.json', 'trust');
putenv('SMART_THESIS_SUITE_PART=batch');
require __DIR__ . '/test_m93_trust_benchmarks.php';
