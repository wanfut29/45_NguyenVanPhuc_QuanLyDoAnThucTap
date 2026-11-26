<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Intelligence\Application;

use SmartThesis\Modules\Identity\Domain\Role;
use SmartThesis\Modules\Identity\Domain\UserIdentity;
use SmartThesis\Modules\Intelligence\Domain\Model\RecommendationStatus;
use SmartThesis\Modules\Intelligence\Domain\Model\RetrievalMode;
use SmartThesis\Modules\Intelligence\Domain\Model\TopicRecommendation;
use SmartThesis\Modules\Intelligence\Domain\Port\StudentConstraintSourceInterface;
use SmartThesis\Modules\Intelligence\Domain\ReadModel\StudentAcademicProfileView;

/**
 * RecommendTopicsForStudent — Constraint-Aware Topic Recommendation Application Use Case.
 * 
 * Strict Invariants:
 * 1. AI02 Authorized Retrieval is the sole retrieval foundation (Actor -> Authorization -> Scope -> Retrieval).
 * 2. Academic Core hard constraints (eligibility, slots, active registration) strictly precede ranking.
 * 3. Personal Profile skills are strictly treated as SELF_DECLARED (never claimed as verified).
 * 4. Recommendation scores are explicit, normalized heuristic scores in [0.0, 1.0], never labeled "AI confidence".
 * 5. Explanations are deterministic and structured without requiring external LLM generation.
 * 6. AI is strictly ADVISORY; cannot register students, approve topics, or alter academic status.
 */
class RecommendTopicsForStudent
{
    public const SCORING_CLASSIFICATION = 'DESIGN_HEURISTIC';
    public const SCORING_FORMULA_VERSION = 'AI03-DESIGN-HEURISTIC-V1';
    public const RETRIEVAL_WEIGHT = 0.50;
    public const SELF_DECLARED_SKILL_WEIGHT = 0.35;
    public const SELF_DECLARED_EXPERTISE_WEIGHT = 0.15;
    public const SCORING_FORMULA = 'score=0.50*retrieval+0.35*self_declared_skill+0.15*self_declared_expertise';

    public function __construct(
        private readonly RetrieveRelevantTopics $retrievalUseCase,
        private readonly StudentConstraintSourceInterface $constraintSource
    ) {}

