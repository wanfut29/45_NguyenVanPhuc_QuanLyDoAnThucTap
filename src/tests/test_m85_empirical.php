<?php
declare(strict_types=1);
require_once __DIR__ . '/OptionalSuitePreflight.php';
protocolResearchPreflight('EXP_ALLOCATION_BENCHMARK.json');
putenv('SMART_THESIS_SUITE_PART=empirical');
require __DIR__ . '/test_m85_allocation_benchmarks.php';
