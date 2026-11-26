<?php

declare(strict_types=1);

/**
 * services/AIMatchMaker.php
 * 
 * Phân hệ AI MatchMaker: Tư vấn và gợi ý đề tài chủ động.
 * Kết hợp Content-based Filtering (Skills/GPA) và Collaborative Filtering cơ bản.
 * Tuân thủ PSR-12.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/AiService.php';
require_once __DIR__ . '/DataRedactionService.php';
require_once __DIR__ . '/AiProductDisclosureScope.php';


class AIMatchMaker
{
    /**
     * Gợi ý danh sách đề tài phù hợp nhất cho sinh viên dựa trên Text Input.
     */
    public function suggestTopics(int $studentId, string $inputText, int $limit = 5): array
    {
        $scope = AiProductDisclosureScope::fromServerSession($GLOBALS['conn']);
        $scope->requireStudentSelf($studentId);
        // 1. Phân tích Profile Sinh viên
        $student = fetchOne("SELECT skills, gpa, expertise_vector, thesis_eligible FROM users WHERE id = ?", [$studentId]);
        if (!$student) {
            return [];
        }

        $studentSkills = strtolower($student['skills'] . ' ' . $inputText);
        $isEligible = (int)$student['thesis_eligible'];

        // 2. Lấy danh sách đề tài hiện có (đã duyệt, đang mở và chưa có người đăng ký)
        $whereSql = "WHERE t.approval_status = 'approved' AND t.status = 'open' AND t.deleted_at IS NULL AND t.is_deleted = 0 AND u.is_active = 1 AND u.deleted_at IS NULL AND u.is_deleted = 0";
        $params = [];

        // Lọc theo điều kiện của sinh viên
        if ($isEligible === 0) {
            $whereSql .= " AND t.type = 'internship'";
        }

        $topics = fetchAll("SELECT t.*, u.full_name as lecturer_name
                           FROM topics t
                           JOIN users u ON t.lecturer_id = u.id
                           $whereSql
                           AND t.id NOT IN (SELECT topic_id FROM registrations WHERE status IN ('pending', 'approved'))", $params);

        // 3. Xử lý Vector (Ưu tiên generate từ Input Text để matching chính xác nhất)
        $studentVector = [];

        if (!empty($inputText)) {
            try {
                $ai = new AiService();
                // TẦNG 1: Ẩn danh hóa dữ liệu (Data Anonymization) trước khi gửi qua API
                $redactor = new DataRedactionService();
                $safeInput = $redactor->redact($inputText);

                $studentVector = $ai->getEmbedding($safeInput);
            } catch (\Throwable $e) {
                // Fallback to profile vector if API fails
                $decoded = json_decode($student['expertise_vector'] ?? '[]', true);
                $studentVector = is_array($decoded) ? $decoded : [];
            }
        } else {
            $decoded = json_decode($student['expertise_vector'] ?? '[]', true);
            $studentVector = is_array($decoded) ? $decoded : [];
        }

        $scoredTopics = [];
        $skillsArray = array_filter(array_map('trim', explode(',', str_replace([' ', '/', ';'], ',', $studentSkills))));

        foreach ($topics as $topic) {
            $score = 0.0;
            $tags = [];
            $matchCount = 0;

            // --- Lọc nội dung (Content-based) ---
            if (!empty($skillsArray)) {
                $topicText = strtolower($topic['title'] . ' ' . ($topic['description'] ?? '') . ' ' . ($topic['skill_requirements'] ?? ''));
                foreach ($skillsArray as $skill) {
                    if (strlen($skill) > 2 && str_contains($topicText, $skill)) {
                        $matchCount++;
                    }
                }
                if ($matchCount > 0) {
                    $score += ($matchCount / max(1, count($skillsArray))) * 40.0; // scale to 100 base
                    $tags[] = 'keyword';
                }
            }

            // --- Vector Similarity (Trọng số lớn hơn nếu có) ---
            $topicVector = json_decode($topic['description_vector'] ?? '[]', true);
            if (!empty($studentVector) && !empty($topicVector)) {
                $similarity = $this->calculateCosineSimilarity($studentVector, $topicVector);
                $score += $similarity * 60.0;
                $tags[] = 'vector';
            } else {
                // Điểm cơ sở tất định dựa trên độ khớp từ khóa khi chưa có vector
                $keywordRatio = !empty($skillsArray) ? ($matchCount / max(1, count($skillsArray))) : 0;
                $score += 30.0 + ($keywordRatio * 30.0);
            }

            // --- Điều kiện GPA (Trọng số học thuật tất định) ---
            $gpa = (float)($student['gpa'] ?? 0);
            if ($gpa >= 3.6) {
                $score += 15.0;
            } elseif ($gpa >= 3.2) {
                $score += 10.0;
            } elseif ($gpa >= 2.8) {
                $score += 5.0;
            }


            // --- Lấy dữ liệu RLHF (phản hồi trước đó) ---
            $feedback = fetchOne("SELECT is_relevant FROM ai_feedbacks WHERE student_id = ? AND topic_id = ?", [$studentId, $topic['id']]);
            if ($feedback) {
                if ($feedback['is_relevant'] == 1) {
                    $score += 20; // Tăng điểm nếu đã từng thích đề tài tương tự
                    $tags[] = 'rlhf';
                } else {
                    $score -= 30; // Giảm mạnh nếu đã từng bỏ qua
                }
            }

            if ($score > 0 || empty($inputText)) {
                // Nếu không có input, cho điểm base dựa trên độ mới/phổ biến
                if (empty($inputText) && empty($student['skills'])) {
                    $score = 70 + ($topic['id'] % 15); // Simulated score
                }

                // Xây dựng lý do gợi ý
                $reason = "Đề tài thuộc xu hướng công nghệ mới trong kỳ học này.";
                if ($matchCount > 0) {
                    $matchedSkills = array_filter($skillsArray, fn($s) => str_contains($topicText, $s));
                    $reason = "Dựa trên kỹ năng " . implode(', ', array_slice($matchedSkills, 0, 2)) . " của bạn.";
                }
                if (($student['gpa'] ?? 0) >= 3.2) {
                    $reason .= " Cộng với điểm GPA ấn tượng (" . $student['gpa'] . ").";
                }

                $scoredTopics[] = [
                    'id'       => $topic['id'],
                    'title'    => $topic['title'],
                    'desc'     => mb_substr(strip_tags($topic['description'] ?? ''), 0, 150, 'UTF-8') . '...',
                    'lecturer' => $topic['lecturer_name'],
                    'type'     => $topic['type'],
                    'score'    => min(99, max(50, round($score))), // Normalize to 50-99%
                    'tags'     => array_unique($tags),
                    'reason'   => $reason
                ];
            }
        }

        // Sắp xếp theo điểm số giảm dần
        usort($scoredTopics, function ($a, $b) {
            return $b['score'] <=> $a['score'];
        });

        return array_slice($scoredTopics, 0, $limit);
    }

    /**
     * Gợi ý danh sách giảng viên phù hợp dựa trên Text Input.
     */
    public function suggestLecturers(int $studentId, string $inputText, int $limit = 5): array
    {
        $scope = AiProductDisclosureScope::fromServerSession($GLOBALS['conn']);
        $scope->requireStudentSelf($studentId);
        $student = fetchOne("SELECT skills, expertise_vector FROM users WHERE id = ?", [$studentId]);
        if (!$student) return [];

        $studentText = strtolower($student['skills'] . ' ' . $inputText);
        $skillsArray = array_filter(array_map('trim', explode(',', str_replace(' ', ',', $studentText))));

        // Lấy giảng viên còn slot
        $lecturers = fetchAll("
            SELECT u.*,
            (SELECT COUNT(*) FROM registrations WHERE lecturer_id = u.id AND status IN ('pending', 'approved')) as current_students
            FROM users u WHERE role = 'lecturer' AND is_active = 1 AND deleted_at IS NULL AND is_deleted = 0
        ");

        // 3. Xử lý Vector cho Giảng viên
        $studentVector = [];
        if (!empty($inputText)) {
            try {
                $ai = new AiService();
                // TẦNG 1: Ẩn danh hóa dữ liệu đầu vào cho Giảng viên
                $redactor = new DataRedactionService();
                $safeInput = $redactor->redact($inputText);
                $studentVector = $ai->getEmbedding($safeInput);
            } catch (\Throwable $e) {
                $decoded = json_decode($student['expertise_vector'] ?? '[]', true);
                $studentVector = is_array($decoded) ? $decoded : [];
            }
        } else {
            $decoded = json_decode($student['expertise_vector'] ?? '[]', true);
            $studentVector = is_array($decoded) ? $decoded : [];
        }

        $scoredLecturers = [];

        foreach ($lecturers as $lec) {
            if (($lec['max_students_quota'] ?? 0) > 0 && $lec['current_students'] >= $lec['max_students_quota']) {
                continue; // Hết slot
            }

            $score = 0.0;
            $tags = [];
            $matchCount = 0;

            if (!empty($skillsArray)) {
                $lecText = strtolower($lec['expertise'] . ' ' . $lec['skills']);
                foreach ($skillsArray as $skill) {
                    if (strlen($skill) > 2 && str_contains($lecText, $skill)) {
                        $matchCount++;
                    }
                }
                if ($matchCount > 0) {
                    $score += ($matchCount / max(1, count($skillsArray))) * 50.0;
                    $tags[] = 'keyword';
                }
            }

            // --- Vector Similarity (Nếu có) ---
            $lecVector = json_decode($lec['expertise_vector'] ?? '[]', true);
            if (!empty($studentVector) && !empty($lecVector)) {
                $similarity = $this->calculateCosineSimilarity($studentVector, $lecVector);
                $score += $similarity * 50.0;
                $tags[] = 'vector';
            } else {
                // Điểm cơ sở tất định khi chưa có vector
                $keywordRatio = !empty($skillsArray) ? ($matchCount / max(1, count($skillsArray))) : 0;
                $score += 35.0 + ($keywordRatio * 25.0);
            }


            if ($score > 0) {
                $desc = '';
                if (!empty($lec['expertise'])) $desc .= "Chuyên môn: " . $lec['expertise'] . ". ";
                if (!empty($lec['skills'])) $desc .= "Kỹ năng: " . $lec['skills'] . ".";

                $reason = "Giảng viên có cùng hướng nghiên cứu với định hướng của bạn.";
                if ($matchCount > 0) {
                    $matchedSkills = array_filter($skillsArray, fn($s) => str_contains($lecText, $s));
                    $reason = "Phù hợp với thế mạnh " . implode(', ', array_slice($matchedSkills, 0, 2)) . " của bạn.";
                }

                $scoredLecturers[] = [
                    'id'    => $lec['id'],
                    'title' => "TS. " . $lec['full_name'], // Giả sử học hàm TS
                    'desc'  => $desc ?: 'Chuyên gia nghiên cứu công nghệ.',
                    'sub'   => $lec['department'] ?? 'Khoa CNTT',
                    'score' => min(99, max(50, round($score))),
                    'tags'  => array_unique($tags),
                    'reason' => $reason
                ];
            }
        }

        usort($scoredLecturers, function ($a, $b) {
            return $b['score'] <=> $a['score'];
        });

        return array_slice($scoredLecturers, 0, $limit);
    }

    private function calculateCosineSimilarity(array $vec1, array $vec2): float
    {
        $dotProduct = 0;
        $normA = 0;
        $normB = 0;

        $count = min(count($vec1), count($vec2));
        if ($count === 0) return 0;

        for ($i = 0; $i < $count; $i++) {
            $dotProduct += $vec1[$i] * $vec2[$i];
            $normA += $vec1[$i] ** 2;
            $normB += $vec2[$i] ** 2;
        }

        $norm = sqrt($normA) * sqrt($normB);
        return ($norm == 0) ? 0 : $dotProduct / $norm;
    }
}
