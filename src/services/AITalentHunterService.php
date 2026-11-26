<?php

declare(strict_types=1);

/**
 * AITalentHunterService
 * 
 * Module 2: AI Talent Hunter
 * Sử dụng thuật toán Cosine Similarity để so khớp năng lực sinh viên với yêu cầu đề tài.
 * Kết hợp với Trust Score của doanh nghiệp để làm trọng số ưu tiên.
 */
require_once __DIR__ . '/AiProductDisclosureScope.php';
require_once __DIR__ . '/EnterpriseTopicVectorService.php';

class AITalentHunterService
{
    private PDO $db;
    private ?EnterpriseTopicVectorService $vectorService;
    /** @var array{mode:string,provider:string,vector_synced:bool,degraded_reason:?string} */
    private array $lastMatchMeta = [
        'mode'            => 'UNINITIALIZED',
        'provider'        => 'none',
        'vector_synced'   => false,
        'degraded_reason' => null,
    ];

    public function __construct(PDO $db, ?EnterpriseTopicVectorService $vectorService = null)
    {
        $this->db = $db;
        $this->vectorService = $vectorService;
    }

    public function getLastMatchMeta(): array
    {
        return $this->lastMatchMeta;
    }

    /**
     * Tìm kiếm Top 10 sinh viên phù hợp nhất với đề tài.
     * Ưu tiên Semantic Cosine trên vector 384 chiều (intfloat/multilingual-e5-small);
     * tự động chuyển sang BM25 Lexical Fallback nếu dịch vụ embedding gián đoạn hoặc chưa đồng bộ vector.
     */
    public function findMatchingStudents(int $topicId, ?int $actorAccountId = null): array
    {
        try {
            $uid = $actorAccountId ?? (function_exists('currentUser') ? (int)currentUser() : (int)($_SESSION['user_id'] ?? 0));
            $context = (new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($this->db))->resolve($uid);
            $enterpriseId = $context->enterpriseId;
        } catch (DomainException $e) {
            throw new DomainException('B2B_IDENTITY_MAPPING_REQUIRES_DOMAIN_DECISION', 0, $e);
        }

        $stmt = $this->db->prepare("
            SELECT et.id, et.title, et.description, et.skill_requirements, et.skills_vector, e.trust_score 
            FROM enterprise_topics et
            JOIN enterprises e ON et.enterprise_id = e.id
            WHERE et.id = ? AND et.enterprise_id = ?
        ");
        $stmt->execute([$topicId, $enterpriseId]);
        $topicData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$topicData) {
            throw new DomainException('ENTERPRISE_RESOURCE_DENIED');
        }

        $vecSvc = $this->vectorService ?? new EnterpriseTopicVectorService($this->db);
        $topicVector = !empty($topicData['skills_vector']) ? json_decode((string)$topicData['skills_vector'], true) : null;
        $degradedReason = null;

        if (!is_array($topicVector) || count($topicVector) !== 384) {
            $vecRes = $vecSvc->vectorizeTopic(
                $topicId,
                (string)($topicData['title'] ?? ''),
                (string)($topicData['description'] ?? ''),
                (string)($topicData['skill_requirements'] ?? '')
            );
            if ($vecRes['status'] === 'SYNCED') {
                $fresh = $this->db->prepare("SELECT skills_vector FROM enterprise_topics WHERE id = ?");
                $fresh->execute([$topicId]);
                $topicVector = json_decode((string)$fresh->fetchColumn(), true);
            } else {
                $topicVector = null;
                $degradedReason = $vecRes['error'] ?? $vecRes['status'];
            }
        }

        $trustScore = (float)($topicData['trust_score'] ?? 5.0);
        $trustWeight = max(0.5, min(1.5, $trustScore / 5.0));

        // 2. Lấy danh sách sinh viên đã Opt-in cho Doanh nghiệp (B2B Candidate Discovery)
        $studentStmt = $this->db->query("
            SELECT u.id, u.full_name, u.username as student_code, u.expertise_vector, u.skills, u.expertise 
            FROM users u 
            JOIN system_settings s ON s.setting_key = CONCAT('optin_b2b_candidate_', u.id) AND s.setting_value = '1'
            WHERE u.role = 'student' AND COALESCE(u.is_deleted, 0) = 0 AND u.is_active = 1 AND u.account_status = 'active' AND u.deleted_at IS NULL
        ");
        $students = $studentStmt->fetchAll(PDO::FETCH_ASSOC);

        $topicLexText = trim(implode(' ', [
            (string)($topicData['title'] ?? ''),
            (string)($topicData['skill_requirements'] ?? ''),
            (string)($topicData['description'] ?? ''),
        ]));

        $rankings = [];
        $usedSemanticCount = 0;

        foreach ($students as $student) {
            $studentVector = null;
            if (is_array($topicVector)) {
                $studentVector = $vecSvc->ensureStudentVector(
                    (int)$student['id'],
                    $student['expertise_vector'] ?? null,
                    (string)($student['skills'] ?? ''),
                    (string)($student['expertise'] ?? '')
                );
            }

            $similarity = 0.0;
            $rowMode = 'BM25_LEXICAL_FALLBACK';
            if (is_array($topicVector) && is_array($studentVector) && count($topicVector) === count($studentVector)) {
                $similarity = $this->calculateSemanticSimilarity($topicVector, $studentVector);
                $rowMode = 'SEMANTIC_EMBEDDING_COSINE';
                $usedSemanticCount++;
            } else {
                $studentLexText = trim((string)($student['skills'] ?? '') . ' ' . (string)($student['expertise'] ?? ''));
                $similarity = EnterpriseTopicVectorService::lexicalFallbackScore($topicLexText, $studentLexText);
            }

            $finalScore = $similarity * $trustWeight;
            if ($finalScore > 0.1) {
                $rankings[] = [
                    'student_id'     => $student['id'],
                    'full_name'      => $student['full_name'],
                    'student_code'   => $student['student_code'],
                    'match_score'    => round(min(100.0, $finalScore * 100), 2),
                    'raw_similarity' => round(min(100.0, $similarity * 100), 2),
                    'skills'         => $student['skills'],
                    'expertise'      => $student['expertise'],
                    'match_mode'     => $rowMode,
                ];
            }
        }

        $isSemantic = is_array($topicVector) && ($usedSemanticCount > 0 || empty($students)) && $degradedReason === null;
        $this->lastMatchMeta = [
            'mode'            => $isSemantic ? 'SEMANTIC_EMBEDDING_COSINE' : 'BM25_LEXICAL_FALLBACK',
            'provider'        => $isSemantic ? 'local_embedding_sidecar' : 'lexical_bm25_core',
            'vector_synced'   => is_array($topicVector),
            'degraded_reason' => $degradedReason ?? (!$isSemantic && !empty($students) ? 'STUDENT_VECTOR_UNAVAILABLE' : null),
        ];

        usort($rankings, fn($a, $b) => $b['match_score'] <=> $a['match_score']);
        return array_slice($rankings, 0, 10);
    }

    /**
     * Thuật toán Cosine Similarity cho Vector nhúng (Float Array)
     * Đây là cách tiếp cận Semantic Search hiện đại thay vì so khớp từ khóa.
     */
    private function calculateSemanticSimilarity(array $vecA, array $vecB): float
    {
        if (count($vecA) !== count($vecB)) return 0.0;

        $dotProduct = 0;
        $normA = 0;
        $normB = 0;

        foreach ($vecA as $i => $val) {
            $dotProduct += $val * $vecB[$i];
            $normA += $val * $val;
            $normB += $vecB[$i] * $vecB[$i];
        }

        $div = sqrt($normA) * sqrt($normB);
        return ($div == 0) ? 0.0 : $dotProduct / $div;
    }
}
