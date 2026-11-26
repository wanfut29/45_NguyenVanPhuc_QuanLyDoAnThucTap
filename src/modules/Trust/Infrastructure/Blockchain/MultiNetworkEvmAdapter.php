<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Infrastructure\Blockchain;

use Closure;
use InvalidArgumentException;
use RuntimeException;
use SmartThesis\Modules\Trust\Domain\Model\AnchorRecord;
use SmartThesis\Modules\Trust\Domain\Model\EvmNetworkProfile;
use SmartThesis\Modules\Trust\Domain\Port\AnchorEvidenceRepositoryInterface;
use SmartThesis\Modules\Trust\Domain\Port\ChainEvidencePortInterface;
use Throwable;

/**
 * Multi-network EVM adapter supporting Sepolia L1 testnet and declarative L2/Mainnet target profiles.
 * Preserves fail-closed receipt verification, CLI-only anchoring, and mainnet authorization lock.
 */
final class MultiNetworkEvmAdapter implements ChainEvidencePortInterface
{
    private readonly Closure $client;

    public function __construct(
        private readonly AnchorEvidenceRepositoryInterface $repository,
        private readonly EvmNetworkProfile $profile,
        ?callable $client = null,
        private readonly bool $allowMainnetAnchoring = false
    ) {
        $this->client = Closure::fromCallable($client ?? [new NodeSepoliaClient(), 'call']);
    }

    public function getNetwork(): string
    {
        return $this->profile->name;
    }

    public function getProfile(): EvmNetworkProfile
    {
        return $this->profile;
    }

    public function anchorRoot(string $rootHash, int $batchId, int $recordCount): AnchorRecord
    {
        if (PHP_SAPI !== 'cli') {
            throw new RuntimeException('ANCHOR_CLI_ONLY');
        }
        if ($this->profile->mainnet && !$this->allowMainnetAnchoring) {
            throw new RuntimeException('MAINNET_ANCHORING_NOT_AUTHORIZED');
        }
        if (preg_match('/^[a-f0-9]{64}$/D', $rootHash) !== 1 || $batchId <= 0 || $recordCount <= 0) {
            throw new InvalidArgumentException('INVALID_ANCHOR');
        }

        return $this->repository->withLock(function () use ($rootHash, $batchId, $recordCount): AnchorRecord {
            $batch = $this->repository->loadBatch($batchId);
            if (!$batch || ($batch['finalized_gate'] ?? false) !== true) {
                throw new RuntimeException('TRUST_FACT_NOT_FINALIZED');
            }
            if ($batch['root'] !== $rootHash || $batch['record_count'] !== $recordCount) {
                throw new RuntimeException('ANCHOR_CONFLICT');
            }

            $batch['status'] = 'ANCHOR_PENDING';
            $this->repository->saveBatch($batchId, $batch);

            try {
                $evidence = ($this->client)([
                    'operation' => 'anchor',
                    'network' => $this->profile->name,
                    'expected_chain_id' => $this->profile->chainId,
                    'root' => $rootHash,
                    'batch_id' => $batchId,
                    'record_count' => $recordCount,
                    'journal' => $this->repository->transactionPath($batchId),
                ]);

                $record = $this->toRecord($evidence, $rootHash, $batchId, $recordCount);
                $batch['status'] = 'VERIFIED_ON_CHAIN';
                $batch['evidence'] = $evidence;
                $this->repository->saveBatch($batchId, $batch);

                return $record;
            } catch (Throwable $e) {
                $batch['status'] = str_contains($e->getMessage(), 'PENDING')
                    ? 'ANCHOR_PENDING'
                    : ($e->getMessage() === 'ANCHOR_CONFLICT' ? 'ANCHOR_CONFLICT' : 'ANCHOR_FAILED');
                $this->repository->saveBatch($batchId, $batch);
                throw $e;
            }
        });
    }

    public function evidence(string $root): ?array
    {
        $batch = $this->repository->loadRoot($root);
        if (!$batch || !isset($batch['evidence'])) {
            return null;
        }

        $evidence = ($this->client)([
            'operation' => 'verify',
            'network' => $this->profile->name,
            'expected_chain_id' => $this->profile->chainId,
            'root' => $root,
            'batch_id' => $batch['batch_id'],
            'record_count' => $batch['record_count'],
            'journal' => $this->repository->transactionPath($batch['batch_id']),
        ]);

        if (($evidence['status'] ?? '') === 'NOT_ANCHORED') {
            throw new RuntimeException('CHAIN_MISMATCH');
        }

        $this->profile->assertEvidenceMatches($evidence, $root, (int) $batch['batch_id'], (int) $batch['record_count']);

        $saved = $batch['evidence'];
        foreach (['tx_hash', 'contract_address', 'block_hash'] as $key) {
            if (strtolower((string) ($saved[$key] ?? '')) !== strtolower((string) ($evidence[$key] ?? ''))) {
                throw new RuntimeException('CHAIN_MISMATCH');
            }
        }

        return $evidence;
    }

    public function getAnchor(string $rootHash): ?AnchorRecord
    {
        $evidence = $this->evidence($rootHash);
        if ($evidence === null) {
            return null;
        }

        return $this->toRecord(
            $evidence,
            $rootHash,
            (int) $evidence['batch_id'],
            (int) $evidence['record_count']
        );
    }

    public function verifyRoot(string $rootHash): bool
    {
        return $this->getAnchor($rootHash) !== null;
    }

    /**
     * @param array<string, mixed> $evidence
     */
    private function toRecord(array $evidence, string $root, int $batchId, int $count): AnchorRecord
    {
        $this->profile->assertEvidenceMatches($evidence, $root, $batchId, $count);

        return new AnchorRecord(
            $root,
            $batchId,
            $count,
            $this->profile->name,
            (string) $evidence['tx_hash'],
            (int) $evidence['block_number'],
            (int) $evidence['gas_used'],
            (string) $evidence['block_timestamp']
        );
    }
}
