<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Presentation;

use SmartThesis\Modules\Submission\Application\AuthorizeFileDownload;
use SmartThesis\Modules\Submission\Application\ClearOutlineIntegrity;
use SmartThesis\Modules\Submission\Application\ReviewFinalThesis;
use SmartThesis\Modules\Submission\Application\ReviewOutline;
use SmartThesis\Modules\Submission\Application\ReviewWeeklyReport;
use SmartThesis\Modules\Submission\Application\RunCodeIntegrityScan;
use SmartThesis\Modules\Submission\Application\SubmitFinalThesis;
use SmartThesis\Modules\Submission\Application\SubmitOutline;
use SmartThesis\Modules\Submission\Application\SubmitWeeklyReport;
use SmartThesis\Modules\Submission\Domain\FinalSubmission;
use SmartThesis\Modules\Submission\Domain\Outline;
use SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionRepository;
use SmartThesis\Modules\Submission\Infrastructure\SqlWeeklyReportRepository;
use SmartThesis\Shared\Domain\Result;

/**
 * SubmissionBridge — Public Facade của phân hệ Quản lý Nộp đề cương và Đồ án tốt nghiệp (Submission Bounded Context).
 *
 * Điểm vào duy nhất cho:
 * - Các trang Presentation Legacy (submit_outline_ajax.php, lecturer/students.php, student/final-submission.php, proxy_download.php, v.v.)
 * - Các Module khác (Registration, Defense, Evaluation) cần tra cứu năng lực học thuật.
 *
 * NGUYÊN TẮC:
 * - Mọi thao tác ghi/mutation đều đi qua Application Use Cases.
 * - Cung cấp các phương thức Query để phân hệ Defense kiểm tra điều kiện bảo vệ (isFinalSubmissionApproved).
 * - Cung cấp phương thức xác thực phân quyền tệp (authorizeDownload) để ngăn chặn IDOR (DEBT-M6-01).
 */
class SubmissionBridge
{
    /** Return similarity evidence; the academic decision remains outside this scanner. */
    public static function scanCodeIntegrity(int $submissionId, string $filePath): Result
    {
        return (new RunCodeIntegrityScan(self::scanner(), self::transaction()))
            ->execute($submissionId, $filePath);
    }

    public static function rescanOutline(int $id, int $actorId, array $roles): Result
    {
        return (new \SmartThesis\Modules\Submission\Application\RescanOutline(new \SmartThesis\Modules\Submission\Infrastructure\SqlOutlineReceiptRepository(\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance()), self::transaction(), self::scanner(), new \SmartThesis\Modules\Submission\Infrastructure\StoredArtifactReader(), self::registrationGateway()))->execute($id, $actorId, $roles);
    }

    public static function extendOutlineDeadline(int $registrationId, string $newDeadline, int $actorId, array $roles): Result
    {
        $authorized = false;
        foreach ($roles as $r) {
            if (in_array(strtolower((string)$r), ['secretary', 'admin', 'dean', 'it_admin'], true)) {
                $authorized = true;
                break;
            }
        }
        if (!$authorized) {
            return Result::failure('Không có quyền gia hạn đề cương.');
        }

        if (strtotime($newDeadline) === false) {
            return Result::failure('Định dạng thời hạn gia hạn không hợp lệ.');
        }

        $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
        $reg = $db->fetchOne(
            "SELECT r.id, r.student_id, t.title FROM registrations r LEFT JOIN topics t ON r.topic_id = t.id WHERE r.id = ?",
            [$registrationId]
        );
        if (!$reg) {
            return Result::failure('Không tìm thấy bản đăng ký.');
        }

        try {
            $settingKey = 'outline_deadline_reg_' . $registrationId;
            $db->execute(
                "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
                [$settingKey, $newDeadline]
            );
            $db->execute(
                "DELETE FROM system_settings WHERE setting_key = ?",
                ['outline_extension_rejected_reg_' . $registrationId]
            );
            return Result::success([
                'student_id'       => (int)$reg['student_id'],
                'title'            => (string)($reg['title'] ?? ''),
                'outline_deadline' => $newDeadline,
            ]);
        } catch (\Throwable $e) {
            return Result::failure('Lỗi gia hạn: ' . $e->getMessage());
        }
    }

