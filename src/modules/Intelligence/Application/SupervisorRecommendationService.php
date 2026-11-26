<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Application;

use SmartThesis\Modules\Intelligence\Domain\Model\SupervisorRecommendation;
use SmartThesis\Modules\Intelligence\Domain\Port\EmbeddingPortInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\RecommendationRepositoryInterface;
use SmartThesis\Modules\Intelligence\Domain\Port\TelemetryPortInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\LecturerIntelligenceView;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;

/**
 * SupervisorRecommendationService — Constraint-aware, explainable supervisor recommendation.
 * 
 * Strict Invariant: Recommendations MUST incorporate operational faculty quotas.
 * Overloaded or ineligible candidates are penalized or flagged; grounded evidence is mandatory.
 */
class SupervisorRecommendationService
{
    public function __construct(
        private readonly EmbeddingPortInterface $embeddingPort,
        private readonly RecommendationRepositoryInterface $repository,
        private readonly ?TelemetryPortInterface $telemetry = null
    ) {}

    /**
     * Recommends ranked supervisors for a student's proposal subject to operational faculty quotas.
     * 
     * @return SupervisorRecommendation[]
     */
    public function recommendSupervisors(
        TopicIntelligenceView $proposal,
        array $departmentFilter = [],
        int $topK = 5,
        int $dimension = 768,
        bool $enforceQuota = true,
        bool $enforceDepartment = true,
        bool $generateEvidence = true
    ): array {
        $startTime = microtime(true);
        $requestId = bin2hex(random_bytes(8));

        // 1. Fetch Sanitized Lecturer Views from Core Repository
        $effectiveDeptFilter = $enforceDepartment ? $departmentFilter : [];
        $lecturers = $this->repository->getLecturerViews($effectiveDeptFilter);
        if (empty($lecturers)) {
            return [];
        }

        // 2. Preprocess & Embed Student Proposal
        $proposalText = $proposal->toNormalizedText();
        $proposalVector = $this->embeddingPort->generateEmbedding($proposalText, $dimension);

        // 3. Evaluate Semantic Overlap & Constraints
        $candidates = [];
        foreach ($lecturers as $lec) {
            $semanticScore = $this->calculateLecturerSemanticMatch($proposal, $proposalVector->getValues(), $lec, $dimension);
            
            // Constraint Evaluation
            $currentLoad = $lec->getCurrentLoad();
            $quota = $lec->getMaxQuota();
            $isAvailable = $lec->isAvailable();
            $deptMatch = empty($departmentFilter) || in_array($lec->getDepartment(), $departmentFilter, true);

            // Determine actual ground-truth constraint status
            if (!$isAvailable || (!$deptMatch && $enforceDepartment)) {
                $status = SupervisorRecommendation::STATUS_INELIGIBLE;
            } elseif (!$deptMatch && !$enforceDepartment) {
                // When department is not enforced at repository level, candidate is out-of-dept
                $status = SupervisorRecommendation::STATUS_INELIGIBLE;
            } elseif ($currentLoad >= $quota) {
                $status = SupervisorRecommendation::STATUS_OVERLOAD;
            } else {
                $status = SupervisorRecommendation::STATUS_FEASIBLE;
            }

            // Determine penalty applied during ranking
            $penalty = 0.0;
            if (!$isAvailable) {
                $penalty += 999.0;
            }
            if ($enforceDepartment && !$deptMatch) {
                $penalty += 999.0;
            }
            if ($enforceQuota && $currentLoad >= $quota) {
                // Penalize overloaded faculty so feasible faculty rank higher
                $penalty += 1.0 + 0.2 * ($currentLoad - $quota);
            }

            $finalScore = $semanticScore - $penalty;
            $evidence = $generateEvidence ? $this->buildGroundedEvidence($proposal, $lec) : [];

            $candidates[] = [
                'lecturer_id'        => $lec->getLecturerId(),
                'semantic_score'     => $semanticScore,
                'final_score'        => $finalScore,
                'current_load'       => $currentLoad,
                'quota'              => $quota,
                'constraint_status'  => $status,
                'evidence'           => $evidence,
            ];
        }

        // 4. Rerank Candidates
        usort($candidates, fn($a, $b) => $b['final_score'] <=> $a['final_score']);
        $topCandidates = array_slice($candidates, 0, $topK);

        // 5. Construct Domain Model Output
        $recommendations = [];
        $rank = 1;
        $now = date('Y-m-d H:i:s');

        foreach ($topCandidates as $c) {
            $recommendations[] = new SupervisorRecommendation(
                $c['lecturer_id'],
                $c['semantic_score'],
                $c['current_load'],
                $c['quota'],
                $c['constraint_status'],
                $rank++,
                $c['evidence'],
                $this->embeddingPort->getModelCode(),
                $now
            );
        }

        $totalLatency = (microtime(true) - $startTime) * 1000.0;

        // 6. Record Telemetry
        if ($this->telemetry !== null) {
            $this->telemetry->recordTelemetry([
                'request_id'          => $requestId,
                'feature'             => 'supervisor_recommendation',
                'provider'            => $this->embeddingPort->getProviderName(),
                'model'               => $this->embeddingPort->getModelCode(),
                'dimension'           => $dimension,
                'input_tokens'        => mb_strlen($proposalText),
                'provider_latency_ms' => 0.0,
                'vector_search_ms'    => 0.0,
                'total_latency_ms'    => round($totalLatency, 2),
                'retry_count'         => 0,
                'status'              => 'success',
                'estimated_cost'      => 0.0,
                'content_hash'        => hash('sha256', $proposalText),
            ]);
        }

        return $recommendations;
    }

