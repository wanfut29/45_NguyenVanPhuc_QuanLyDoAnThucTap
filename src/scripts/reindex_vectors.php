<?php
/**
 * CLI Tool: High-Performance Vector Re-indexer
 * Processes Students, Lecturers, and Topics in batches using Gemini API.
 * 
 * Usage: php scripts/reindex_vectors.php [students|topics|lecturers|all]
 */

require_once __DIR__ . '/../services/AiExternalProcessingPolicy.php';
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('RESOURCE_ACCESS_DENIED'); }
try { AiExternalProcessingPolicy::requireAllowed('batch_embedding'); }
catch (DomainException $e) { fwrite(STDERR, $e->getMessage() . "\n"); exit(77); }

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/AiService.php';

if (php_sapi_name() !== 'cli') {
    die("This script must be run from the command line.\n");
}

$target = $argv[1] ?? 'all';
$ai = new AiService();
$batchSize = 25;

$provider = $ai->getProvider();
$model = env('GEMINI_EMBEDDING_MODEL', 'models/gemini-embedding-2');

echo "=== CTUT AI Vector Re-indexer ===\n";
echo "Target: " . ucfirst($target) . "\n";
echo "Provider: $provider\n";
echo "Model: $model\n\n";

$totalSuccess = 0;
$totalFailed = 0;

function processBatch($items, $type, $ai, &$totalSuccess, &$totalFailed) {
    echo "Processing batch of " . count($items) . " $type... ";
    
    $texts = [];
    foreach ($items as $item) {
        if ($type === 'topics') {
            $texts[] = $item['title'] . ". " . $item['description'];
        } elseif ($type === 'lecturers') {
            $texts[] = "Khoa " . $item['department'] . ". Chuyên môn: " . $item['expertise'];
        } elseif ($type === 'students') {
            $texts[] = "Sinh viên lớp " . ($item['class_name'] ?? 'N/A') . ". Kỹ năng: " . ($item['skills'] ?? 'Chưa cập nhật');
        }
    }

    $vectors = $ai->getBatchEmbeddings($texts);
    
    if ($vectors) {
        $count = 0;
        foreach ($items as $i => $item) {
            if (isset($vectors[$i])) {
                $vecJson = json_encode($vectors[$i]);
                if ($type === 'topics') {
                    execute("UPDATE topics SET description_vector = ? WHERE id = ?", [$vecJson, $item['id']]);
                } else {
                    execute("UPDATE users SET expertise_vector = ? WHERE id = ?", [$vecJson, $item['id']]);
                }
                $count++;
            }
        }
        $totalSuccess += $count;
        echo "Done ($count success).\n";
        return $count;
    } else {
        $totalFailed += count($items);
        echo "FAILED (API/Network Error after retries).\n";
        return 0;
    }
}

// --- 1. TOPICS ---
if ($target === 'all' || $target === 'topics') {
    $topics = fetchAll("SELECT id, title, description FROM topics WHERE description_vector IS NULL OR description_vector = ''");
    echo "\n[Topics] Found " . count($topics) . " to process.\n";
    $chunks = array_chunk($topics, $batchSize);
    foreach ($chunks as $chunk) {
        processBatch($chunk, 'topics', $ai, $totalSuccess, $totalFailed);
        // Sleep 6s để đảm bảo < 15 RPM (Google Free Tier)
        sleep(6); 
    }
}

// --- 2. LECTURERS ---
if ($target === 'all' || $target === 'lecturers') {
    $lecturers = fetchAll("SELECT id, department, expertise FROM users WHERE role = 'lecturer' AND (expertise_vector IS NULL OR expertise_vector = '')");
    echo "\n[Lecturers] Found " . count($lecturers) . " to process.\n";
    $chunks = array_chunk($lecturers, $batchSize);
    foreach ($chunks as $chunk) {
        processBatch($chunk, 'lecturers', $ai, $totalSuccess, $totalFailed);
        sleep(5);
    }
}

// --- 3. STUDENTS ---
if ($target === 'all' || $target === 'students') {
    $students = fetchAll("SELECT id, class_name, skills FROM users WHERE role = 'student' AND (expertise_vector IS NULL OR expertise_vector = '')");
    echo "\n[Students] Found " . count($students) . " to process.\n";
    $chunks = array_chunk($students, $batchSize);
    foreach ($chunks as $chunk) {
        processBatch($chunk, 'students', $ai, $totalSuccess, $totalFailed);
        sleep(5);
    }
}

echo "\n=== Sync Results ===\n";
echo "Total Success: $totalSuccess\n";
echo "Total Failed:  $totalFailed\n";
echo "Re-indexing completed.\n";