    public static function cancelLateOutline(int $registrationId, int $actorId, array $roles): Result
    {
        $authorized = false;
        foreach ($roles as $r) {
            if (in_array(strtolower((string)$r), ['secretary', 'admin', 'dean', 'it_admin'], true)) {
                $authorized = true;
                break;
            }
        }
        if (!$authorized) {
            return Result::failure('Không có quyền hủy đăng ký.');
        }

        if ($registrationId <= 0 || $actorId <= 0) {
            return Result::failure('Tham số hồ sơ hoặc tác nhân không hợp lệ.');
        }

        $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
        $started = false;
        try {
            $db->beginTransaction();
            $started = true;
            $reg = $db->fetchOne(
                "SELECT r.id, r.student_id, r.topic_id, r.group_id, r.status, r.grading_status, r.section_id, t.title
                 FROM registrations r
                 LEFT JOIN topics t ON r.topic_id = t.id
                 WHERE r.id = ?
                 FOR UPDATE",
                [$registrationId]
            );
            if (!$reg) {
                $db->rollBack();
                return Result::failure('Không tìm thấy bản đăng ký.');
            }
            if ($reg['section_id'] !== null) {
                $db->rollBack();
                return Result::failure('Chỉ áp dụng hủy trễ hạn đề cương cho hồ sơ chính quy (section_id IS NULL).');
            }
            if ((string)$reg['status'] !== 'approved') {
                $db->rollBack();
                return Result::failure("Chỉ có thể hủy trễ hạn đối với hồ sơ đang ở trạng thái 'approved'. Trạng thái hiện tại: {$reg['status']}.");
            }
            if ((string)($reg['grading_status'] ?? 'pending') === 'finalized') {
                $db->rollBack();
                return Result::failure('Hồ sơ đã chốt điểm (finalized); không thể hủy đăng ký.');
            }

            $activeCred = $db->fetchOne(
                "SELECT ac.id
                 FROM academic_credentials ac
                 LEFT JOIN system_settings ss ON ss.setting_key = CONCAT('cred_revoked_', ac.id)
                 WHERE ac.registration_id = ?
                   AND ac.status IN ('GRADUATION_CONFIRMED', 'ISSUED', 'ACTIVE')
                   AND ss.setting_key IS NULL
                 LIMIT 1",
                [$registrationId]
            );
            if ($activeCred) {
                $db->rollBack();
                return Result::failure('Hồ sơ đã có văn bằng/chứng nhận học vụ đang hiệu lực; không thể hủy đăng ký.');
            }

            $cancelReason = 'Hủy đăng ký do quá hạn nộp đề cương theo quy định.';
            $db->execute(
                "UPDATE registrations SET status = 'cancelled', outline_status = 'rejected', rejection_reason = ? WHERE id = ?",
                [$cancelReason, $registrationId]
            );
            $db->execute(
                "UPDATE cancel_requests SET status = 'rejected' WHERE registration_id = ? AND status = 'pending'",
                [$registrationId]
            );
            $db->execute(
                "UPDATE topic_change_requests SET status = 'rejected' WHERE registration_id = ? AND status = 'pending'",
                [$registrationId]
            );
            $db->execute(
                "UPDATE topic_transfer_requests SET final_status = 'rejected' WHERE registration_id = ? AND final_status = 'pending'",
                [$registrationId]
            );
            $db->execute(
                "UPDATE defenses SET status = 'cancelled', deleted_at = COALESCE(deleted_at, NOW()) WHERE registration_id = ? AND status = 'scheduled' AND deleted_at IS NULL",
                [$registrationId]
            );
            $db->execute(
                "UPDATE topic_applications ta
                 JOIN enterprise_internships ei ON (
                     (ei.application_id IS NOT NULL AND ei.application_id = ta.id)
                     OR (ei.application_id IS NULL AND ei.student_id = ta.student_id AND ei.topic_id = ta.topic_id)
                 )
                 SET ta.status = 'rejected'
                 WHERE ei.registration_id = ? AND ta.status IN ('pending', 'accepted')",
                [$registrationId]
            );
            $db->execute(
                "UPDATE enterprise_internships SET status = 'revoked', is_locked = 1 WHERE registration_id = ? AND status IN ('approved', 'ongoing')",
                [$registrationId]
            );
            $db->execute(
                "UPDATE introduction_letters
                 SET status = 'canceled', reason_for_status = ?
                 WHERE registration_id = ? AND status IN ('pending', 'issued') AND COALESCE(onboarded_status, 'pending') <> 'onboarded'",
                [$cancelReason, $registrationId]
            );
            $db->execute(
                "UPDATE introduction_letters il
                 JOIN enterprise_internships ei ON ei.application_id IS NOT NULL AND il.topic_application_id = ei.application_id
                 SET il.status = 'canceled', il.reason_for_status = ?
                 WHERE ei.registration_id = ? AND il.status IN ('pending', 'issued') AND COALESCE(il.onboarded_status, 'pending') <> 'onboarded'",
                [$cancelReason, $registrationId]
            );

            $db->commit();
            $started = false;
            return Result::success(['student_id' => (int)$reg['student_id'], 'title' => (string)($reg['title'] ?? '')]);
        } catch (\Throwable $e) {
            if ($started) {
                $db->rollBack();
            }
            return Result::failure('Lỗi hủy đăng ký: ' . $e->getMessage());
        }
    }

