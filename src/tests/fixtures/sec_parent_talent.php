<?php

declare(strict_types=1);

/**
 * AITalentHunterService
 * 
 * Module 2: AI Talent Hunter
 * Sử dụng thuật toán Cosine Similarity để so khớp năng lực sinh viên với yêu cầu đề tài.
 * Kết hợp với Trust Score của doanh nghiệp để làm trọng số ưu tiên.
 */
class SecParentTalentHunterService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Tìm kiếm Top 10 sinh viên phù hợp nhất với đề tài bằng Semantic Search.
     * Thuật toán: Gemini Embeddings (Vector Space) + Business Trust Score Weighting.
     */
    public function findMatchingStudents(int $topicId): array
    {
        // 1. Lấy vector nhúng (Embeddings) của đề tài và Trust Score
        $stmt = $this->db->prepare("
            SELECT et.skills_vector, e.trust_score 
            FROM enterprise_topics et
            JOIN enterprises e ON et.enterprise_id = e.id
            WHERE et.id = ?
        ");
        $stmt->execute([$topicId]);
        $topicData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$topicData || !$topicData['skills_vector']) {
            throw new Exception("Đề tài chưa được Vector hóa bằng Gemini API.");
        }

        // Chuyển đổi chuỗi JSON vector (mảng float) về mảng PHP
        $topicVector = json_decode($topicData['skills_vector'], true);
        $trustScore = (float)($topicData['trust_score'] ?? 5.0);

        // 2. Lấy danh sách sinh viên đã được nhúng vector năng lực (Semantic Vector)
        $studentStmt = $this->db->query("
            SELECT id, full_name, username as student_code, expertise_vector, skills, gpa, expertise 
            FROM users 
            WHERE role = 'student' AND expertise_vector IS NOT NULL AND is_active = 1
        ");
        $students = $studentStmt->fetchAll(PDO::FETCH_ASSOC);

        $rankings = [];

        foreach ($students as $student) {
            $studentVector = json_decode($student['expertise_vector'], true);
            
            // Kiểm tra định dạng vector (phải là mảng số thực)
            if (!is_array($studentVector) || empty($studentVector) || !isset($studentVector[0])) {
                continue; 
            }

            // Tính độ tương đồng Cosine trong không gian 768 chiều (Semantic Similarity)
            $similarity = $this->calculateSemanticSimilarity($topicVector, $studentVector);

            // Áp dụng trọng số Trust Score
            $trustWeight = $trustScore / 5.0;
            $finalScore = $similarity * $trustWeight;

            if ($finalScore > 0.1) { // Lọc bỏ các kết quả quá kém
                $rankings[] = [
                    'student_id' => $student['id'],
                    'full_name' => $student['full_name'],
                    'student_code' => $student['student_code'],
                    'match_score' => round($finalScore * 100, 2),
                    'raw_similarity' => round($similarity * 100, 2),
                    'expertise_vector' => $student['expertise_vector'],
                    'skills' => $student['skills'],
                    'student_gpa' => (float)($student['gpa'] ?? 0.0),
                    'expertise' => $student['expertise']
                ];
            }
        }

        // 3. Sắp xếp giảm dần theo match_score và lấy Top 10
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
