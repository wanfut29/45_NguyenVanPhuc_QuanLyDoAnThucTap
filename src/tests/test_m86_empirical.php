<?php
declare(strict_types=1);
require_once __DIR__ . '/OptionalSuitePreflight.php';
protocolResearchPreflight('EXP_AI_TELEMETRY_COST.json');
putenv('SMART_THESIS_SUITE_PART=empirical');
require __DIR__ . '/test_m86_telemetry_cost.php';
