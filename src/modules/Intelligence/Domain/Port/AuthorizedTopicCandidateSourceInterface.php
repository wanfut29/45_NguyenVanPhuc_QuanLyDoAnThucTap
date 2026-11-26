<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Domain\Port;

use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;

/**
 * AuthorizedTopicCandidateSourceInterface — Port defining pre-retrieval authorization scoping.
 * 
 * Strict Invariant:
 * Actor -> Authorization -> Candidate Scope -> Retrieval
 * The retrieval engine may ONLY rank candidates the actor is already authorized to view.
 */
interface AuthorizedTopicCandidateSourceInterface
{
    /**
     * Resolves the authoritative set of candidates that the authenticated actor is permitted to see.
     * 
     * @param UserIdentity $actor Authenticated actor
     * @param array<string, mixed> $filters Optional academic filters (e.g. ['type' => 'thesis'])
     * @return TopicIntelligenceView[]
     */
    public function getAuthorizedCandidates(UserIdentity $actor, array $filters = []): array;
}
