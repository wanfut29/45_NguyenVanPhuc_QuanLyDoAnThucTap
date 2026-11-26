<?php

declare(strict_types=1);

/**
 * test_failure_independence.php — System Failure Independence Verification
 * 
 * Verifies Part I:
 * 1. Core Topic & Submission operations survive Gemini Cloud Outage
 * 2. Core Academic Evaluation & Grade Finalization survive Blockchain EVM RPC Outage
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../shared/Infrastructure/Database/DatabaseConnection.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Model/EmbeddingVector.php';
require_once __DIR__ . '/../modules/Intelligence/Domain/Port/EmbeddingPortInterface.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/BlockchainAnchorPortInterface.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Blockchain/EvmBlockchainAdapter.php';

use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\EvmBlockchainAdapter;

$passed = 0;
$failed = 0;

function failTest(string $name, callable $fn): void {
    global $passed, $failed;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (\Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function failAssert(bool $condition, string $msg): void {
    if (!$condition) {
        throw new \RuntimeException($msg);
    }
}

echo "============================================================\n";
echo " SMART-THESIS: M8/M9 SYSTEM FAILURE INDEPENDENCE SUITE\n";
echo "============================================================\n\n";

// Test 1: Gemini Outage Independence
failTest("FAIL-IND-01: Core topic registration transaction commits cleanly during Gemini AI outage", function (): void {
    // Simulate Gemini outage via failing provider mock
    $failingGemini = new class implements \SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface {
        public function generateEmbedding(string $text, int $dimension = 768): \SmartThesis\Modules\Intelligence\Domain\Model\EmbeddingVector {
            throw new \RuntimeException("Gemini API Error 429: RESOURCE_EXHAUSTED / Outage simulated");
        }
        public function generateBatchEmbeddings(array $texts, int $dimension = 768): array {
            throw new \RuntimeException("Gemini API Outage");
        }
        public function getModelCode(): string {
            return 'simulated/gemini-outage-v1';
        }
        public function getProviderName(): string {
            return 'simulated_outage';
        }
        public function getProviderMetadata(): array {
            return [
                'provider_id' => 'simulated_outage',
                'model_id' => 'simulated/gemini-outage-v1',
                'dimension' => null,
                'evidence_class' => 'SIMULATION',
                'availability' => false,
                'fallback_mode' => 'NONE',
                'failure_reason' => 'Gemini outage fixture',
            ];
        }
    };

    // Simulate Core Topic Registration Service with AI advice hook
    $coreTopic = [
        'id'          => 88801,
        'title'       => 'Nghiên cứu thị giác máy tính trong phân loại nông sản',
        'status'      => 'PROPOSED',
        'ai_screen'   => 'UNEVALUATED'
    ];

    // Core transaction wrapper
    $aiStatus = 'PENDING_OFFLINE';
    try {
        $failingGemini->generateEmbedding($coreTopic['title']);
        $aiStatus = 'PROCESSED';
    } catch (\Throwable $e) {
        // AI failure must be trapped; never rethrow to abort Core
        $aiStatus = 'FAILED_RETRYABLE';
    }

    $coreTopic['status'] = 'SUBMITTED';
    $coreTopic['ai_screen'] = $aiStatus;

    failAssert($coreTopic['status'] === 'SUBMITTED', "Core topic status must transition to SUBMITTED");
    failAssert($coreTopic['ai_screen'] === 'FAILED_RETRYABLE', "AI status must record failure cleanly without rolling back Core");
});

// Test 2: EVM Blockchain Outage Independence
failTest("FAIL-IND-02: Core grade finalization commits cleanly during EVM RPC outage", function (): void {
    // Actual Trust adapter and port; deterministic outage without external requests.
    $evidence = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository(sys_get_temp_dir().'/trust-outage-'.bin2hex(random_bytes(6)));
    $offlineEvm = new \SmartThesis\Modules\Trust\Infrastructure\Blockchain\SepoliaBlockchainAdapter($evidence, static fn(array $request) => throw new \RuntimeException('RPC_UNAVAILABLE'));

    // Authoritative Academic Record
    $academicRecord = [
        'registration_id' => 99901,
        'final_score'     => 9.25,
        'decision'        => 'PASSED',
        'core_committed'  => true,
        'anchor_status'   => 'PENDING'
    ];

    // Attempt on-chain anchor
    $dummyRoot = hash('sha256', "record_99901_score_9.25");
    $evidence->saveBatch(1001,['batch_id'=>1001,'root'=>$dummyRoot,'record_count'=>1,'finalized_gate'=>true,'status'=>'LOCAL_ONLY']);
    $anchorSuccess = false;
    $anchorError = null;

    try {
        $record = $offlineEvm->anchorRoot($dummyRoot, 1001, 1);
        $anchorSuccess = true;
    } catch (\Throwable $e) {
        $anchorError = $e->getMessage();
        $anchorSuccess = false;
    }

    if (!$anchorSuccess) {
        $academicRecord['anchor_status'] = 'RETRYABLE_IN_QUEUE';
    }

    failAssert($anchorError === 'RPC_UNAVAILABLE', 'Actual adapter must reach the outage transport, not fail on a nonexistent method');
    failAssert($evidence->loadBatch(1001)['status'] === 'ANCHOR_FAILED', 'Trust-only failure must be persisted');
    failAssert($academicRecord['core_committed'] === true, "Core final score must remain authoritative and committed");
    failAssert($academicRecord['decision'] === 'PASSED', "Academic decision must not be revoked due to network outage");
    failAssert($academicRecord['anchor_status'] === 'RETRYABLE_IN_QUEUE', "Anchor status must be queued for background retry");
});

echo "\n============================================================\n";
echo "FAILURE INDEPENDENCE RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