    public static function initializeWeeklyReports(int $registrationId, int $actorId, bool $isAdmin = false): Result
    {
        return (new \SmartThesis\Modules\Submission\Application\InitializeWeeklyReports(new SqlWeeklyReportRepository(), self::transaction(), self::registrationGateway()))
            ->execute($registrationId, $actorId, $isAdmin);
    }

    public static function transaction(): \SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface
    {
        return new \SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionTransaction(\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance());
    }
    private static ?\SmartThesis\Modules\Submission\Domain\IntegrityScannerInterface $customScanner = null;

    public static function setScanner(?\SmartThesis\Modules\Submission\Domain\IntegrityScannerInterface $scanner): void
    {
        self::$customScanner = $scanner;
    }

    private static function scanner(): \SmartThesis\Modules\Submission\Domain\IntegrityScannerInterface
    {
        return self::$customScanner ?? new \SmartThesis\Modules\Submission\Infrastructure\IntegrityScannerAdapter();
    }
    private static function storage(): \SmartThesis\Shared\Infrastructure\Storage\StorageInterface
    {
        return new \SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter();
    }
    private static function registrationGateway(): \SmartThesis\Modules\Submission\Domain\RegistrationGatewayInterface
    {
        return new \SmartThesis\Modules\Submission\Infrastructure\RegistrationGateway();
    }

    // =========================================================================
    // MUTATION METHODS — Use Cases
    // =========================================================================

    /**
     * Sinh viên nộp đề cương nghiên cứu.
     */
    /** Server-issued upload intent; never accepts an actor/registration/version claim from HTTP. */
    public static function issueOutlineIntent(int $studentId, ?int $registrationId = null): ?array
    {
        if ($registrationId === null && PHP_SAPI !== 'cli' && isset($_SESSION['active_registration_id']) && (int)$_SESSION['active_registration_id'] > 0) {
            $registrationId = (int)$_SESSION['active_registration_id'];
        }
        $reg=self::registrationGateway()->getActiveRegistrationByStudentId($studentId, $registrationId);
        if(!$reg||!$reg->isApproved()||$reg->getStudentId()!==$studentId)return null;
        $token=bin2hex(random_bytes(24));
        $ctx=['actor'=>$studentId,'registration'=>$reg->getId(),'revision'=>(new \SmartThesis\Modules\Submission\Infrastructure\SqlOutlineReceiptRepository(\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance()))->version($reg->getId())];
        $_SESSION['outline_receipt_intents'][$token]=$ctx;
        $_SESSION['outline_receipt_default'][$studentId][$reg->getId()]??=$token;
        if(count($_SESSION['outline_receipt_intents'])>32)array_shift($_SESSION['outline_receipt_intents']);
        return ['token'=>$token,'revision'=>$ctx['revision']];
    }

