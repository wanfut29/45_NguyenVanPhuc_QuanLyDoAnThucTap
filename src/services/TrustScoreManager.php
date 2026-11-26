<?php

declare(strict_types=1);

/**
 * TrustScoreManager
 * 
 * Module 4: Exit Interview & Trust Score
 * Quản lý đánh giá ẩn danh từ sinh viên và cập nhật điểm uy tín (Trust Score) 
 * cho doanh nghiệp để phục vụ báo cáo phân tích.
 *
 * Đây là tín hiệu analytics, không phải quyền quyết định học thuật và không được
 * dùng để tự động phê duyệt/từ chối Registration, Submission, Defense hay Evaluation.
 */
class TrustScoreManager
{
    private PDO $db;

    private const ALLOWED_REASONS = [
        'NOT_MATCH_MAJOR',
        'TOXIC_ENVIRONMENT',
        'PERSONAL',
        'GOOD_EXPERIENCE',
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Keyed HMAC receipt stored in system_settings (max 50 chars) so deduplication
     * enforces 1 review per (student, enterprise) without storing student_id on enterprise_reviews.
     */
    public static function receiptKey(int $studentId, int $enterpriseId): string
    {
        $secret = (defined('SECRET_SALT') && is_string(SECRET_SALT) && SECRET_SALT !== '')
            ? SECRET_SALT
            : ((string)getenv('SECRET_SALT') ?: 'ST_ANON_REVIEW_RECEIPT_SALT');
        return 'ent_rev_rcpt_' . substr(hash_hmac('sha256', $studentId . ':' . $enterpriseId, $secret), 0, 32);
    }

    public function hasStudentReviewed(int $studentId, int $enterpriseId): bool
    {
        if ($studentId <= 0 || $enterpriseId <= 0) {
            return false;
        }
        $stmt = $this->db->prepare("SELECT 1 FROM system_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([self::receiptKey($studentId, $enterpriseId)]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Gửi đánh giá ẩn danh và cập nhật Trust Score.
     * SỬ DỤNG TRANSACTION để đảm bảo tính nhất quán giữa đánh giá và điểm tổng.
     */
    public function submitAnonymousReview(
        int $enterpriseId, 
        int $rating, 
        string $reasonType, 
        string $comment = '',
        ?int $studentId = null
    ): bool {
        if ($enterpriseId <= 0 || $rating < 1 || $rating > 5) {
            throw new InvalidArgumentException("Rating phải từ 1 đến 5 sao.");
        }
        if (!in_array($reasonType, self::ALLOWED_REASONS, true)) {
            throw new InvalidArgumentException("Chủ đề đánh giá không hợp lệ.");
        }

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }
        try {
            // Khóa bản ghi doanh nghiệp trước khi xử lý đánh giá & tính lại Trust Score
            $entLock = $this->db->prepare("SELECT id FROM enterprises WHERE id = ? FOR UPDATE");
            $entLock->execute([$enterpriseId]);
            if (!$entLock->fetchColumn()) {
                throw new RuntimeException("ENTERPRISE_NOT_FOUND");
            }

            if ($studentId !== null && $studentId > 0) {
                $receiptKey = self::receiptKey($studentId, $enterpriseId);
                $rcptCheck = $this->db->prepare("SELECT setting_key FROM system_settings WHERE setting_key = ? FOR UPDATE");
                $rcptCheck->execute([$receiptKey]);
                if ($rcptCheck->fetchColumn()) {
                    throw new RuntimeException("DUPLICATE_ENTERPRISE_REVIEW");
                }
                $rcptInsert = $this->db->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, '1')");
                $rcptInsert->execute([$receiptKey]);
            }

            // 1. Lưu đánh giá vào bảng enterprise_reviews (Không lưu student_id để đảm bảo ẩn danh)
            $stmt = $this->db->prepare("
                INSERT INTO enterprise_reviews (enterprise_id, rating, reason_type, comment)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$enterpriseId, $rating, $reasonType, $comment]);

            // 2. Tính toán lại Trust Score cho doanh nghiệp (bao gồm cả exit_interviews)
            $this->recalculateTrustScore($enterpriseId);

            if ($startedTx) {
                $this->db->commit();
            }
            return true;

        } catch (PDOException $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((string)$e->getCode() === '23000') {
                throw new RuntimeException("DUPLICATE_ENTERPRISE_REVIEW", 0, $e);
            }
            throw $e;
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Thuật toán tính lại Trust Score dựa trên lịch sử đánh giá và phản hồi rời đơn vị (exit_interviews).
     */
    private function recalculateTrustScore(int $enterpriseId): void
    {
        $lockStmt = $this->db->prepare("SELECT id FROM enterprises WHERE id = ? FOR UPDATE");
        $lockStmt->execute([$enterpriseId]);
        $lockStmt->fetchColumn();

        // 1. Tính trung bình cộng các rating
        $stmt = $this->db->prepare("
            SELECT AVG(rating) as avg_rating, COUNT(*) as review_count 
            FROM enterprise_reviews 
            WHERE enterprise_id = ?
        ");
        $stmt->execute([$enterpriseId]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        $avgRating = ($stats && (int)($stats['review_count'] ?? 0) > 0 && $stats['avg_rating'] !== null)
            ? (float)$stats['avg_rating']
            : 5.0;
        
        // 2. Áp dụng hình phạt bổ sung nếu có review môi trường độc hại
        $penaltyStmt = $this->db->prepare("
            SELECT COUNT(*) 
            FROM enterprise_reviews 
            WHERE enterprise_id = ? AND reason_type = 'TOXIC_ENVIRONMENT'
        ");
        $penaltyStmt->execute([$enterpriseId]);
        $toxicCount = (int)$penaltyStmt->fetchColumn();
        $reviewPenalty = min(1.0, $toxicCount * 0.1);

        // 3. Bảo toàn khoản trừ -0.5 cho mỗi exit_interview tiêu cực (NOT_MATCH_MAJOR / TOXIC_ENVIRONMENT)
        $exitStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM exit_interviews
            WHERE enterprise_id = ? AND reason_type IN ('NOT_MATCH_MAJOR', 'TOXIC_ENVIRONMENT')
        ");
        $exitStmt->execute([$enterpriseId]);
        $exitCount = (int)$exitStmt->fetchColumn();
        $exitPenalty = $exitCount * 0.5;

        $finalTrustScore = max(0.0, min(5.0, $avgRating - $reviewPenalty - $exitPenalty));
        $finalTrustScore = round($finalTrustScore, 2);

        // 4. Cập nhật vào bảng enterprises
        $updateStmt = $this->db->prepare("
            UPDATE enterprises 
            SET trust_score = ? 
            WHERE id = ?
        ");
        $updateStmt->execute([$finalTrustScore, $enterpriseId]);
    }

    /**
     * Lấy điểm uy tín hiện tại của doanh nghiệp.
     */
    public function getEnterpriseTrustScore(int $enterpriseId): float
    {
        $stmt = $this->db->prepare("SELECT trust_score FROM enterprises WHERE id = ?");
        $stmt->execute([$enterpriseId]);
        return (float)($stmt->fetchColumn() ?: 5.0);
    }
}
