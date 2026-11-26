<?php
declare(strict_types=1);

namespace SmartThesis\Modules\Ddss\Infrastructure;

use SmartThesis\Modules\Ddss\Domain\SkillSimilarityPort;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;

/**
 * Advisory cosine similarity comparing unmapped self-declared student skills
 * against missing canonical topic requirements via the local E5-384 sidecar.
 *
 * Fails closed to DEGRADED_UNAVAILABLE on transport/model error without inventing scores.
 */
final class LocalEmbeddingSkillSimilarityAdapter implements SkillSimilarityPort
{
    private EmbeddingPortInterface $embedder;
    private float $threshold;

    /** @var array<string, float[]> */
    private array $vectorCache = [];

    public function __construct(?EmbeddingPortInterface $embedder = null, float $threshold = 0.78)
    {
        $this->embedder = $embedder ?? new LocalEmbeddingAdapter(timeoutMs: 5000);
        $this->threshold = max(0.0, min(1.0, $threshold));
    }

    public function providerLabel(): string
    {
        return $this->embedder->getProviderName() . ':' . $this->embedder->getModelCode();
    }

    public function compareLabels(array $unmappedSelfDeclarations, array $missingRequirements): array
    {
        $declared = array_values(array_unique(array_filter(array_map('trim', $unmappedSelfDeclarations), static fn(string $s): bool => $s !== '')));
        $required = array_values(array_unique(array_filter(array_map('trim', $missingRequirements), static fn(string $s): bool => $s !== '')));
        if (!$declared || !$required) {
            return ['status' => 'ADVISORY_LOCAL_EMBEDDING_MEASURED', 'matches' => []];
        }

        $uncached = [];
        foreach ([...$declared, ...$required] as $text) {
            if (!isset($this->vectorCache[$text])) {
                $uncached[] = $text;
            }
        }
        $uncached = array_values(array_unique($uncached));

        if ($uncached) {
            try {
                $vectors = $this->embedder->generateBatchEmbeddings($uncached, LocalEmbeddingAdapter::DEFAULT_DIMENSION);
                if (count($vectors) !== count($uncached)) {
                    return ['status' => 'DEGRADED_UNAVAILABLE', 'matches' => []];
                }
                foreach ($uncached as $i => $text) {
                    $this->vectorCache[$text] = $vectors[$i]->toArray();
                }
            } catch (\Throwable) {
                return ['status' => 'DEGRADED_UNAVAILABLE', 'matches' => []];
            }
        }

        $matches = [];
        foreach ($declared as $dLabel) {
            $bestReq = null;
            $bestCosine = -1.0;
            $dVec = $this->vectorCache[$dLabel] ?? null;
            if (!$dVec) {
                continue;
            }
            foreach ($required as $rLabel) {
                $rVec = $this->vectorCache[$rLabel] ?? null;
                if (!$rVec) {
                    continue;
                }
                $cos = $this->cosine($dVec, $rVec);
                if ($cos > $bestCosine) {
                    $bestCosine = $cos;
                    $bestReq = $rLabel;
                }
            }
            if ($bestReq !== null) {
                $rounded = round($bestCosine, 4);
                $matches[] = [
                    'declared' => $dLabel,
                    'required' => $bestReq,
                    'cosine' => $rounded,
                    'above_threshold' => $rounded >= $this->threshold,
                ];
            }
        }

        usort($matches, static fn(array $a, array $b): int => [$b['cosine'], $a['declared']] <=> [$a['cosine'], $b['declared']]);

        return [
            'status' => 'ADVISORY_LOCAL_EMBEDDING_MEASURED',
            'matches' => $matches,
        ];
    }

    /**
     * @param float[] $a
     * @param float[] $b
     */
    private function cosine(array $a, array $b): float
    {
        $n = min(count($a), count($b));
        if ($n === 0) {
            return 0.0;
        }
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $va = (float)$a[$i];
            $vb = (float)$b[$i];
            $dot += $va * $vb;
            $normA += $va * $va;
            $normB += $vb * $vb;
        }
        $denom = sqrt($normA) * sqrt($normB);
        return $denom > 0.0 ? $dot / $denom : 0.0;
    }
}
