<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use InvalidArgumentException;

/**
 * AnchorRecord — Immutable on-chain anchor record representation.
 */
final class AnchorRecord
{
    public function __construct(
        private readonly string $rootHash,
        private readonly int $batchId,
        private readonly int $recordCount,
        private readonly string $network,
        private readonly string $txHash,
        private readonly int $blockNumber,
        private readonly int $gasUsed,
        private readonly string $timestamp
    ) {
        if (strlen($this->rootHash) !== 64) {
            throw new InvalidArgumentException("Root hash must be 64-char hex string.");
        }
        if ($this->recordCount <= 0) {
            throw new InvalidArgumentException("Record count must be positive.");
        }
        if ($this->gasUsed < 0) {
            throw new InvalidArgumentException("Gas used cannot be negative.");
        }
    }

    public function getRootHash(): string
    {
        return $this->rootHash;
    }

    public function getBatchId(): int
    {
        return $this->batchId;
    }

    public function getRecordCount(): int
    {
        return $this->recordCount;
    }

    public function getNetwork(): string
    {
        return $this->network;
    }

    public function getTxHash(): string
    {
        return $this->txHash;
    }

    public function getBlockNumber(): int
    {
        return $this->blockNumber;
    }

    public function getGasUsed(): int
    {
        return $this->gasUsed;
    }

    public function getTimestamp(): string
    {
        return $this->timestamp;
    }

    public function getAmortizedGas(): float
    {
        return round($this->gasUsed / $this->recordCount, 2);
    }

    public function toArray(): array
    {
        return [
            'root_hash'      => $this->rootHash,
            'batch_id'       => $this->batchId,
            'record_count'   => $this->recordCount,
            'network'        => $this->network,
            'tx_hash'        => $this->txHash,
            'block_number'   => $this->blockNumber,
            'gas_used'       => $this->gasUsed,
            'amortized_gas'  => $this->getAmortizedGas(),
            'timestamp'      => $this->timestamp,
        ];
    }
}
