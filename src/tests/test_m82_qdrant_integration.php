<?php
declare(strict_types=1);
require_once __DIR__ . '/OptionalSuitePreflight.php';
protocolQdrantPreflight();
putenv('SMART_THESIS_SUITE_PART=qdrant');
require __DIR__ . '/test_m82_intelligence_boundaries.php';
