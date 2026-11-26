<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\ReadModel;

use InvalidArgumentException;

/**
 * TopicIntelligenceView — Data Minimization Read Model for Topic Semantic Operations.
 * 
 * Strict Invariant: Contains ZERO student or author PII (names, emails, student IDs, grades).
 * Exclusively exposes the non-sensitive textual metadata required for dense vector embeddings
 * and similarity retrieval.
 */
final class TopicIntelligenceView
{
    public function __construct(
        private readonly int $topicId,
        private readonly string $title,
        private readonly string $description,
        private readonly string $type,
        private readonly ?string $skillRequirements = null,
        private readonly int $version = 1,
        private readonly ?string $storedVector = null,
        private readonly int $lecturerId = 1
    ) {
        if ($this->topicId <= 0) {
            throw new InvalidArgumentException("Topic ID must be a positive integer.");
        }
        if (trim($this->title) === '') {
            throw new InvalidArgumentException("Topic title cannot be empty in Intelligence View.");
        }
    }

    public function getStoredVector(): ?string { return $this->storedVector; }
    public function getLecturerId(): int { return $this->lecturerId; }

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

    public function getSkillRequirements(): ?string
    {
        return $this->skillRequirements;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    /**
     * Builds structured canonical representation for embedding generation.
     */
    public function toNormalizedText(): string
    {
        $cleanTitle = trim(preg_replace('/\s+/', ' ', $this->title) ?? '');
        $cleanDesc = trim(preg_replace('/\s+/', ' ', $this->description) ?? '');
        $cleanSkills = $this->skillRequirements !== null ? trim(preg_replace('/\s+/', ' ', $this->skillRequirements) ?? '') : '';

        $text = "Title: {$cleanTitle}\nAbstract: {$cleanDesc}";
        if ($cleanSkills !== '') {
            $text .= "\nKeywords: {$cleanSkills}";
        }

        return $text;
    }

    /**
     * Serializes to array without PII.
     */
    public function toArray(): array
    {
        return [
            'topic_id'           => $this->topicId,
            'title'              => $this->title,
            'description'        => $this->description,
            'type'               => $this->type,
            'skill_requirements' => $this->skillRequirements,
            'version'            => $this->version,
        ];
    }
}
