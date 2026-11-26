<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use InvalidArgumentException;
use RuntimeException;

/**
 * Declarative registry of supported EVM Testnet / L2 / Mainnet anchor profiles.
 * Pure Domain value object; enforces fail-closed chain_id, evidence_class, and tx hash invariants.
 */
final class EvmNetworkProfile
{
    public const TIER_PUBLIC_TESTNET = 'PUBLIC_TESTNET';
    public const TIER_PUBLIC_L2_TESTNET = 'PUBLIC_L2_TESTNET';
    public const TIER_PUBLIC_L2_MAINNET = 'PUBLIC_L2_MAINNET';

    public function __construct(
        public readonly string $name,
        public readonly int $chainId,
        public readonly string $tier,
        public readonly string $explorerTxBaseUrl,
        public readonly string $evidenceClass,
        public readonly string $defaultMaxFeeWei,
        public readonly bool $mainnet
    ) {}

    /**
     * @return array<string, self>
     */
    public static function all(): array
    {
        return [
            'sepolia' => new self(
                'sepolia',
                11155111,
                self::TIER_PUBLIC_TESTNET,
                'https://sepolia.etherscan.io/tx/',
                'MEASURED_REAL_SEPOLIA',
                '1000000000000000',
                false
            ),
            'base_sepolia' => new self(
                'base_sepolia',
                84532,
                self::TIER_PUBLIC_L2_TESTNET,
                'https://sepolia.basescan.org/tx/',
                'MEASURED_REAL_BASE_SEPOLIA',
                '500000000000000',
                false
            ),
            'arbitrum_sepolia' => new self(
                'arbitrum_sepolia',
                421614,
                self::TIER_PUBLIC_L2_TESTNET,
                'https://sepolia.arbiscan.io/tx/',
                'MEASURED_REAL_ARBITRUM_SEPOLIA',
                '500000000000000',
                false
            ),
            'polygon_amoy' => new self(
                'polygon_amoy',
                80002,
                self::TIER_PUBLIC_L2_TESTNET,
                'https://amoy.polygonscan.com/tx/',
                'MEASURED_REAL_POLYGON_AMOY',
                '5000000000000000',
                false
            ),
            'base_mainnet' => new self(
                'base_mainnet',
                8453,
                self::TIER_PUBLIC_L2_MAINNET,
                'https://basescan.org/tx/',
                'MEASURED_REAL_BASE_MAINNET',
                '500000000000000',
                true
            ),
            'arbitrum_one' => new self(
                'arbitrum_one',
                42161,
                self::TIER_PUBLIC_L2_MAINNET,
                'https://arbiscan.io/tx/',
                'MEASURED_REAL_ARBITRUM_ONE',
                '500000000000000',
                true
            ),
            'polygon_pos' => new self(
                'polygon_pos',
                137,
                self::TIER_PUBLIC_L2_MAINNET,
                'https://polygonscan.com/tx/',
                'MEASURED_REAL_POLYGON_POS',
                '5000000000000000',
                true
            ),
        ];
    }

    public static function fromName(string $name): self
    {
        $key = strtolower(trim($name));
        $all = self::all();
        if (!isset($all[$key])) {
            throw new InvalidArgumentException('UNSUPPORTED_EVM_NETWORK_PROFILE');
        }

        return $all[$key];
    }

    public static function fromChainId(int $chainId): self
    {
        foreach (self::all() as $profile) {
            if ($profile->chainId === $chainId) {
                return $profile;
            }
        }

        throw new InvalidArgumentException('UNSUPPORTED_EVM_CHAIN_ID');
    }

    public function explorerTxUrl(string $txHash): string
    {
        if (preg_match('/^0x[a-fA-F0-9]{64}$/D', $txHash) !== 1) {
            throw new InvalidArgumentException('INVALID_TX_HASH');
        }

        return $this->explorerTxBaseUrl . strtolower($txHash);
    }

    /**
     * @param array<string, mixed> $e
     */
    public function assertEvidenceMatches(array $e, string $root, int $batchId, int $count): void
    {
        $cleanRoot = strtolower($root);
        if (($e['status'] ?? '') !== 'VERIFIED_ON_CHAIN'
            || ($e['chain_id'] ?? null) !== $this->chainId
            || ($e['network'] ?? '') !== $this->name
            || ($e['evidence_class'] ?? '') !== $this->evidenceClass
            || ($e['receipt_status'] ?? null) !== 1
            || ($e['root_match'] ?? false) !== true
            || ($e['batch_match'] ?? false) !== true
            || ($e['event_verified'] ?? false) !== true
            || strtolower((string) ($e['merkle_root'] ?? '')) !== '0x' . $cleanRoot
            || strtolower((string) ($e['read_back_root'] ?? '')) !== '0x' . $cleanRoot
            || ($e['batch_id'] ?? null) !== $batchId
            || ($e['record_count'] ?? null) !== $count
            || preg_match('/^0x[a-fA-F0-9]{64}$/D', (string) ($e['tx_hash'] ?? '')) !== 1
            || preg_match('/^0x[a-fA-F0-9]{40}$/D', (string) ($e['contract_address'] ?? '')) !== 1
            || !is_int($e['block_number'] ?? null)
            || $e['block_number'] <= 0
            || !ctype_digit((string) ($e['gas_used'] ?? ''))
            || (int) $e['gas_used'] <= 0
            || !is_string($e['block_timestamp'] ?? null)
            || trim((string) $e['block_timestamp']) === '') {
            throw new RuntimeException('CHAIN_MISMATCH');
        }
    }
}
