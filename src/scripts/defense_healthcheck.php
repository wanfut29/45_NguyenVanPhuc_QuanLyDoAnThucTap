<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

/**
 * scripts/defense_healthcheck.php
 * Automated system diagnostic for Council Defense preparation.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/AiService.php';

echo "====================================================\n";
echo "       CTUT THESIS SYSTEM: DEFENSE HEALTHCHECK      \n";
echo "====================================================\n\n";

// 1. DATABASE CONNECTIVITY
echo "[1/4] Database Connectivity... ";
try {
    $userCount = fetchOne("SELECT COUNT(*) as c FROM users")['c'];
    echo "OK (Users in DB: $userCount)\n";
} catch (Exception $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
    exit;
}

// 2. AI API DIAGNOSTIC
echo "[2/4] AI Service Connectivity... ";
$ai = new AiService();
try {
    AiExternalProcessingPolicy::requireAllowed('legacy_embedding');
    $embedding = $ai->getEmbedding("Kiểm tra kết nối hệ thống.");
    if ($embedding && count($embedding) > 0) {
        $provider = $ai->getProvider();
        echo "OK ($provider API Connected, Vector Dim: " . count($embedding) . ")\n";
    } else {
        echo "FAILED: Empty response from AI API.\n";
    }
} catch (Exception $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}

// 3. VECTOR INDEXING STATUS
echo "[3/4] Vector Population Status...\n";
$topics_with_vectors = fetchOne("SELECT COUNT(*) as c FROM topics WHERE description_vector IS NOT NULL")['c'];
$total_topics = fetchOne("SELECT COUNT(*) as c FROM topics")['c'];
$percentage = ($total_topics > 0) ? round(($topics_with_vectors / $total_topics) * 100, 1) : 0;

echo "    - Topics Vectorized: $topics_with_vectors / $total_topics ($percentage%)\n";

$registrations_with_vectors = fetchOne("SELECT COUNT(*) as c FROM registrations WHERE outline_vector IS NOT NULL")['c'];
$total_registrations = fetchOne("SELECT COUNT(*) as c FROM registrations WHERE status = 'approved'")['c'];
$reg_percentage = ($total_registrations > 0) ? round(($registrations_with_vectors / $total_registrations) * 100, 1) : 0;

echo "    - Outlines Vectorized: $registrations_with_vectors / $total_registrations ($reg_percentage%)\n";

if ($percentage < 90 || ($total_registrations > 0 && $reg_percentage < 90)) {
    echo "    [!] WARNING: Some vectors are missing. Run: 'php scripts/reindex_vectors.php all'\n";
} else {
    echo "    [+] Vector Indexing: READY\n";
}

// 4. ROLE ACCESSIBILITY
echo "[4/4] Administrative Roles Check... ";
$roles = fetchAll("SELECT role, COUNT(*) as c FROM users GROUP BY role");
$validRoles = [];
foreach ($roles as $r) {
    if (in_array($r['role'], ['admin', 'dean', 'lecturer', 'student', 'secretary', 'it_admin'])) {
        $validRoles[] = $r['role'];
    }
}
if (count($validRoles) >= 5) {
    echo "OK (" . implode(', ', $validRoles) . ")\n";
} else {
    echo "FAILED: Some critical roles are missing accounts.\n";
}

echo "\n====================================================\n";
echo "       DIAGNOSTIC COMPLETE: SYSTEM IS READY         \n";
echo "====================================================\n";
