<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use InvalidArgumentException;

/**
 * MerkleProof — Self-contained inclusion proof for an academic credential leaf.
 */
final class MerkleProof
{
    /**
     * @param array<int, array{sibling: string, direction: string}> $path
     */
    public function __construct(
        private readonly string $leafHash,
        private readonly string $rootHash,
        private readonly array $path,
        private readonly int $leafIndex
    ) {
        foreach ([$this->leafHash,$this->rootHash] as $hash) {
            if (!preg_match('/^[a-f0-9]{64}$/D',$hash)) throw new InvalidArgumentException('Invalid SHA-256 proof hash');
        }
        if ($this->leafIndex<0 || !array_is_list($this->path) || count($this->path)>63) {
            throw new InvalidArgumentException('Invalid proof path/index');
        }
        foreach ($this->path as $step) {
            if (!is_array($step) || count($step)!==2 || !isset($step['sibling'],$step['direction'])
                || !is_string($step['sibling']) || !preg_match('/^[a-f0-9]{64}$/D',$step['sibling'])
                || !in_array($step['direction'],['left','right'],true)) {
                throw new InvalidArgumentException('Invalid proof sibling/direction');
            }
        }
    }

    public function getLeafHash(): string
    {
        return $this->leafHash;
    }

    public function getRootHash(): string
    {
        return $this->rootHash;
    }

    /**
     * @return array<int, array{sibling: string, direction: string}>
     */
    public function getPath(): array
    {
        return $this->path;
    }

    public function getLeafIndex(): int
    {
        return $this->leafIndex;
    }

    /**
     * Verifies whether the leaf hash evaluates to the expected root hash given the proof path.
     */
    public function verify(): bool
    {
        $current = $this->leafHash;
        $index = $this->leafIndex;

        foreach ($this->path as $step) {
            $sibling = $step['sibling'];
            $direction = $step['direction'];
            if ($direction !== ($index % 2 === 1 ? 'left' : 'right')) return false;
            $index = intdiv($index, 2);

            if ($direction === 'right') {
                $combined = hex2bin($current) . hex2bin($sibling);
            } elseif ($direction === 'left') {
                $combined = hex2bin($sibling) . hex2bin($current);
            } else {
                return false;
            }

            $current = hash('sha256', $combined);
        }

        return $index === 0 && hash_equals($this->rootHash, $current);
    }

    public function toArray(): array
    {
        return [
            'leaf_hash'  => $this->leafHash,
            'root_hash'  => $this->rootHash,
            'leaf_index' => $this->leafIndex,
            'path_depth' => count($this->path),
            'path'       => $this->path,
        ];
    }
}