    /**
     * Executes constraint-aware topic recommendation for a student.
     * 
     * @param UserIdentity $actor Authenticated actor requesting recommendation
     * @param int $targetStudentId Target student ID
     * @param string $queryText Optional interest/search query
     * @param array<string, mixed> $filters Optional academic filters
     * @param int $limit Max recommendations to return (bounded 1 to 20)
     * @param string $preferredMode Preferred lexical retrieval mode
     * @return array{
     *   student: array<string, mixed>,
     *   recommendations: array<int, array<string, mixed>>,
     *   provenance: array<string, mixed>
     * }
     */
    public function execute(
        UserIdentity $actor,
        int $targetStudentId,
        string $queryText = '',
        array $filters = [],
        int $limit = 5,
        string $preferredMode = RetrievalMode::LEXICAL_BM25
    ): array {
        $startTime = microtime(true);
        $roleName = $actor->getRoleName();
        $boundedLimit = max(1, min(20, $limit));

        // 1. Authorization & Cross-Actor IDOR Protection
        if ($roleName === Role::IT_ADMIN) {
            // Technical administrators possess zero academic recommendation authority
            return $this->buildEmptyResponse(
                'UNAUTHORIZED_ROLE',
                'IT Administrator possesses zero academic recommendation authority (fail closed)',
                $startTime
            );
        }

        if ($roleName === Role::ENTERPRISE) {
            // Enterprise actors cannot query student recommendations
            return $this->buildEmptyResponse(
                'UNAUTHORIZED_ROLE',
                'Enterprise partner is not authorized to query student topic recommendations',
                $startTime
            );
        }

        if ($roleName === Role::STUDENT) {
            if ($actor->getId() !== $targetStudentId) {
                // Student A cannot inspect recommendations for Student B
                return $this->buildEmptyResponse(
                    'FORBIDDEN_CROSS_ACTOR_IDOR',
                    'Student is not authorized to view recommendations for other students',
                    $startTime
                );
            }
        } elseif (!in_array($roleName, [Role::DEAN, Role::SECRETARY, Role::ADMIN, Role::LECTURER], true)) {
            // Fail closed: only authorized academic roles can request advisory recommendations
            return $this->buildEmptyResponse(
                'UNAUTHORIZED_ROLE',
                "Role '{$roleName}' is not authorized to request student topic recommendations",
                $startTime
            );
        }

        if ($roleName === Role::LECTURER) {
            if (!$this->constraintSource->hasAuthoritativeRelationship($actor->getId(), $roleName, $targetStudentId)) {
                return $this->buildEmptyResponse(
                    'UNAUTHORIZED_STUDENT_SCOPE',
                    'Lecturer has no authoritative advising relationship with the target student',
                    $startTime
                );
            }
        }

        // 2. Load Authoritative Student Profile & Constraints
        $studentProfile = $this->constraintSource->getStudentProfile($targetStudentId);
        if ($studentProfile === null) {
            return $this->buildEmptyResponse(
                RecommendationStatus::INSUFFICIENT_DATA,
                'Student academic profile not found or inactive',
                $startTime
            );
        }

        // 3. Form Effective Retrieval Query from Student Profile & Input
        $skills = $studentProfile->getSelfDeclaredSkills();
        $expertise = $studentProfile->getExpertise();

        $queryParts = [];
        if (trim($queryText) !== '') {
            $queryParts[] = trim($queryText);
        }
        if (trim($queryText) === '' && !empty($skills)) {
            $queryParts[] = implode(' ', array_slice($skills, 0, 5));
        }
        if (RetrievalMode::isLexical($preferredMode) && trim($queryText) === '' && trim($expertise) !== '') {
            $queryParts[] = trim($expertise);
        }
        $effectiveQuery = trim(implode(' ', $queryParts));

        // 4. Retrieve Pre-Authorized Candidates via AI02 Foundation
        $retrievalResult = $this->retrievalUseCase->execute(
            $actor,
            $effectiveQuery,
            $filters,
            50, // Retrieve up to 50 pre-authorized candidates for constraint evaluation
            $preferredMode
        );

        $retrievedItems = is_array($retrievalResult['items'] ?? null)
            ? $retrievalResult['items']
            : [];
        $retrievalProvenance = is_array($retrievalResult['provenance'] ?? null)
            ? $retrievalResult['provenance']
            : [];

        // AI03 accepts candidates only when they remain bound to the exact
        // authorization scope produced by AI02 for this actor and filter set.
        // This is an in-process consistency boundary, not a cryptographic proof
        // against replacement of the complete retrieval result.
        $scopeValidation = $this->validateAuthorizationScope(
            $actor,
            $filters,
            $retrievalResult,
            $retrievedItems
        );

        if (!$scopeValidation['valid']) {
            return $this->buildStudentEmptyResponse(
                $studentProfile,
                $roleName,
                $actor->getId(),
                RecommendationStatus::RESTRICTED_SCOPE,
                $scopeValidation['reason'],
                $startTime,
                $retrievalProvenance,
                $scopeValidation
            );
        }

        $retrievedItems = $scopeValidation['accepted_items'];

        if (empty($retrievedItems)) {
            $emptyStatus = $scopeValidation['rejected_count'] > 0
                ? RecommendationStatus::RESTRICTED_SCOPE
                : RecommendationStatus::INSUFFICIENT_DATA;
            $emptyReason = $scopeValidation['rejected_count'] > 0
                ? 'All retrieved candidates were rejected because they were outside or unbound from the AI02 authorization scope'
                : 'No authorized candidate topics found in academic scope';

            return $this->buildStudentEmptyResponse(
                $studentProfile,
                $roleName,
                $actor->getId(),
                $emptyStatus,
                $emptyReason,
                $startTime,
                $retrievalProvenance,
                $scopeValidation
            );
        }

        // 5. Apply Hard Constraints & Multi-Signal Scoring
        $evaluatedRecommendations = [];

        foreach ($retrievedItems as $item) {
            $topicId = (int)$item['topic_id'];
            $topicType = (string)$item['type'];
            $title = (string)$item['title'];
            $description = (string)$item['description'];
            $retrievalScore = (float)($item['score'] ?? 0.0);

            // Constraint A: Capstone Thesis Academic Eligibility (School Authoritative)
            $isEligible = true;
            $eligibilityReason = 'Sinh viên đáp ứng điều kiện học vụ hiện hành đối với ' . ($topicType === 'thesis' ? 'Đồ án tốt nghiệp' : 'Thực tập tốt nghiệp');
            if ($topicType === 'thesis' && !$studentProfile->isThesisEligible()) {
                $isEligible = false;
                $eligibilityReason = 'Sinh viên chưa đủ điều kiện làm Đồ án tốt nghiệp (chỉ đủ điều kiện Thực tập tốt nghiệp)';
            }

            // Constraint B: Topic Slot Quota Availability (School Authoritative)
            $availability = $this->constraintSource->getTopicSlotAvailability($topicId);
            $slotValidation = $this->validateSlotAvailability($availability);
            $slotDataValid = $slotValidation['valid'];
            $availableSlots = $slotValidation['available_slots'];
            $maxSlots = $slotValidation['max_slots'];
            $hasSlots = $slotDataValid && $availableSlots > 0;
            if (!$slotDataValid) {
                $slotReason = 'Không đủ dữ liệu chỉ tiêu hợp lệ; đề xuất không thể hành động (INSUFFICIENT_DATA)';
            } else {
                $slotReason = $hasSlots
                    ? "Đề tài còn {$availableSlots}/{$maxSlots} chỉ tiêu đăng ký"
                    : "Đề tài đã hết chỉ tiêu đăng ký (0/{$maxSlots} chỗ trống)";
            }

            // Constraint C: Student Active Registration Conflict (School Authoritative)
            $alreadyRegistered = $studentProfile->hasActiveRegistration();
            $registrationReason = $alreadyRegistered
                ? "Sinh viên hiện đã có đề tài ở trạng thái {$studentProfile->getActiveRegistrationStatus()}"
                : "Sinh viên chưa có đề tài đăng ký chính thức";

            // Determine Overall Actionability
            $isActionable = $slotDataValid && $isEligible && $hasSlots && !$alreadyRegistered;
            $status = RecommendationStatus::ACTIONABLE;
            if (!$slotDataValid) {
                $status = RecommendationStatus::INSUFFICIENT_DATA;
            } elseif (!$isEligible) {
                $status = RecommendationStatus::INELIGIBLE;
            } elseif (!$hasSlots) {
                $status = RecommendationStatus::SLOTS_FULL;
            } elseif ($alreadyRegistered) {
                $status = RecommendationStatus::ALREADY_REGISTERED;
            }

            // Signal 1: Normalized Lexical Retrieval Score in [0.0, 1.0]
            $sRetrieval = max(0.0, min(1.0, $retrievalScore));

            // Signal 2: Match Self-Declared Skills (Advisory Matching Signal)
            $topicCorpus = mb_strtolower($title . ' ' . $description, 'UTF-8');
            $matchedSkills = [];
            foreach ($skills as $skill) {
                $cleanSkill = mb_strtolower(trim($skill), 'UTF-8');
                if (mb_strlen($cleanSkill) >= 2 && str_contains($topicCorpus, $cleanSkill)) {
                    $matchedSkills[] = $skill;
                }
            }
            $sSkill = !empty($skills) ? count($matchedSkills) / count($skills) : 0.0;
            $sSkill = min(1.0, $sSkill);

            // Signal 3: Match Self-Declared Expertise
            $sExpertise = 0.0;
            if (trim($expertise) !== '') {
                $expertiseWords = array_filter(explode(' ', mb_strtolower(trim($expertise), 'UTF-8')), fn($w) => mb_strlen($w) >= 3);
                $expMatches = 0;
                foreach ($expertiseWords as $ew) {
                    if (str_contains($topicCorpus, $ew)) {
                        $expMatches++;
                    }
                }
                $sExpertise = !empty($expertiseWords) ? min(1.0, $expMatches / count($expertiseWords)) : 0.0;
            }

            // Deterministic Heuristic Scoring Formula:
            // Score = 0.50 * sRetrieval + 0.35 * sSkill + 0.15 * sExpertise
            // All components are strictly normalized in [0.0, 1.0].
            $rawScore = (self::RETRIEVAL_WEIGHT * $sRetrieval)
                + (self::SELF_DECLARED_SKILL_WEIGHT * $sSkill)
                + (self::SELF_DECLARED_EXPERTISE_WEIGHT * $sExpertise);
            $recommendationScore = max(0.0, min(1.0, $rawScore));

            // Structured Explanations
            $explanations = [];
            if (!empty($matchedSkills)) {
                $explanations[] = "Phù hợp với " . count($matchedSkills) . " kỹ năng do sinh viên khai báo: [" . implode(', ', $matchedSkills) . "] (kỹ năng chưa qua kiểm định).";
            } else {
                $explanations[] = "Chưa phát hiện kỹ năng do sinh viên khai báo trực tiếp trong nội dung đề tài.";
            }
            $explanations[] = $eligibilityReason;
            $explanations[] = $slotReason;
            $explanations[] = $this->buildRetrievalExplanation(
                $sRetrieval,
                $item,
                $retrievalProvenance
            );

            $evaluatedRecommendations[] = new TopicRecommendation(
                $topicId,
                $title,
                $description,
                $topicType,
                (int)$item['lecturer_id'],
                0, // rank placeholder
                $recommendationScore,
                $status,
                $isActionable,
                $sRetrieval,
                $sSkill,
                $sExpertise,
                $matchedSkills,
                $explanations,
                [
                    'thesis_eligible'      => $isEligible,
                    'eligibility_reason'   => $eligibilityReason,
                    'slots_available'      => $hasSlots,
                    'available_slots'      => $availableSlots,
                    'max_slots'            => $maxSlots,
                    'slot_data_status'     => $slotDataValid ? 'VALID' : RecommendationStatus::INSUFFICIENT_DATA,
                    'slot_data_reason'     => $slotValidation['reason'],
                    'already_registered'   => $alreadyRegistered,
                    'registration_reason'  => $registrationReason,
                ],
                [
                    'strategy'       => 'CONSTRAINT_AWARE_HEURISTIC',
                    'retrieval_mode' => $item['retrieval_mode'] ?? $preferredMode,
                    'authorization_scope_id' => $scopeValidation['scope_id'],
                    'retrieval_item_provenance' => $item['provider_provenance'] ?? [],
                    'scoring_classification' => self::SCORING_CLASSIFICATION,
                    'scoring_formula_version' => self::SCORING_FORMULA_VERSION,
                    'scoring_config_digest' => self::scoringConfigDigest(),
                    'scoring_weights' => self::scoringWeights(),
                ]
            );
        }

        // 6. Deterministic Multi-Tier Ranking
        // Invariant: Actionable topics strictly precede non-actionable topics.
        // Within the same tier, sort by recommendationScore DESC, then topic_id ASC (tie-breaker).
        usort($evaluatedRecommendations, static function (TopicRecommendation $a, TopicRecommendation $b): int {
            if ($a->isActionable() !== $b->isActionable()) {
                return $b->isActionable() ? 1 : -1;
            }
            if ($b->getRecommendationScore() !== $a->getRecommendationScore()) {
                return $b->getRecommendationScore() <=> $a->getRecommendationScore();
            }
            return $a->getTopicId() <=> $b->getTopicId();
        });

        // 7. Clamp to Bounded Limit & Assign Final Ranks
        $finalSlice = array_slice($evaluatedRecommendations, 0, $boundedLimit);
        $finalItems = [];
        $rank = 1;
        $actionableCount = 0;

        foreach ($finalSlice as $rec) {
            if ($rec->isActionable()) {
                $actionableCount++;
            }
            $rankedRec = new TopicRecommendation(
                $rec->getTopicId(),
                $rec->getTitle(),
                $rec->getDescription(),
                $rec->getType(),
                $rec->getLecturerId(),
                $rank++,
                $rec->getRecommendationScore(),
                $rec->getStatus(),
                $rec->isActionable(),
                $rec->getRetrievalScore(),
                $rec->getSkillMatchScore(),
                $rec->getExpertiseMatchScore(),
                $rec->getMatchedSkills(),
                $rec->getExplanations(),
                $rec->getConstraints(),
                $rec->getProvenance()
            );
            $finalItems[] = $rankedRec->toArray();
        }

        $latencyMs = round((microtime(true) - $startTime) * 1000.0, 2);

        return [
            'student'         => $studentProfile->toActorArray($roleName, $actor->getId()),
            'recommendations' => $finalItems,
            'provenance'      => [
                'strategy'           => 'CONSTRAINT_AWARE_HEURISTIC',
                'status'             => RecommendationStatus::ACTIONABLE,
                'retrieval_mode'     => $retrievalProvenance['mode'] ?? $preferredMode,
                'retrieval_degraded' => $retrievalProvenance['degraded'] ?? false,
                'fallback_reason'    => $retrievalProvenance['fallback_reason'] ?? null,
                'authorization_scope_id' => $scopeValidation['scope_id'],
                'authorization_rejected_count' => $scopeValidation['rejected_count'],
                'authorization_binding' => 'IN_PROCESS_DETERMINISTIC',
                'authorization_trust_boundary' => 'NOT_CRYPTOGRAPHIC_AUTHENTICATION',
                'scoring_classification' => self::SCORING_CLASSIFICATION,
                'scoring_formula' => self::SCORING_FORMULA,
                'scoring_formula_version' => self::SCORING_FORMULA_VERSION,
                'scoring_config_digest' => self::scoringConfigDigest(),
                'scoring_weights' => self::scoringWeights(),
                'authority' => 'NONE',
                'total_evaluated'    => count($evaluatedRecommendations),
                'actionable_count'   => $actionableCount,
                'returned_count'     => count($finalItems),
                'latency_ms'         => $latencyMs,
            ],
        ];
    }

