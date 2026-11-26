<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use Exception;
use PDOException;

/**
 * EnterpriseController
 * 
 * Phân hệ Doanh nghiệp (B2B Enterprise Portal)
 * Xử lý logic đăng đề tài, tìm kiếm nhân tài và chấm điểm thực tập.
 * 
 * @author Senior Backend Engineer
 */
class EnterpriseController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Logic Doanh nghiệp đăng tải đề tài mới
     * 
     * @param int $enterpriseId
     * @param array $topicData ['title', 'description', 'skills_required', 'budget']
     * @return int ID của đề tài vừa tạo
     * @throws Exception
     */
    public function postTopic(int $enterpriseId, array $topicData): int
    {
        try {
            $this->db->beginTransaction();

            $sql = "INSERT INTO enterprise_topics (enterprise_id, title, description, skill_requirements, budget_sponsored) 
                    VALUES (:enterprise_id, :title, :description, :skill_requirements, :budget_sponsored)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'enterprise_id'      => $enterpriseId,
                'title'              => $topicData['title'],
                'description'        => $topicData['description'],
                'skill_requirements' => $topicData['skills_required'] ?? null,
                'budget_sponsored'   => $topicData['budget'] ?? 0,
            ]);

            $topicId = (int)$this->db->lastInsertId();
            
            $this->db->commit();
            return $topicId;

        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Error in postTopic: " . $e->getMessage());
            throw new Exception("Lỗi khi đăng tải đề tài: " . $e->getMessage());
        }
    }

    /**
     * Logic Doanh nghiệp tìm kiếm sinh viên dựa trên kỹ năng
     * Sử dụng JOIN giữa bảng users và skills (thông qua bảng trung gian user_skills)
     * 
     * @param string $skillsKeyword
     * @return array Danh sách sinh viên tìm thấy
     */
    public function searchTalent(string $skillsKeyword): array
    {
        $sql = "SELECT u.id, u.full_name, u.email, GROUP_CONCAT(s.skill_name) as skill_list
                FROM users u
                JOIN user_skills us ON u.id = us.user_id
                JOIN skills s ON us.skill_id = s.id
                WHERE u.role = 'student' 
                AND s.skill_name LIKE :keyword
                GROUP BY u.id";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['keyword' => '%' . $skillsKeyword . '%']);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error in searchTalent: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Logic Doanh nghiệp chấm điểm sinh viên và ký số bảo mật
     * Chống chối bỏ bằng digital_signature_hash (HMAC SHA-256)
     * 
     * @param int $internshipId
     * @param float $score
     * @param string $comment
     * @param string $privateKey Mã khóa riêng (giả lập) để ký số
     * @return bool
     * @throws Exception
     */
    public function evaluateAndSign(int $internshipId, float $score, string $comment, string $privateKey): bool
    {
        try {
            $this->db->beginTransaction();

            // 1. Lấy thông tin sinh viên từ bản ghi thực tập
            $stmt = $this->db->prepare("SELECT student_id FROM enterprise_internships WHERE id = ? FOR UPDATE");
            $stmt->execute([$internshipId]);
            $internship = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$internship) {
                throw new Exception("Không tìm thấy bản ghi thực tập.");
            }

            $studentId = $internship['student_id'];

            // 2. Gom nhóm dữ liệu để ký số [Điểm số + Nhận xét + Mã sinh viên]
            // Format: score|comment|student_id
            $dataToSign = sprintf("%.1f|%s|%d", $score, trim($comment), (int)$studentId);

            // 3. Băm bằng HMAC SHA-256 kết hợp private key
            $signatureHash = hash_hmac('sha256', $dataToSign, $privateKey);

            // 4. Cập nhật bảng điểm và khóa bằng digital_signature_hash
            $sql = "UPDATE enterprise_internships 
                    SET score = :score, 
                        comment = :comment, 
                        digital_signature_hash = :hash, 
                        signed_at = NOW()
                    WHERE id = :id AND digital_signature_hash IS NULL"; 

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                'score'   => $score,
                'comment' => $comment,
                'hash'    => $signatureHash,
                'id'      => $internshipId
            ]);

            if ($stmt->rowCount() === 0) {
                throw new Exception("Bản ghi đã được ký hoặc không thể cập nhật.");
            }

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Error in evaluateAndSign: " . $e->getMessage());
            throw $e;
        }
    }
}