    public static function submitOutline(int $studentId, array $fileData, ?string $intent = null, ?int $registrationId = null): Result
    {
        $expected=null;
        $targetRegId=($registrationId!==null && $registrationId>0)?$registrationId:null;
        if(PHP_SAPI!=='cli'){
            if($intent!==null){
                $ctx=is_string($intent)?($_SESSION['outline_receipt_intents'][$intent]??null):null;
                if(!$ctx||($ctx['actor']??0)!==$studentId)
                    return Result::failure('Invalid server-issued receipt intent.','INVALID_RECEIPT_INTENT');
                if($targetRegId!==null && (int)($ctx['registration']??0)!==$targetRegId)
                    return Result::failure('Invalid server-issued receipt intent.','INVALID_RECEIPT_INTENT');
                $targetRegId=(int)$ctx['registration'];
                $reg=self::registrationGateway()->getActiveRegistrationByStudentId($studentId, $targetRegId);
                if(!$reg||$reg->getStudentId()!==$studentId)return Result::failure('Unauthorized outline scope.','OBJECT_SCOPE_DENIED');
                if((int)$ctx['registration']!==$reg->getId())
                    return Result::failure('Invalid server-issued receipt intent.','INVALID_RECEIPT_INTENT');
                $expected=$ctx['revision'];
            } else {
                if($targetRegId===null && isset($_SESSION['active_registration_id']) && (int)$_SESSION['active_registration_id']>0){
                    $targetRegId=(int)$_SESSION['active_registration_id'];
                }
                $reg=self::registrationGateway()->getActiveRegistrationByStudentId($studentId, $targetRegId);
                if(!$reg||$reg->getStudentId()!==$studentId)return Result::failure('Unauthorized outline scope.','OBJECT_SCOPE_DENIED');
                $targetRegId=$reg->getId();
                $intent=$_SESSION['outline_receipt_default'][$studentId][$reg->getId()]??null;
                $ctx=is_string($intent)?($_SESSION['outline_receipt_intents'][$intent]??null):null;
                if(!$ctx||($ctx['actor']??0)!==$studentId||($ctx['registration']??0)!==$reg->getId())
                    return Result::failure('Invalid server-issued receipt intent.','INVALID_RECEIPT_INTENT');
                $expected=$ctx['revision'];
            }
        } elseif($intent!==null) {
            return Result::failure('HTTP receipt intent cannot be asserted by a CLI caller.','INVALID_RECEIPT_INTENT');
        }
        $db=\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
        $repo=new \SmartThesis\Modules\Submission\Infrastructure\SqlOutlineReceiptRepository($db);
        $scanner=self::$customScanner??new \SmartThesis\Modules\Submission\Infrastructure\IntegrityScannerAdapter($db,new \SmartThesis\Modules\Submission\Infrastructure\OutlineIntegrityScan($repo));
        return (new SubmitOutline($repo,$scanner,self::storage(),self::transaction(),self::registrationGateway()))
            ->execute($studentId,$fileData,$expected,(string)($_SERVER['REMOTE_ADDR']??'127.0.0.1'),new \SmartThesis\Modules\Submission\Infrastructure\StoredArtifactReader(),$targetRegId);
    }

    public static function clearOutlineIntegrity(
        int $registrationId,
        int $actorId,
        string $note = '',
        bool $isAdminOrDean = false
    ): Result {
        return (new ClearOutlineIntegrity(new SqlSubmissionRepository(), self::transaction(), self::registrationGateway()))
            ->execute($registrationId, $actorId, $note, $isAdminOrDean);
    }

    /**
     * Giảng viên hoặc Trưởng khoa phê duyệt / từ chối đề cương.
     */
    public static function reviewOutline(
        int $registrationId,
        int $actorLecturerId,
        string $action,
        string $reason = '',
        bool $isAdminOrDean = false
    ): Result {
        return (new ReviewOutline(new SqlSubmissionRepository(), self::transaction(), self::registrationGateway()))->execute($registrationId, $actorLecturerId, $action, $reason, $isAdminOrDean);
    }

    /**
     * Sinh viên nộp hoặc cập nhật báo cáo tiến độ tuần (1 - 15).
     */
    public static function submitWeeklyReport(
        int $studentId,
        int $registrationId,
        int $weekNumber,
        string $reportPaper,
        string $reportProduct,
        ?array $fileData = null
    ): Result {
        return (new SubmitWeeklyReport(new SqlWeeklyReportRepository(), self::storage(), self::transaction(), self::registrationGateway()))->execute(
            $studentId,
            $registrationId,
            $weekNumber,
            $reportPaper,
            $reportProduct,
            $fileData
        );
    }

    /**
     * Giảng viên đánh giá và nhận xét báo cáo tiến độ tuần.
     */
    public static function reviewWeeklyReport(
        int $reportId,
        int $actorLecturerId,
        string $status,
        ?string $comment = null
    ): Result {
        return (new ReviewWeeklyReport(new SqlWeeklyReportRepository(), self::registrationGateway()))->execute($reportId, $actorLecturerId, $status, $comment);
    }