    private function calculateLecturerSemanticMatch(
        TopicIntelligenceView $proposal,
        array $proposalVector,
        LecturerIntelligenceView $lec,
        int $dimension
    ): float {
        $skills = $lec->getSkillKeywords();
        if (empty($skills)) {
            return 0.30; // Baseline prior
        }

        $proposalLower = mb_strtolower($proposal->toNormalizedText());
        $matchedCount = 0;
        foreach ($skills as $skill) {
            $cleanSkill = trim(mb_strtolower($skill));
            if ($cleanSkill !== '' && str_contains($proposalLower, $cleanSkill)) {
                $matchedCount++;
            }
        }

        $keywordRatio = $matchedCount / max(1, count($skills));

        // Generate profile representation for dense semantic comparison
        $profileText = "Expertise: " . implode(', ', $skills) . " | Dept: " . $lec->getDepartment();
        $lecVector = $this->embeddingPort->generateEmbedding($profileText, $dimension);

        // Vector cosine similarity
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        $a = $proposalVector;
        $b = $lecVector->getValues();
        for ($i = 0; $i < $dimension; $i++) {
            $dot += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }
        $denom = sqrt($normA) * sqrt($normB);
        $cosine = $denom > 0 ? ($dot / $denom) : 0.0;

        // Blended score: 60% dense cosine + 40% lexical skill overlap
        $score = (0.60 * max(0.0, $cosine)) + (0.40 * $keywordRatio);
        return min(1.0, max(0.0, $score));
    }

    private function buildGroundedEvidence(TopicIntelligenceView $proposal, LecturerIntelligenceView $lec): array
    {
        $evidence = [];
        $skills = $lec->getSkillKeywords();
        $proposalLower = mb_strtolower($proposal->toNormalizedText());

        $matched = [];
        foreach ($skills as $s) {
            if (str_contains($proposalLower, mb_strtolower(trim($s)))) {
                $matched[] = $s;
            }
        }

        if (!empty($matched)) {
            $evidence[] = "Matched Expertise Keywords: " . implode(', ', $matched);
        } else {
            $evidence[] = "General Domain Affinity (Broad department match)";
        }

        $evidence[] = sprintf("Current Supervision Load: %d / %d slots", $lec->getCurrentLoad(), $lec->getMaxQuota());
        $evidence[] = sprintf("Historical Supervised Theses: %d approved", $lec->getHistoricalApprovedTopicsCount());
        $evidence[] = "Feasibility: " . ($lec->isFeasible() ? "ELIGIBLE & AVAILABLE" : "OVERLOADED / AT CAPACITY");

        return $evidence;
    }
}
