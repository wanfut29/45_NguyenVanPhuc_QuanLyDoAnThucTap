<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Model;

/**
 * TopicRecommendation — Immutable Value Object representing an explainable, constraint-checked recommendation.
 * 
 * Strict Invariants:
 * - AI remains strictly advisory; recommendation cannot register or approve topics.
 * - Score is a normalized heuristic ranking score in [0.0, 1.0], never labeled "AI confidence" or "guaranteed match".
 * - Hard constraints are strictly separated from ranking score.
 * - Explanations for self-declared skills must never claim verified competence.
 */
final class TopicRecommendation
{
    /**
     * @param int $topicId
     * @param string $title
     * @param string $description
     * @param string $type Topic type ('thesis' or 'internship')
     * @param int $lecturerId
     * @param int $rank
     * @param float $recommendationScore Normalized score between 0.0 and 1.0
     * @param string $status State from RecommendationStatus
     * @param bool $isActionable Whether the topic can be registered by the student
     * @param float $retrievalScore Base lexical/semantic retrieval score
     * @param float $skillMatchScore Normalized skill match score
     * @param float $expertiseMatchScore Normalized expertise match score
     * @param string[] $matchedSkills Matched self-declared skills
     * @param string[] $explanations Grounded human-readable explanation items
     * @param array<string, mixed> $constraints Evaluated hard constraints
     * @param array<string, mixed> $provenance Retrieval and scoring provenance
     */
    public function __construct(
        private readonly int $topicId,
        private readonly string $title,
        private readonly string $description,
        private readonly string $type,
        private readonly int $lecturerId,
        private readonly int $rank,
        private readonly float $recommendationScore,
        private readonly string $status,
        private readonly bool $isActionable,
        private readonly float $retrievalScore,
        private readonly float $skillMatchScore,
        private readonly float $expertiseMatchScore,
        private readonly array $matchedSkills,
        private readonly array $explanations,
        private readonly array $constraints,
        private readonly array $provenance
    ) {}

    public function getTopicId(): int
    {
        return $this->topicId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getLecturerId(): int
    {
        return $this->lecturerId;
    }

    public function getRank(): int
    {
        return $this->rank;
    }

    public function getRecommendationScore(): float
    {
        return $this->recommendationScore;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isActionable(): bool
    {
        return $this->isActionable;
    }

    public function getRetrievalScore(): float
    {
        return $this->retrievalScore;
    }

    public function getSkillMatchScore(): float
    {
        return $this->skillMatchScore;
    }

    public function getExpertiseMatchScore(): float
    {
        return $this->expertiseMatchScore;
    }

    /**
     * @return string[]
     */
    public function getMatchedSkills(): array
    {
        return $this->matchedSkills;
    }

    /**
     * @return string[]
     */
    public function getExplanations(): array
    {
        return $this->explanations;
    }

    /**
     * @return array<string, mixed>
     */
    public function getConstraints(): array
    {
        return $this->constraints;
    }

    /**
     * @return array<string, mixed>
     */
    public function getProvenance(): array
    {
        return $this->provenance;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'topic_id'              => $this->topicId,
            'title'                 => $this->title,
            'description'           => $this->description,
            'type'                  => $this->type,
            'lecturer_id'           => $this->lecturerId,
            'rank'                  => $this->rank,
            'recommendation_score'  => round($this->recommendationScore, 4),
            'status'                => $this->status,
            'is_actionable'         => $this->isActionable,
            'signals'               => [
                'retrieval_score'       => round($this->retrievalScore, 4),
                'skill_match_score'     => round($this->skillMatchScore, 4),
                'expertise_match_score' => round($this->expertiseMatchScore, 4),
                'matched_skills'        => $this->matchedSkills,
                'semantic_similarity'   => $this->provenance['retrieval_item_provenance']['components']['semantic_similarity'] ?? null,
                'lexical_score'         => $this->provenance['retrieval_item_provenance']['components']['lexical_score'] ?? null,
                'hybrid_score'          => $this->provenance['retrieval_item_provenance']['components']['hybrid_score'] ?? null,
                'skill_provenance'      => 'SELF_DECLARED',
            ],
            'explanations'          => $this->explanations,
            'constraints'           => $this->constraints,
            'provenance'            => $this->provenance,
        ];
    }
}
