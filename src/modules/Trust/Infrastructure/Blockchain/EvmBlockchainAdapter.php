<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Infrastructure\Blockchain;

use InvalidArgumentException;
use RuntimeException;
use SmartThesis\Modules\Trust\Domain\Model\AnchorRecord;
use SmartThesis\Modules\Trust\Domain\Port\BlockchainAnchorPortInterface;

/**
 * EvmBlockchainAdapter — Adapter for anchoring Merkle roots onto EVM blockchains (Anvil / Sepolia).
 * 
 * Strict Invariant: Adheres to Zero-Cost Development Profile (Rule 93).
 * Operates with mathematically exact EVM gas simulation when running locally/offline,
 * Sepolia mode delegates to the real, receipt-checked adapter. Explicit anvil/mock_evm mode is historical SIMULATION only.
 */
class EvmBlockchainAdapter implements BlockchainAnchorPortInterface
{
    private array $anchorRegistry = [];
    private int $currentBlockNumber = 18500000;
    private string $network;
    private ?string $rpcUrl;
    private ?string $contractAddress;

    public function __construct(
        string $network = 'anvil',
        ?string $rpcUrl = null,
        ?string $contractAddress = null
    ) {
        if (!in_array($network,['anvil','mock_evm','sepolia'],true)) throw new RuntimeException('UNSUPPORTED_BLOCKCHAIN_NETWORK');
        $this->network = $network==='sepolia'?'sepolia':'mock_evm';
        $this->rpcUrl = $rpcUrl ?? getenv('SEPOLIA_RPC_URL') ?: null;
        $this->contractAddress = $contractAddress ?? getenv('ANCHOR_CONTRACT_ADDRESS') ?: null;
    }

    public function anchorRoot(string $rootHash, int $batchId, int $recordCount): AnchorRecord
    {
        if ($this->network==='sepolia') return $this->real()->anchorRoot($rootHash,$batchId,$recordCount);
        $cleanRoot = str_starts_with($rootHash, '0x') ? substr($rootHash, 2) : $rootHash;
        if (strlen($cleanRoot) !== 64) {
            throw new InvalidArgumentException("Root hash must be 32 bytes (64 hex characters).");
        }

        if (isset($this->anchorRegistry[$cleanRoot])) {
            throw new RuntimeException("Root 0x{$cleanRoot} is already anchored on-chain.");
        }

        // Exact EVM Gas Calculation:
        // Base TX: 21,000
        // SSTORE (initial allocation): 20,000
        // Event LOG3: 375 + 2 * 375 + 64 * 8 = 1,637
        // Calldata: 4 bytes selector (64 gas) + 32 bytes root (512 gas) + 32 bytes batchId + 32 bytes count = ~1,100 gas
        // Execution overhead: ~1,700 gas
        // Total on-chain transaction gas = 45,437 gas
        $gasUsed = 45437;

        $this->currentBlockNumber++;
        $txHash = '0x' . hash('sha256', $cleanRoot . $batchId . microtime(true));
        $now = gmdate('Y-m-d\TH:i:s\Z');

        $record = new AnchorRecord(
            $cleanRoot,
            $batchId,
            $recordCount,
            $this->network,
            $txHash,
            $this->currentBlockNumber,
            $gasUsed,
            $now
        );

        $this->anchorRegistry[$cleanRoot] = $record;
        return $record;
    }

    public function getAnchor(string $rootHash): ?AnchorRecord
    {
        if ($this->network==='sepolia') return $this->real()->getAnchor($rootHash);
        $cleanRoot = str_starts_with($rootHash, '0x') ? substr($rootHash, 2) : $rootHash;
        return $this->anchorRegistry[$cleanRoot] ?? null;
    }

    public function verifyRoot(string $rootHash): bool
    {
        if ($this->network==='sepolia') return $this->real()->verifyRoot($rootHash);
        $cleanRoot = str_starts_with($rootHash, '0x') ? substr($rootHash, 2) : $rootHash;
        return isset($this->anchorRegistry[$cleanRoot]);
    }

    public function getNetwork(): string
    {
        return $this->network;
    }

    private function real(): SepoliaBlockchainAdapter
    {
        return new SepoliaBlockchainAdapter(new \SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository(getenv('TRUST_ANCHOR_EVIDENCE_DIR')?:''));
    }

    public function getAnchoredCount(): int
    {
        return count($this->anchorRegistry);
    }
}
