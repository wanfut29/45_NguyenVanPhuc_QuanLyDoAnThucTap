<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use InvalidArgumentException;

/**
 * MerkleTree — Cryptographic Binary Merkle Tree for Credential Batching.
 * 
 * Strict Invariants:
 * - Deterministic leaf ordering.
 * - Handles odd counts by duplicating the final node at each level.
 * - Generates logarithmic-depth inclusion proofs (O(log N)).
 */
final class MerkleTree
{
    /**
     * @var array<int, array<int, string>>
     */
    private array $levels = [];

    /**
     * @param string[] $leafHashes
     */
    public function __construct(private readonly array $leafHashes)
    {
        if (!array_is_list($leafHashes)) throw new InvalidArgumentException("Leaf hashes must be a list.");
        if (empty($leafHashes)) {
            throw new InvalidArgumentException("Cannot construct Merkle tree from empty leaf list.");
        }

        foreach ($leafHashes as $idx => $hash) {
            if (!is_string($hash) || !preg_match('/^[a-f0-9]{64}$/D', $hash)) {
                throw new InvalidArgumentException("Invalid hex SHA-256 leaf hash at index {$idx}: {$hash}");
            }
        }

        $this->buildTree();
    }

    public function getRoot(): string
    {
        $topLevel = end($this->levels);
        return $topLevel[0];
    }

    public function getLeafCount(): int
    {
        return count($this->leafHashes);
    }

    public function getDepth(): int
    {
        return count($this->levels) - 1;
    }

    /**
     * Generates a cryptographic inclusion proof for a leaf at the given index.
     */
    public function getProof(int $leafIndex): MerkleProof
    {
        if ($leafIndex < 0 || $leafIndex >= count($this->leafHashes)) {
            throw new InvalidArgumentException("Leaf index {$leafIndex} out of bounds (0 to " . (count($this->leafHashes) - 1) . ").");
        }

        $leafHash = $this->leafHashes[$leafIndex];
        $path = [];
        $currentIndex = $leafIndex;

        // Traverse up each level (excluding root)
        for ($lvl = 0; $lvl < count($this->levels) - 1; $lvl++) {
            $level = $this->levels[$lvl];
            $isRightChild = ($currentIndex % 2 === 1);
            $siblingIndex = $isRightChild ? ($currentIndex - 1) : ($currentIndex + 1);

            // Handle edge case where sibling was duplicated
            if ($siblingIndex >= count($level)) {
                $siblingIndex = $currentIndex;
            }

            $path[] = [
                'sibling'   => $level[$siblingIndex],
                'direction' => $isRightChild ? 'left' : 'right',
            ];

            $currentIndex = (int)floor($currentIndex / 2);
        }

        return new MerkleProof($leafHash, $this->getRoot(), $path, $leafIndex);
    }

    private function buildTree(): void
    {
        $currentLevel = array_values($this->leafHashes);
        $this->levels[] = $currentLevel;

        while (count($currentLevel) > 1) {
            $nextLevel = [];
            $levelCount = count($currentLevel);

            for ($i = 0; $i < $levelCount; $i += 2) {
                $left = $currentLevel[$i];
                $right = ($i + 1 < $levelCount) ? $currentLevel[$i + 1] : $currentLevel[$i];

                $combined = hex2bin($left) . hex2bin($right);
                $parentHash = hash('sha256', $combined);
                $nextLevel[] = $parentHash;
            }

            $this->levels[] = $nextLevel;
            $currentLevel = $nextLevel;
        }
    }
}
