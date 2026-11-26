<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Port;

use SmartThesis\Modules\Trust\Domain\Model\AnchorRecord;

/**
 * BlockchainAnchorPortInterface — Port for anchoring cryptographic roots onto public EVM blockchains.
 */
interface BlockchainAnchorPortInterface
{
    /**
     * Anchors a Merkle root hash on-chain with batch metadata.
     */
    public function anchorRoot(string $rootHash, int $batchId, int $recordCount): AnchorRecord;

    /**
     * Retrieves an on-chain anchor record by its root hash.
     */
    public function getAnchor(string $rootHash): ?AnchorRecord;

    /**
     * Verifies if a given root hash has been anchored on-chain.
     */
    public function verifyRoot(string $rootHash): bool;

    /**
     * Returns the target network identifier (e.g. 'anvil', 'sepolia', 'mock_evm').
     */
    public function getNetwork(): string;
}
