<?php
declare(strict_types=1);
require_once __DIR__ . '/OptionalSuitePreflight.php';
protocolResearchPreflight('EXP_AI_RECOMMENDATION_BENCHMARK.json');
putenv('SMART_THESIS_SUITE_PART=empirical');
require __DIR__ . '/test_m84_recommendation_constraints.php';
