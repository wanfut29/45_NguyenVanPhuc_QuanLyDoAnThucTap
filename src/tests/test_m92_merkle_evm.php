<?php

declare(strict_types=1);

/**
 * test_m92_merkle_evm.php — Automated Test Suite for M9.2
 * 
 * Verifies:
 * - Binary Merkle Tree construction & root determinism
 * - Inclusion proof generation and O(log N) verification
 * - EVM Blockchain Adapter gas accounting and state transition
 * - Idempotency & immutability invariants (No duplicate root anchoring)
 * - Solidity contract source existence and syntax structure
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/AnchorRecord.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/MerkleProof.php';
require_once __DIR__ . '/../modules/Trust/Domain/Model/MerkleTree.php';
require_once __DIR__ . '/../modules/Trust/Domain/Port/BlockchainAnchorPortInterface.php';
require_once __DIR__ . '/../modules/Trust/Infrastructure/Blockchain/EvmBlockchainAdapter.php';

use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Domain\Model\MerkleTree;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\EvmBlockchainAdapter;

$passed = 0;
$failed = 0;

function m92test(string $name, callable $fn): void {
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

function m92assert(bool $condition, string $msg): void {
    if (!$condition) {
        throw new \RuntimeException($msg);
    }
}

echo "============================================================\n";
echo " SMART-THESIS: M9.2 MERKLE TREE & EVM ANCHOR TEST SUITE\n";
echo "============================================================\n\n";

m92test("M9.2-01: MerkleTree builds correct binary tree and root for even and odd leaf counts", function (): void {
    // 3 leaves (odd count)
    $leaves = [
        hash('sha256', 'doc_1'),
        hash('sha256', 'doc_2'),
        hash('sha256', 'doc_3'),
    ];
    $tree = new MerkleTree($leaves);
    $root = $tree->getRoot();

    m92assert(strlen($root) === 64, "Root must be 64-char hex string");
    m92assert($tree->getLeafCount() === 3, "Leaf count must be 3");
    m92assert($tree->getDepth() === 2, "Depth for 3 leaves must be 2");

    // Reconstructing with identical leaves yields identical root
    $tree2 = new MerkleTree($leaves);
    m92assert($tree2->getRoot() === $root, "Root must be 100% deterministic");
});

m92test("M9.2-02: MerkleProof successfully verifies inclusion off-chain in O(log N) time", function (): void {
    $leaves = [];
    for ($i = 0; $i < 16; $i++) {
        $leaves[] = hash('sha256', "leaf_data_{$i}");
    }
    $tree = new MerkleTree($leaves);
    $root = $tree->getRoot();

    // Verify all 16 proofs
    for ($i = 0; $i < 16; $i++) {
        $proof = $tree->getProof($i);
        m92assert($proof->getLeafHash() === $leaves[$i], "Leaf hash in proof must match");
        m92assert($proof->getRootHash() === $root, "Root hash in proof must match");
        m92assert(count($proof->getPath()) === 4, "Path depth for 16 leaves must be 4");
        m92assert($proof->verify() === true, "Proof for leaf {$i} must verify");
    }
});

m92test("M9.2-03: Corrupted sibling hash in MerkleProof fails verification", function (): void {
    $leaves = [
        hash('sha256', 'leaf_A'),
        hash('sha256', 'leaf_B'),
        hash('sha256', 'leaf_C'),
        hash('sha256', 'leaf_D'),
    ];
    $tree = new MerkleTree($leaves);
    $proof = $tree->getProof(1);

    $badPath = $proof->getPath();
    $badPath[0]['sibling'] = hash('sha256', 'corrupted_sibling');
    $badProof = new MerkleProof($proof->getLeafHash(), $proof->getRootHash(), $badPath, 1);

    m92assert($badProof->verify() === false, "Corrupted proof must fail verification");
});

m92test("M9.2-04: EvmBlockchainAdapter records anchor and calculates exact EVM gas", function (): void {
    $adapter = new EvmBlockchainAdapter('anvil');
    $root = hash('sha256', 'test_merkle_root_2026');

    $anchor = $adapter->anchorRoot($root, 42, 100);
    m92assert($anchor->getRootHash() === $root, "Anchored root hash must match");
    m92assert($anchor->getBatchId() === 42, "Batch ID must match");
    m92assert($anchor->getRecordCount() === 100, "Record count must be 100");
    m92assert($anchor->getGasUsed() === 45437, "Total gas must equal exact simulated EVM gas 45,437");
    m92assert($anchor->getAmortizedGas() === 454.37, "Amortized gas for N=100 must be 454.37 gas");
    m92assert(str_starts_with($anchor->getTxHash(), '0x'), "Tx hash must be 0x-prefixed hex");

    // Verification check
    m92assert($adapter->verifyRoot($root) === true, "Root must be verified as anchored");
    m92assert($adapter->verifyRoot(hash('sha256', 'unanchored')) === false, "Unanchored root must return false");
});

m92test("M9.2-05: EvmBlockchainAdapter enforces immutability by rejecting duplicate root anchoring", function (): void {
    $adapter = new EvmBlockchainAdapter('anvil');
    $root = hash('sha256', 'immutable_root');

    $adapter->anchorRoot($root, 1, 10);
    
    $threw = false;
    try {
        $adapter->anchorRoot($root, 2, 10); // Attempt duplicate anchor
    } catch (\Throwable $e) {
        $threw = true;
    }
    m92assert($threw === true, "Duplicate anchor must throw exception to preserve immutability");
});

m92test("M9.2-06: AcademicAnchor.sol contract source exists and implements required interface", function (): void {
    $solPath = dirname(__DIR__) . '/modules/Trust/Infrastructure/Blockchain/AcademicAnchor.sol';
    m92assert(file_exists($solPath), "AcademicAnchor.sol must exist");

    $code = file_get_contents($solPath);
    m92assert(str_contains($code, 'contract AcademicAnchor'), "Contract definition must exist");
    m92assert(str_contains($code, 'function anchorRoot'), "anchorRoot function must exist");
    m92assert(str_contains($code, 'function verifyProof'), "verifyProof function must exist");
    m92assert(str_contains($code, 'event RootAnchored'), "RootAnchored event must exist");
});

echo "\n============================================================\n";
echo "M9.2 MERKLE TREE & EVM ANCHOR RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "============================================================\n";

if ($failed > 0) {
    exit(1);
}