    /**
     * Sinh viên nộp sản phẩm đồ án tốt nghiệp cuối kỳ (File ZIP chứa PDF và mã nguồn).
     */
    public static function submitFinalThesis(
        int $studentId,
        int $registrationId,
        array $zipFileData,
        ?string $note = null
    ): Result {
        return (new SubmitFinalThesis(new SqlSubmissionRepository(), self::scanner(), self::storage(), self::transaction(), new \SmartThesis\Modules\Submission\Infrastructure\ZipSubmissionValidator(), self::registrationGateway()))->execute($studentId, $registrationId, $zipFileData, $note);
    }

    /**
     * Sinh viên nộp báo cáo thực tập tốt nghiệp cuối kỳ (File ZIP chứa PDF và sản phẩm).
     */
    public static function submitInternshipFinal(
        int $studentId,
        ?int $internshipId,
        ?int $registrationId,
        array $fileData,
        string $note = ''
    ): Result {
        return (new \SmartThesis\Modules\Submission\Application\SubmitInternshipFinal(
            new SqlSubmissionRepository(),
            self::scanner(),
            self::storage(),
            self::transaction(),
            new \SmartThesis\Modules\Submission\Infrastructure\ZipSubmissionValidator(),
            new \SmartThesis\Modules\Submission\Infrastructure\SqlInternshipSubmissionAuthorization(\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance()->getPdo())
        ))->execute($studentId, $internshipId, $registrationId, $fileData, $note);
    }

    /**
     * Giảng viên hoặc Khoa phê duyệt / từ chối sản phẩm đồ án cuối kỳ.
     */
    public static function reviewFinalThesis(
        int $registrationId,
        int $actorLecturerId,
        string $action,
        string $reason = '',
        bool $isAdminOrDean = false
    ): Result {
        return (new ReviewFinalThesis(new SqlSubmissionRepository(), self::transaction(), self::registrationGateway()))->execute($registrationId, $actorLecturerId, $action, $reason, $isAdminOrDean);
    }

    // =========================================================================
    // SECURITY & ACCESS CONTROL — DEBT-M6-01 Fix
    // =========================================================================

    /**
     * Xác thực quyền truy cập và tải tệp tin (IDOR Protection cho proxy_download.php).
     */
    public static function authorizeDownload(
        int $actorUserId,
        array|string $actorRoles,
        string $fileIdentifier
    ): Result {
        return (new AuthorizeFileDownload(new \SmartThesis\Modules\Submission\Infrastructure\SqlArtifactRepository(\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance())))->execute($actorUserId, $actorRoles, $fileIdentifier);
    }

    // =========================================================================
    // QUERY METHODS — Cross-Module Contract Queries
    // =========================================================================

    /**
     * Kiểm tra đề cương đã được duyệt hay chưa.
     */
    public static function isOutlineApproved(int $registrationId): bool
    {
        $outline = (new SqlSubmissionRepository())->findOutlineByRegistrationId($registrationId);
        return $outline !== null && $outline->isApproved();
    }

    /**
     * Hợp đồng với Defense Module: Kiểm tra sản phẩm cuối kỳ đã được GVHD duyệt hay chưa.
     * Đây là điều kiện tiên quyết (Prerequisite) để Defense xét điều kiện bảo vệ.
     */
    public static function isFinalSubmissionApproved(int $registrationId): bool
    {
        $latest = (new SqlSubmissionRepository())->findLatestFinalSubmissionByRegistrationId($registrationId);
        return $latest !== null && $latest->isApproved();
    }

    /**
     * Lấy thông tin đề cương theo registrationId.
     */
    public static function getOutline(int $registrationId): ?Outline
    {
        return (new SqlSubmissionRepository())->findOutlineByRegistrationId($registrationId);
    }

    /**
     * Lấy danh sách báo cáo tuần của một hồ sơ đăng ký.
     */
    public static function getWeeklyReports(int $registrationId): array
    {
        return (new SqlWeeklyReportRepository())->findByRegistrationId($registrationId);
    }

    /**
     * Lấy bản nộp sản phẩm đồ án mới nhất.
     */
    public static function getLatestFinalSubmission(int $registrationId): ?FinalSubmission
    {
        return (new SqlSubmissionRepository())->findLatestFinalSubmissionByRegistrationId($registrationId);
    }
}
