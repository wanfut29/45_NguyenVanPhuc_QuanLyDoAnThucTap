<?php
declare(strict_types=1);

namespace SmartThesis\Modules\Ddss\Domain;

/**
 * Advisory-only outbound port for comparing unmapped self-declared student skills
 * against canonical missing topic requirements.
 *
 * Implementations reside strictly in Infrastructure and must NEVER promote semantic
 * similarity to authoritative verified skill coverage.
 */
interface SkillSimilarityPort
{
    /**
     * @param string[] $unmappedSelfDeclarations
     * @param string[] $missingRequirements
     * @return array{
     *   status: string,
     *   matches: array<int, array{declared: string, required: string, cosine: float, above_threshold: bool}>
     * }
     */
    public function compareLabels(array $unmappedSelfDeclarations, array $missingRequirements): array;

    public function providerLabel(): string;
}