    /**
     * @return array{
     *   student: array<string, mixed>,
     *   recommendations: array<int, array<string, mixed>>,
     *   provenance: array<string, mixed>
     * }
     */
    private function buildEmptyResponse(string $status, string $reason, float $startTime): array
    {
        return [
            'student'         => [],
            'recommendations' => [],
            'provenance'      => [
                'strategy'        => 'CONSTRAINT_AWARE_HEURISTIC',
                'scoring_classification' => self::SCORING_CLASSIFICATION,
                'scoring_formula' => self::SCORING_FORMULA,
                'scoring_formula_version' => self::SCORING_FORMULA_VERSION,
                'scoring_config_digest' => self::scoringConfigDigest(),
                'scoring_weights' => self::scoringWeights(),
                'authority'       => 'NONE',
                'status'          => $status,
                'reason'          => $reason,
                'total_evaluated' => 0,
                'actionable_count'=> 0,
                'returned_count'  => 0,
                'latency_ms'      => round((microtime(true) - $startTime) * 1000.0, 2),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $retrievalResult
     * @param array<int, mixed> $retrievedItems
     * @return array{valid: bool, reason: string, scope_id: ?string, accepted_items: array<int, array<string, mixed>>, rejected_count: int}
     */
    private function validateAuthorizationScope(
        UserIdentity $actor,
        array $filters,
        array $retrievalResult,
        array $retrievedItems
    ): array {
        $scope = $retrievalResult['authorization_scope'] ?? null;
        if (!is_array($scope)) {
            return $this->invalidScope('AI02 authorization scope envelope is missing');
        }

        $scopeId = $scope['scope_id'] ?? null;
        $candidateIds = $scope['candidate_ids'] ?? null;
        $version = $scope['version'] ?? null;
        if (!is_string($scopeId)
            || $scopeId === ''
            || $version !== RetrieveRelevantTopics::AUTHORIZATION_SCOPE_VERSION
            || !is_array($candidateIds)
        ) {
            return $this->invalidScope('AI02 authorization scope envelope is malformed');
        }

        $normalizedIds = [];
        foreach ($candidateIds as $candidateId) {
            if (!is_int($candidateId) || $candidateId <= 0) {
                return $this->invalidScope('AI02 authorization scope contains an invalid candidate ID');
            }
            $normalizedIds[] = $candidateId;
        }
        $normalizedIds = array_values(array_unique($normalizedIds));
        sort($normalizedIds, SORT_NUMERIC);
        if (count($normalizedIds) !== count($candidateIds)) {
            return $this->invalidScope('AI02 authorization scope contains duplicate candidate IDs');
        }

        $expectedScopeId = RetrieveRelevantTopics::deriveAuthorizationScopeId(
            $actor,
            $filters,
            $normalizedIds
        );
        if (!hash_equals($expectedScopeId, $scopeId)) {
            return $this->invalidScope('AI02 authorization scope identifier does not match actor, filters, and candidate set');
        }

        $authorizedSet = array_fill_keys($normalizedIds, true);
        $acceptedItems = [];
        $rejectedCount = 0;
        foreach ($retrievedItems as $item) {
            $itemScopeId = is_array($item)
                ? ($item['provider_provenance']['authorization_scope_id'] ?? null)
                : null;
            $topicId = is_array($item) ? ($item['topic_id'] ?? null) : null;
            $isBound = is_string($itemScopeId) && hash_equals($scopeId, $itemScopeId);
            if (!is_int($topicId) || !isset($authorizedSet[$topicId]) || !$isBound) {
                $rejectedCount++;
                continue;
            }
            $acceptedItems[] = $item;
        }

        return [
            'valid' => true,
            'reason' => $rejectedCount > 0
                ? 'One or more candidates were rejected because they were outside or unbound from the AI02 authorization scope'
                : 'All candidates are bound to the AI02 authorization scope',
            'scope_id' => $scopeId,
            'accepted_items' => $acceptedItems,
            'rejected_count' => $rejectedCount,
        ];
    }

    /** @return array{valid: false, reason: string, scope_id: null, accepted_items: array<int, array<string, mixed>>, rejected_count: int} */
    private function invalidScope(string $reason): array
    {
        return [
            'valid' => false,
            'reason' => $reason,
            'scope_id' => null,
            'accepted_items' => [],
            'rejected_count' => 0,
        ];
    }

    /**
     * @param array<string, mixed> $availability
     * @return array{valid: bool, reason: string, max_slots: int, available_slots: int}
     */
    private function validateSlotAvailability(array $availability): array
    {
        foreach (['max_slots', 'registered_slots', 'available_slots'] as $key) {
            if (!array_key_exists($key, $availability) || !is_int($availability[$key])) {
                return [
                    'valid' => false,
                    'reason' => "Missing or non-integer slot field: {$key}",
                    'max_slots' => 0,
                    'available_slots' => 0,
                ];
            }
        }

        $maxSlots = $availability['max_slots'];
        $registeredSlots = $availability['registered_slots'];
        $availableSlots = $availability['available_slots'];
        if ($maxSlots < 1
            || $registeredSlots < 0
            || $registeredSlots > $maxSlots
            || $availableSlots < 0
            || $availableSlots !== ($maxSlots - $registeredSlots)
        ) {
            return [
                'valid' => false,
                'reason' => 'Slot values are inconsistent or outside the authoritative quota range',
                'max_slots' => 0,
                'available_slots' => 0,
            ];
        }

        return [
            'valid' => true,
            'reason' => 'Authoritative slot data is complete and internally consistent',
            'max_slots' => $maxSlots,
            'available_slots' => $availableSlots,
        ];
    }

    /**
     * @param array<string, mixed> $item
     * @param array<string, mixed> $retrievalProvenance
     */
    private function buildRetrievalExplanation(
        float $score,
        array $item,
        array $retrievalProvenance
    ): string {
        $mode = is_string($item['retrieval_mode'] ?? null)
            ? $item['retrieval_mode']
            : (string)($retrievalProvenance['mode'] ?? RetrievalMode::UNAVAILABLE);
        $model = (string)($item['provider_provenance']['model'] ?? 'unknown');

        $label = match ($mode) {
            RetrievalMode::LEXICAL_BM25 => 'Điểm truy vấn từ vựng BM25',
            RetrievalMode::LEXICAL_TFIDF => 'Điểm truy vấn từ vựng TF-IDF',
            RetrievalMode::SEMANTIC_REAL => 'Điểm truy vấn ngữ nghĩa',
            RetrievalMode::HYBRID_REAL => 'Điểm truy vấn kết hợp ngữ nghĩa và từ vựng',
            default => 'Điểm truy vấn ở chế độ không khả dụng',
        };
        $degradedSuffix = ($retrievalProvenance['degraded'] ?? false) === true
            ? ' [thực thi suy giảm có khai báo]'
            : '';

        return $label . ': ' . round($score, 4) . " ({$model})" . $degradedSuffix . '.';
    }

    /** @return array{retrieval: float, self_declared_skill: float, self_declared_expertise: float} */
    private static function scoringWeights(): array
    {
        return [
            'retrieval' => self::RETRIEVAL_WEIGHT,
            'self_declared_skill' => self::SELF_DECLARED_SKILL_WEIGHT,
            'self_declared_expertise' => self::SELF_DECLARED_EXPERTISE_WEIGHT,
        ];
    }

    private static function scoringConfigDigest(): string
    {
        return hash('sha256', self::SCORING_FORMULA_VERSION . '|' . self::SCORING_FORMULA);
    }

    /**
     * @param array<string, mixed> $retrievalProvenance
     * @param array<string, mixed> $scopeValidation
     */
    private function buildStudentEmptyResponse(
        StudentAcademicProfileView $studentProfile,
        string $actorRole,
        int $actorId,
        string $status,
        string $reason,
        float $startTime,
        array $retrievalProvenance,
        array $scopeValidation
    ): array {
        return [
            'student' => $studentProfile->toActorArray($actorRole, $actorId),
            'recommendations' => [],
            'provenance' => [
                'strategy' => 'CONSTRAINT_AWARE_HEURISTIC',
                'scoring_classification' => self::SCORING_CLASSIFICATION,
                'scoring_formula' => self::SCORING_FORMULA,
                'scoring_formula_version' => self::SCORING_FORMULA_VERSION,
                'scoring_config_digest' => self::scoringConfigDigest(),
                'scoring_weights' => self::scoringWeights(),
                'authority' => 'NONE',
                'status' => $status,
                'reason' => $reason,
                'retrieval_mode' => $retrievalProvenance['mode'] ?? RetrievalMode::UNAVAILABLE,
                'retrieval_degraded' => $retrievalProvenance['degraded'] ?? false,
                'authorization_scope_id' => $scopeValidation['scope_id'] ?? null,
                'authorization_rejected_count' => $scopeValidation['rejected_count'] ?? 0,
                'authorization_binding' => 'IN_PROCESS_DETERMINISTIC',
                'authorization_trust_boundary' => 'NOT_CRYPTOGRAPHIC_AUTHENTICATION',
                'total_evaluated' => 0,
                'actionable_count' => 0,
                'returned_count' => 0,
                'latency_ms' => round((microtime(true) - $startTime) * 1000.0, 2),
            ],
        ];
    }
}
