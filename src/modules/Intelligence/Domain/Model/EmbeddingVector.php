<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

use InvalidArgumentException;

/**
 * EmbeddingVector — Value object encapsulating a dense mathematical vector.
 */
final class EmbeddingVector
{
    /**
     * @param float[] $values
     */
    public function __construct(
        private readonly array $values,
        private readonly int $dimension,
        private readonly string $modelCode
    ) {
        if (count($this->values) !== $this->dimension) {
            throw new InvalidArgumentException(
                sprintf("Vector dimensions mismatch: expected %d, got %d", $this->dimension, count($this->values))
            );
        }
        foreach ($this->values as $v) {
            if ((!is_int($v) && !is_float($v)) || !is_finite((float)$v)) {
                throw new InvalidArgumentException('Vector values must be finite numeric scalars.');
            }
        }
        if (!array_is_list($this->values)) { throw new InvalidArgumentException('Vector must be a list.'); }
        if ($this->dimension <= 0) {
            throw new InvalidArgumentException("Dimension must be positive.");
        }
    }

    /**
     * @return float[]
     */
    public function getValues(): array
    {
        return $this->values;
    }

    public function getDimension(): int
    {
        return $this->dimension;
    }

    public function getModelCode(): string
    {
        return $this->modelCode;
    }

    /**
     * Computes cosine similarity against another vector of the exact same dimension.
     */
    public function cosineSimilarity(EmbeddingVector $other): float
    {
        if ($this->modelCode !== $other->getModelCode()) {
            throw new InvalidArgumentException('Vector model spaces must match.');
        }
        if ($this->dimension !== $other->getDimension()) {
            throw new InvalidArgumentException(
                sprintf("Cannot compute cosine similarity across differing dimensions (%d vs %d)", $this->dimension, $other->getDimension())
            );
        }

        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        $otherValues = $other->getValues();
        $scaleA = max(array_map('abs', $this->values));
        $scaleB = max(array_map('abs', $otherValues));
        if ($scaleA == 0.0 || $scaleB == 0.0) { return 0.0; }

        for ($i = 0; $i < $this->dimension; $i++) {
            $a = $this->values[$i] / $scaleA;
            $b = $otherValues[$i] / $scaleB;
            $dotProduct += $a * $b;
            $normA += $a * $a;
            $normB += $b * $b;
        }

        $denominator = sqrt($normA) * sqrt($normB);
        if ($denominator <= 0.0) {
            return 0.0;
        }

        return max(-1.0, min(1.0, $dotProduct / $denominator));
    }
}
