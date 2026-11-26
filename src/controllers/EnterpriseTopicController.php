<?php

declare(strict_types=1);

/**
 * EnterpriseTopicController
 * 
 * Module 1: Enterprise Core & Marketplace
 * Quản lý hồ sơ doanh nghiệp, đề tài và xử lý đơn ứng tuyển từ sinh viên.
 */
require_once __DIR__ . '/../services/AiProductDisclosureScope.php';

class EnterpriseTopicController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // =========================================================================
    // SECTION: ENTERPRISE PROFILE (Core)
    // =========================================================================

    /**
     * Cập nhật hồ sơ và upload giấy phép kinh doanh để xác thực.
     */
    public function verifyEnterprise(int $enterpriseId, string $licensePath): bool
    {
        AiProductDisclosureScope::fromServerSession($this->db)->requireEnterpriseContext();
        $stmt = $this->db->prepare("
            UPDATE enterprises 
            SET license_path = ?, is_verified = 0 
            WHERE id = ?
        ");
        return $stmt->execute([$licensePath, $enterpriseId]);
    }

    // =========================================================================
    // SECTION: TOPIC MANAGEMENT (CRUD)
    // =========================================================================

    /**
     * Tạo đề tài mới kèm theo vector kỹ năng phục vụ AI Talent Hunter.
     */
    public function createTopic(int $enterpriseId, array $data): int
    {
        AiProductDisclosureScope::fromServerSession($this->db)->requireEnterpriseContext();
        $skillsInput = $data['skills'] ?? [];
        $skills = is_array($skillsInput) ? $skillsInput : array_map('trim', explode(',', $skillsInput));
        $skillsVector = json_encode($this->generateMockVector($skills));

        $stmt = $this->db->prepare("
            INSERT INTO enterprise_topics (
                enterprise_id, title, description, skill_requirements, 
                budget_sponsored, status, skills_vector, audit_status, commitment_hash
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?)
        ");

        $stmt->execute([
            $enterpriseId,
            $data['title'],
            $data['description'],
            implode(', ', $skills),
            $data['budget'] ?? 0,
            'active',
            $skillsVector,
            $data['commitment_hash'] ?? null
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Cập nhật thông tin đề tài.
     */
    public function updateTopic(int $topicId, array $data): bool
    {
        AiProductDisclosureScope::fromServerSession($this->db)->requireEnterpriseContext();
        $sql = "UPDATE enterprise_topics SET title = ?, description = ?, budget_sponsored = ?, status = ? ";
        $params = [$data['title'], $data['description'], $data['budget'], $data['status']];

        if (isset($data['skills'])) {
            $skills = is_array($data['skills']) ? $data['skills'] : array_map('trim', explode(',', $data['skills']));
            $sql .= ", skill_requirements = ?, skills_vector = ? ";
            $params[] = implode(', ', $skills);
            $params[] = json_encode($this->generateMockVector($skills));
        }

        $sql .= " WHERE id = ?";
        $params[] = $topicId;

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Xóa đề tài.
     */
    public function deleteTopic(int $topicId, int $enterpriseId): bool
    {
        AiProductDisclosureScope::fromServerSession($this->db)->requireEnterpriseContext();
        $stmt = $this->db->prepare("DELETE FROM enterprise_topics WHERE id = ? AND enterprise_id = ?");
        return $stmt->execute([$topicId, $enterpriseId]);
    }

    /**
     * Lấy danh sách đề tài của một doanh nghiệp (Bản đơn giản).
     */
    public function listTopics(int $enterpriseId): array
    {
        AiProductDisclosureScope::fromServerSession($this->db)->requireEnterpriseContext();
        $stmt = $this->db->prepare("SELECT * FROM enterprise_topics WHERE enterprise_id = ? ORDER BY created_at DESC");
        $stmt->execute([$enterpriseId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy danh sách đề tài kèm theo số lượng ứng tuyển thực tế.
     */
    public function listTopicsWithStats(int $enterpriseId): array
    {
        AiProductDisclosureScope::fromServerSession($this->db)->requireEnterpriseContext();
        $stmt = $this->db->prepare("
            SELECT et.*, 
                   (SELECT COUNT(*) FROM topic_applications WHERE topic_id = et.id) as applicant_count
            FROM enterprise_topics et 
            WHERE et.enterprise_id = ? 
            ORDER BY et.created_at DESC
        ");
        $stmt->execute([$enterpriseId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy thống kê tổng quan cho Dashboard.
     */
    public function getStats(int $enterpriseId): array
    {
        AiProductDisclosureScope::fromServerSession($this->db)->requireEnterpriseContext();
        $stats = [];
        
        // Tổng số đề tài
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM enterprise_topics WHERE enterprise_id = ?");
        $stmt->execute([$enterpriseId]);
        $stats['total_topics'] = (int)$stmt->fetchColumn();

        // Sinh viên đang thực tập
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM enterprise_internships WHERE enterprise_id = ? AND status = 'ongoing'");
        $stmt->execute([$enterpriseId]);
        $stats['active_interns'] = (int)$stmt->fetchColumn();

        // Tổng số đơn ứng tuyển chưa xử lý
        $stmt = $this->db->prepare("
            SELECT COUNT(*) 
            FROM topic_applications ta
            JOIN enterprise_topics et ON ta.topic_id = et.id
            WHERE et.enterprise_id = ? AND ta.enterprise_status = 'pending'
        ");
        $stmt->execute([$enterpriseId]);
        $stats['pending_applications'] = (int)$stmt->fetchColumn();

        return $stats;
    }

    /**
     * Lấy nhật ký hoạt động gần đây.
     */
    public function getRecentActivities(int $enterpriseId, int $limit = 5): array
    {
        AiProductDisclosureScope::fromServerSession($this->db)->requireEnterpriseContext();
        // Kết hợp ứng tuyển mới, các cột mốc thực tập và báo cáo nhật ký mới
        $sql = "
            (SELECT 'application' as type, ta.application_date as event_date, u.full_name as subject, et.title as context, ta.enterprise_status as status
             FROM topic_applications ta
             JOIN users u ON ta.student_id = u.id
             JOIN enterprise_topics et ON ta.topic_id = et.id
             WHERE et.enterprise_id = :ent1)
            UNION ALL
            (SELECT 'internship' as type, ei.created_at as event_date, u.full_name as subject, et.title as context, ei.status as status
             FROM enterprise_internships ei
             JOIN users u ON ei.student_id = u.id
             JOIN enterprise_topics et ON ei.topic_id = et.id
             WHERE ei.enterprise_id = :ent2)
            UNION ALL
            (SELECT 'logbook' as type, ewr.created_at as event_date, u.full_name as subject, CONCAT('Tuần ', ewr.week_number) as context, 'submitted' as status
             FROM enterprise_weekly_reports ewr
             JOIN enterprise_internships ei ON ewr.internship_id = ei.id
             JOIN users u ON ei.student_id = u.id
             WHERE ei.enterprise_id = :ent3)
            ORDER BY event_date DESC
            LIMIT :limit
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':ent1', $enterpriseId, PDO::PARAM_INT);
        $stmt->bindValue(':ent2', $enterpriseId, PDO::PARAM_INT);
        $stmt->bindValue(':ent3', $enterpriseId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =========================================================================
    // SECTION: MARKETPLACE (Application Handling)
    // =========================================================================

    /**
     * Lấy danh sách sinh viên đã nộp đơn cho đề tài.
     */
    public function getApplicants(int $topicId): array
    {
        AiProductDisclosureScope::fromServerSession($this->db)->requireEnterpriseContext();
        $stmt = $this->db->prepare("
            SELECT ta.*, u.full_name, u.username as student_code, u.email
            FROM topic_applications ta
            JOIN users u ON ta.student_id = u.id
            WHERE ta.topic_id = ?
            ORDER BY ta.application_date ASC
        ");
        $stmt->execute([$topicId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Xử lý đơn ứng tuyển (Chấp nhận/Từ chối).
     * SỬ DỤNG TRANSACTION: Nếu chấp nhận, tự động tạo record thực tập.
     */
    public function processApplication(int $applicationId, string $status, string $feedback = ''): bool
    {
        AiProductDisclosureScope::fromServerSession($this->db)->requireEnterpriseContext();
        if (!in_array($status, ['approved', 'rejected'])) {
            throw new Exception("Trạng thái không hợp lệ.");
        }

        try {
            $this->db->beginTransaction();

            // 1. Cập nhật trạng thái phê duyệt từ phía Doanh nghiệp
            $stmt = $this->db->prepare("UPDATE topic_applications SET enterprise_status = ?, feedback = ? WHERE id = ?");
            $stmt->execute([$status, $feedback, $applicationId]);

            // 2. Kiểm tra phê duyệt kép (Dual Approval)
            $app = $this->getApplicationDetails($applicationId);
            
            require_once __DIR__ . '/../services/NotificationService.php';
            $entName = fetchOne("SELECT name FROM enterprises WHERE id = ?", [$app['enterprise_id']])['name'] ?? 'Doanh nghiệp';

            if ($status === 'approved') {
                NotificationService::send($app['student_id'], 'info', '🏢 Doanh nghiệp đã duyệt đơn', "Doanh nghiệp $entName đã phê duyệt đơn ứng tuyển của bạn. Vui lòng chờ Giảng viên hướng dẫn xác nhận cuối cùng.", 'student/my-registration.php');
                
                // Thông báo cho Giảng viên hướng dẫn (Mentor) để họ thực hiện bước duyệt cuối
                $studentName = fetchOne("SELECT full_name FROM users WHERE id = ?", [$app['student_id']])['full_name'] ?? 'Sinh viên';
                NotificationService::send($app['lecturer_id'], 'info', '🔔 Chờ duyệt hồ sơ B2B', "Doanh nghiệp $entName đã duyệt sinh viên $studentName. Vui lòng vào hệ thống để thực hiện Dual-Approval.", 'lecturer/registrations.php');
            } else {
                NotificationService::send($app['student_id'], 'error', '🏢 Doanh nghiệp từ chối đơn', "Rất tiếc, doanh nghiệp $entName đã từ chối đơn ứng tuyển của bạn cho đề tài này.", 'student/topics.php');
            }

            // Nếu cả Doanh nghiệp và Giảng viên đều duyệt
            if ($app['enterprise_status'] === 'approved' && $app['mentor_status'] === 'approved') {
                // Cập nhật trạng thái tổng quát
                $this->db->prepare("UPDATE topic_applications SET status = 'accepted' WHERE id = ?")->execute([$applicationId]);

                // Khởi tạo quá trình thực tập chính thức
                $internshipStmt = $this->db->prepare("
                    INSERT INTO enterprise_internships (student_id, enterprise_id, topic_id, status)
                    VALUES (?, ?, ?, 'ongoing')
                ");
                $internshipStmt->execute([
                    $app['student_id'],
                    $app['enterprise_id'],
                    $app['topic_id']
                ]);
            } elseif ($status === 'rejected') {
                $this->db->prepare("UPDATE topic_applications SET status = 'rejected' WHERE id = ?")->execute([$applicationId]);
            }

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Hàm nội bộ lấy chi tiết đơn đăng ký.
     */
    private function getApplicationDetails(int $applicationId): array
    {
        $stmt = $this->db->prepare("
            SELECT ta.*, et.enterprise_id, et.title as topic_title
            FROM topic_applications ta
            JOIN enterprise_topics et ON ta.topic_id = et.id
            WHERE ta.id = ?
        ");
        $stmt->execute([$applicationId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Giả lập việc tạo Vector từ danh sách kỹ năng (Mock AI Vectorizer).
     */
    private function generateMockVector(array $skills): array
    {
        // Trong thực tế, đây sẽ là kết quả của một model NLP (như Word2Vec hoặc BERT)
        $vector = [];
        foreach ($skills as $skill) {
            $vector[strtolower($skill)] = 1.0;
        }
        return $vector;
    }

    /**
     * Thẩm định đề tài từ phía Nhà trường (Giáo vụ/Trưởng khoa).
     */
    public function auditTopic(int $topicId, string $status, string $comment = ''): bool
    {
        if (!in_array($status, ['approved', 'rejected'])) {
            throw new Exception("Trạng thái thẩm định không hợp lệ.");
        }

        $stmt = $this->db->prepare("
            UPDATE enterprise_topics 
            SET audit_status = ?, audit_comment = ?, status = ?
            WHERE id = ?
        ");
        
        // Nếu duyệt thì cho phép đề tài hiển thị (active), nếu không thì đóng (closed)
        $topicStatus = ($status === 'approved') ? 'active' : 'closed';
        
        return $stmt->execute([$status, $comment, $topicStatus, $topicId]);
    }
}
