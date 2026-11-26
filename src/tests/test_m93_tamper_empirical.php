<?php
declare(strict_types=1);
require_once __DIR__ . '/OptionalSuitePreflight.php';
protocolResearchPreflight('EXP_TRUST_TAMPER_SUITE.json', 'trust');
putenv('SMART_THESIS_SUITE_PART=tamper');
require __DIR__ . '/test_m93_trust_benchmarks.php';
