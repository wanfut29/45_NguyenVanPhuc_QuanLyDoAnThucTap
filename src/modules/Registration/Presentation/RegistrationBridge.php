<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Presentation;

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Registration\Application\AllocateRegistrations;
use SmartThesis\Modules\Registration\Application\ApproveCancellation;
use SmartThesis\Modules\Registration\Application\ApproveRegistration;
use SmartThesis\Modules\Registration\Application\ChangeInternshipEnterprise;
use SmartThesis\Modules\Registration\Application\CreateProjectGroup;
use SmartThesis\Modules\Registration\Application\JoinProjectGroup;
use SmartThesis\Modules\Registration\Application\LeaveProjectGroup;
use SmartThesis\Modules\Registration\Application\ManageIntroductionLetters;
use SmartThesis\Modules\Registration\Application\OnboardInternshipStudentViaQr;
use SmartThesis\Modules\Registration\Application\RegisterTopic;
use SmartThesis\Modules\Registration\Application\RejectCancellation;
use SmartThesis\Modules\Registration\Application\RejectRegistration;
use SmartThesis\Modules\Registration\Application\RequestCancellation;
use SmartThesis\Modules\Registration\Application\ResolveStudentWorkspace;
use SmartThesis\Modules\Registration\Application\TerminateGuidance;
use SmartThesis\Modules\Registration\Application\SuspendInternship;
use SmartThesis\Modules\Registration\Application\TransferRegistrationSupervisor;
use SmartThesis\Modules\Registration\Infrastructure\SqlProjectGroupRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlRegistrationRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlCancellationRequestRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlRegistrationTransaction;
use SmartThesis\Modules\Registration\Infrastructure\AcademicGateway;
use SmartThesis\Modules\Registration\Infrastructure\TopicGateway;
use SmartThesis\Modules\Registration\Domain\GaleShapleyMatcher;
use SmartThesis\Modules\Registration\Infrastructure\SqlInternshipTransitionRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlIntroductionLetterRepository;
use SmartThesis\Modules\Registration\Infrastructure\SqlSupervisorTransferRepository;
use SmartThesis\Modules\Registration\Infrastructure\EvaluationDisciplinaryFailureAdapter;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * RegistrationBridge — Public Facade của Registration Module (M5.3).
 *
 * Cung cấp giao diện tĩnh duy nhất cho tầng Presentation Legacy và các Module khác
 * để tương tác an toàn với Registration Domain mà không cần biết chi tiết triển khai bên trong.
 *
 * NGUYÊN TẮC TUÂN THỦ NGHIÊM NGẶT:
 * - Mọi mutation (ghi/cập nhật) đều bắt buộc phải đi qua Application Use Cases.
 * - Không expose Repository, Domain Entity, hay DatabaseConnection trực tiếp ra ngoài.
 * - Các phương thức Query (đọc) đơn giản được phép gọi Repository hoặc DatabaseConnection
 *   cho các nhu cầu hiển thị phức tạp cần JOIN (ví dụ: getPendingCancellationRequestsWithDetails).
 * - Đóng kín DEBT-M4-03: getTopicOccupiedSlots() là điểm duy nhất để đọc số slot đã dùng.
 */
class RegistrationBridge
{
    private static function registrations(?int $roundId = null): SqlRegistrationRepository { return new SqlRegistrationRepository(null, $roundId); }
    private static function groups(): SqlProjectGroupRepository { return new SqlProjectGroupRepository(); }
    private static function cancellations(): SqlCancellationRequestRepository { return new SqlCancellationRequestRepository(); }
    private static function transaction(): SqlRegistrationTransaction { return new SqlRegistrationTransaction(DatabaseConnection::getInstance()); }
    private static function academic(): AcademicGateway { return new AcademicGateway(); }
    private static function topics(): TopicGateway { return new TopicGateway(); }
    private static function letters(): SqlIntroductionLetterRepository { return new SqlIntroductionLetterRepository(); }

    public static function requestIntroductionLetter(int $studentId, int $enterpriseId, ?int $registrationId = null, ?int $topicApplicationId = null): Result
    { return (new ManageIntroductionLetters(self::letters()))->request($studentId, $enterpriseId, $registrationId, $topicApplicationId); }
    public static function issueIntroductionLetter(int $letterId, string $batchNumber): Result
    { return (new ManageIntroductionLetters(self::letters()))->issue($letterId, $batchNumber); }
    public static function cancelIntroductionLetter(int $letterId, string $reason): Result
    { return (new ManageIntroductionLetters(self::letters()))->cancel($letterId, $reason); }
    public static function reportIntroductionLetterLost(int $letterId, string $reason): Result
    { return (new ManageIntroductionLetters(self::letters()))->reportLost($letterId, $reason); }
    public static function getActiveIntroductionLetter(int $studentId): ?array { return self::letters()->findActiveForStudent($studentId); }
    public static function getIntroductionLettersByBatch(string $batch): array { return self::letters()->findByBatch($batch); }
    public static function getIntroductionLetterAuditStats(): array { return self::letters()->auditStats(); }
    public static function searchIntroductionLetters(array $params, int $limit = 50, int $offset = 0): array { return self::letters()->search($params, $limit, $offset); }
    public static function getIntroductionLetterDetail(int $letterId): ?array { return self::letters()->findDetail($letterId); }

    public static function changeInternshipEnterprise(int $internshipId, int $newEnterpriseId, string $reasonType, string $comment = ''): Result
    {
        return (new ChangeInternshipEnterprise(new SqlInternshipTransitionRepository()))
            ->execute($internshipId, $newEnterpriseId, $reasonType, $comment);
    }

    public static function onboardInternshipStudentViaQr(string $token): Result
    {
        return (new OnboardInternshipStudentViaQr(new \SmartThesis\Modules\Registration\Infrastructure\SqlInternshipOnboardingRepository()))
            ->execute($token);
    }

    public static function getRegistrationTopicType(int $registrationId): ?string
    {
        if ($registrationId <= 0) {
            return null;
        }
        $row = DatabaseConnection::getInstance()->fetchOne(
            'SELECT t.type FROM registrations r JOIN topics t ON t.id = r.topic_id WHERE r.id = ? LIMIT 1',
            [$registrationId]
        );
        return $row ? (string)$row['type'] : null;
    }

    public static function suspendInternship(int $studentId, int $actorId): Result
    {
        return (new SuspendInternship(new SqlInternshipTransitionRepository(), new EvaluationDisciplinaryFailureAdapter()))
            ->execute($studentId, $actorId);
    }

    public static function transferSupervisor(
        int $registrationId,
        int $newLecturerId,
        int $actorId = 0,
        bool $forceQuota = false
    ): Result {
        return (new TransferRegistrationSupervisor(new SqlSupervisorTransferRepository()))
            ->execute($registrationId, $newLecturerId, $actorId, $forceQuota);
    }

    /** Submission orchestration must already hold the shared DB transaction. */
    public static function recordProjectStart(int $id, int $actorId, bool $isAdminOrDean = false): Result
    {
        if (!DatabaseConnection::getInstance()->inTransaction()) return Result::failure('Transaction required.');
        return (new \SmartThesis\Modules\Registration\Application\RecordProjectStart(new SqlRegistrationRepository()))
            ->execute($id, $actorId, $isAdminOrDean);
    }

    public static function recordGuidanceFeedback(int $id, int $actorId, ?string $reason, bool $isAdminOrDean = false): Result
    {
        if (!DatabaseConnection::getInstance()->inTransaction()) return Result::failure('Transaction required.');
        return (new \SmartThesis\Modules\Registration\Application\RecordGuidanceFeedback(new SqlRegistrationRepository()))
            ->execute($id, $actorId, $reason, $isAdminOrDean);
    }

    // =========================================================================
    // MUTATION METHODS — Mọi thao tác ghi đều qua Use Cases
    // =========================================================================

    /**
     * Sinh viên đăng ký đề tài mới.
     * Thay thế: INSERT INTO registrations (student_id, topic_id, ...) trong student/my-registration.php
     */
    public static function registerTopic(
        int $studentId,
        int $topicId,
        ?int $sectionId = null,
        ?int $groupId = null,
        ?int $parentRegistrationId = null
    ): Result {
        $topicInfo = self::topics()->findTopic($topicId);
        $effectiveSectionId = $sectionId ?? (!empty($topicInfo['section_id']) ? (int)$topicInfo['section_id'] : null);
        $isCourseProject = (($topicInfo['type'] ?? '') === 'course_project') || $effectiveSectionId !== null;

        if ($isCourseProject) {
            $sectionCtx = $effectiveSectionId !== null ? AcademicBridge::getSectionContext($effectiveSectionId) : null;
            $roundId = ($sectionCtx && !empty($sectionCtx['round_id'])) ? (int)$sectionCtx['round_id'] : null;
        } else {
            $roundId = AcademicBridge::getCurrentRound()?->getId();
            if (!$roundId) {
                return Result::failure('Hiện tại không có đợt học vụ nào đang mở để đăng ký đề tài.');
            }
        }

        return (new RegisterTopic(self::registrations($roundId), self::transaction(), self::academic(), self::topics(), self::groups()))
            ->execute($studentId, $topicId, $effectiveSectionId, $groupId, $parentRegistrationId);
    }

    /**
     * Giảng viên phê duyệt đơn đăng ký.
     * Thay thế: UPDATE registrations SET status = 'approved' trong lecturer/registrations.php
     * Bao gồm: Tự động triệt tiêu nguyện vọng (INV-REG-07) trong cùng một transaction.
     */
    public static function approveRegistration(int $registrationId, int $actorLecturerId, bool $isAdmin = false): Result
    {
        $row = DatabaseConnection::getInstance()->fetchOne(
            'SELECT round_id FROM registrations WHERE id = ? LIMIT 1',
            [$registrationId]
        );
        $roundId = ($row && !empty($row['round_id'])) ? (int)$row['round_id'] : null;
        return (new ApproveRegistration(self::registrations($roundId), self::transaction(), self::academic(), self::topics()))
            ->execute($registrationId, $actorLecturerId, $isAdmin);
    }

    /**
     * Giảng viên hoặc Quản trị viên từ chối đơn đăng ký kèm lý do.
     * Thay thế: UPDATE registrations SET status = 'rejected' trong lecturer/registrations.php & admin/approve_topics.php
     */
    public static function rejectRegistration(int $registrationId, int $actorLecturerId, string $reason, bool $isAdmin = false): Result
    {
        return (new RejectRegistration(self::registrations(), self::transaction(), self::groups()))
            ->execute($registrationId, $actorLecturerId, $reason, $isAdmin);
    }

    /**
     * Tự động từ chối tất cả các đơn pending của sinh viên (dùng khi sinh viên được duyệt B2B hoặc rút toàn bộ).
     */
    public static function rejectPendingForStudent(int $studentId, string $reason = 'Tự động từ chối đơn chờ duyệt', ?int $roundId = null): int
    {
        return (new SqlRegistrationRepository(null, $roundId))->rejectOtherPendingRegistrations($studentId, 0, $reason, null, true);
    }

    /**
     * Sinh viên gửi đơn xin rút / bảo lưu đề tài.
     * Thay thế: INSERT INTO cancel_requests (registration_id, reason) trong student/my-registration.php
     */
    public static function requestCancellation(int $registrationId, int $actorStudentId, string $reason): Result
    {
        return (new RequestCancellation(self::registrations(), self::cancellations(), self::transaction()))
            ->execute($registrationId, $actorStudentId, $reason);
    }

    /**
     * Quản trị / Giáo vụ phê duyệt đơn xin hủy đề tài.
     * Thay thế: UPDATE registrations SET status = 'cancelled' trong admin/approve_cancels.php
     * Bao gồm: Cập nhật nguyên tử cancel_requests + registrations trong cùng một transaction.
     *
     * @param int   $cancelRequestId  ID của bản ghi trong bảng cancel_requests
     * @param int   $actorId          ID của người thực thi hành động
     * @param array $actorRoles       Danh sách vai trò của người thực thi
     */
    public static function approveCancellation(int $cancelRequestId, int $actorId, array $actorRoles): Result
    {
        return (new ApproveCancellation(self::registrations(), self::cancellations(), self::transaction(), self::groups()))
            ->execute($cancelRequestId, $actorId, $actorRoles);
    }

    /**
     * Quản trị / Giáo vụ từ chối đơn xin hủy đề tài.
     * Thay thế: UPDATE cancel_requests SET status = 'rejected' trong admin/approve_cancels.php
     *
     * @param int   $cancelRequestId  ID của bản ghi trong bảng cancel_requests
     * @param int   $actorId          ID của người thực thi hành động
     * @param array $actorRoles       Danh sách vai trò của người thực thi
     */
    public static function rejectCancellation(int $cancelRequestId, int $actorId, array $actorRoles): Result
    {
        return (new RejectCancellation(self::cancellations(), self::transaction()))
            ->execute($cancelRequestId, $actorId, $actorRoles);
    }

    /**
     * Giảng viên chấm dứt quyền hướng dẫn đề tài của sinh viên (Soft Cancellation).
     * Thay thế: DELETE FROM registrations WHERE id = ? trong lecturer/students.php:77
     * Bảo toàn toàn bộ lịch sử học thuật — không bao giờ xóa vật lý.
     */
    public static function terminateGuidance(
        int $registrationId,
        int $actorLecturerId,
        string $reason = ''
    ): Result {
        return (new TerminateGuidance(self::registrations(), self::transaction()))
            ->execute($registrationId, $actorLecturerId, $reason);
    }

    /**
     * Tự động phân bổ đề tài cho sinh viên theo thuật toán Gale-Shapley (Stable Marriage).
     * Thay thế: AllocationService::runMatchMaker()
     */
    public static function runAutoAllocation(?int $roundId = null): Result
    {
        if ($roundId !== null && $roundId > 0) {
            $round = AcademicBridge::getRoundById($roundId);
            if (!$round || !$round->isOpen()) {
                return Result::failure('Đợt học vụ được chọn không tồn tại hoặc chưa ở trạng thái mở.');
            }
        } else {
            $roundId = AcademicBridge::getCurrentRound()?->getId();
        }
        if (!$roundId) {
            return Result::failure('Không có đợt học vụ nào đang mở để thực hiện phân bổ tự động.');
        }
        $result = (new AllocateRegistrations(
            self::registrations($roundId),
            new GaleShapleyMatcher(),
            self::transaction(),
            self::academic(),
            self::topics()
        ))->execute();

        if ($result->isSuccess()) {
            $data = $result->getData();
            $allocatedItems = $data['allocated_items'] ?? [];
            $unallocatedIds = $data['unallocated_student_ids'] ?? [];
            if (!empty($allocatedItems) || !empty($unallocatedIds)) {
                $notiPath = dirname(__DIR__, 3) . '/services/NotificationService.php';
                if (is_file($notiPath)) {
                    require_once $notiPath;
                }
                if (class_exists(\NotificationService::class)) {
                    try {
                        $notifiedLecturers = [];
                        foreach ($allocatedItems as $item) {
                            $sid = (int)($item['student_id'] ?? 0);
                            $lid = (int)($item['lecturer_id'] ?? 0);
                            if ($sid > 0) {
                                \NotificationService::send(
                                    $sid,
                                    'success',
                                    'Kết quả điều phối đề tài tự động',
                                    'Đăng ký đề tài của bạn đã được phân bổ thành công theo thuật toán Gale-Shapley. Vui lòng kiểm tra thông tin giảng viên hướng dẫn.',
                                    'student/my-registration.php'
                                );
                            }
                            if ($lid > 0) {
                                $notifiedLecturers[$lid] = ($notifiedLecturers[$lid] ?? 0) + 1;
                            }
                        }
                        foreach ($notifiedLecturers as $lid => $count) {
                            \NotificationService::send(
                                (int)$lid,
                                'info',
                                'Phân bổ sinh viên hướng dẫn mới',
                                "Hệ thống điều phối đã ghép {$count} sinh viên vào các đề tài hướng dẫn của bạn trong đợt hiện tại.",
                                'lecturer/students.php'
                            );
                        }
                        foreach ($unallocatedIds as $uid) {
                            $uid = (int)$uid;
                            if ($uid > 0) {
                                \NotificationService::send(
                                    $uid,
                                    'warning',
                                    'Thông báo kết quả điều phối nguyện vọng',
                                    'Nguyện vọng hiện tại trong đợt chưa được phân bổ do hết chỉ tiêu đề tài hoặc giảng viên hướng dẫn. Vui lòng liên hệ Giáo vụ hoặc chọn đề tài còn chỗ.',
                                    'student/topics.php'
                                );
                            }
                        }
                    } catch (\Throwable) {
                        // Notification delivery failure must not fail committed allocation
                    }
                }
            }
        }

        return $result;
    }

    // =========================================================================
    // QUERY METHODS — Phương thức đọc dữ liệu
    // =========================================================================

    /**
     * Đóng DEBT-M4-03: Trả về số lượng slot đã sử dụng (approved) của một đề tài.
     *
     * Đây là điểm tích hợp duy nhất giữa Topics Module và Registration Module
     * cho mục đích đọc số lượng sinh viên đang thực hiện đề tài.
     *
     * Dùng bởi:
     * - student/topics.php — hiển thị số slot đã dùng trên danh sách đề tài
     * - lecturer/topics.php — hiển thị số slot đã dùng trên danh sách đề tài của GV
     */
    public static function getTopicOccupiedSlots(int $topicId): int
    {
        return (new SqlRegistrationRepository())->countOccupiedSlotsByTopicId($topicId);
    }

    /**
     * Trả về danh sách yêu cầu hủy đề tài đang chờ xử lý kèm thông tin sinh viên và đề tài.
     * Dùng bởi admin/approve_cancels.php để hiển thị danh sách cần phê duyệt.
     *
     * @return array[] Mảng các bản ghi với keys:
     *   cancel_request_id, registration_id, cancel_reason, requested_at,
     *   registration_status, student_id, student_name, mssv, lecturer_name, topic_title
     */
    public static function getPendingCancellationRequestsWithDetails(): array
    {
        $db = DatabaseConnection::getInstance();
        $sql = "
            SELECT
                cr.id           AS cancel_request_id,
                cr.registration_id,
                cr.reason       AS cancel_reason,
                cr.created_at   AS requested_at,
                r.status        AS registration_status,
                s.id            AS student_id,
                s.full_name     AS student_name,
                s.username      AS mssv,
                l.full_name     AS lecturer_name,
                t.title         AS topic_title
            FROM cancel_requests cr
            JOIN registrations r ON cr.registration_id = r.id
            JOIN users s ON r.student_id = s.id
            JOIN users l ON r.lecturer_id = l.id
            JOIN topics t ON r.topic_id = t.id
            WHERE cr.status = 'pending'
            ORDER BY cr.created_at DESC
        ";
        return $db->fetchAll($sql);
    }

    /**
     * Tra cứu bản đăng ký theo ID (Cross-module contract query).
     */
    public static function getRegistrationById(int $id): ?\SmartThesis\Modules\Registration\Domain\Registration
    {
        return (new SqlRegistrationRepository())->findById($id);
    }

    /**
     * Tra cứu bản đăng ký active của sinh viên (Cross-module contract query).
     */
    public static function getActiveRegistrationByStudentId(int $studentId, ?int $sectionId = null, bool $capstoneOnly = false): ?\SmartThesis\Modules\Registration\Domain\Registration
    {
        return (new SqlRegistrationRepository())->findActiveByStudentId($studentId, $sectionId, $capstoneOnly);
    }

    // =========================================================================
    // CREDIT COURSE PROJECT GROUPS, LINEAGE & WORKSPACE FACADE
    // =========================================================================

    public static function createProjectGroup(int $studentId, int $sectionId, string $groupName, ?int $maxMembers = null): Result
    {
        return (new CreateProjectGroup(self::groups(), self::transaction(), self::academic()))
            ->execute($studentId, $sectionId, $groupName, $maxMembers);
    }

    public static function joinProjectGroup(int $studentId, int $sectionId, string $joinCode): Result
    {
        return (new JoinProjectGroup(self::groups(), self::transaction(), self::academic()))
            ->execute($studentId, $sectionId, $joinCode);
    }

    public static function leaveProjectGroup(int $studentId, int $sectionId): Result
    {
        return (new LeaveProjectGroup(self::groups(), self::transaction()))
            ->execute($studentId, $sectionId);
    }

    /** @return array<string, mixed>|null */
    public static function getStudentGroupInSection(int $studentId, int $sectionId): ?array
    {
        $group = self::groups()->findActiveGroupForStudentInSection($studentId, $sectionId);
        if (!$group) {
            return null;
        }
        $data = $group->toArray();
        $data['members'] = self::groups()->getActiveMemberDetails((int)$group->getId());
        return $data;
    }

    /** @return array<int, array<string, mixed>> */
    public static function getGroupMembers(int $groupId): array
    {
        return self::groups()->getActiveMemberDetails($groupId);
    }

    /** @return array<int, array<string, mixed>> */
    public static function listSectionGroups(int $sectionId): array
    {
        return self::groups()->listSectionGroups($sectionId);
    }

    /** @return array{active: ?array<string, mixed>, workspaces: array<int, array<string, mixed>>} */
    public static function resolveStudentWorkspace(
        int $studentId,
        ?int $requestedRegId = null,
        ?int $requestedSectionId = null,
        ?int $sessionRegId = null,
        ?int $sessionSectionId = null,
        ?string $requestedWorkspaceKey = null,
        ?string $sessionWorkspaceKey = null
    ): array {
        return (new ResolveStudentWorkspace(self::groups()))
            ->execute(
                $studentId,
                $requestedRegId,
                $requestedSectionId,
                $sessionRegId,
                $sessionSectionId,
                $requestedWorkspaceKey,
                $sessionWorkspaceKey
            );
    }

    /** @return array<int, array<string, mixed>> */
    public static function listStudentWorkspaces(int $studentId): array
    {
        return self::groups()->listStudentWorkspaces($studentId);
    }

    /** @return array<int, array<string, mixed>> */
    public static function getCompletedLineageCandidates(int $studentId): array
    {
        return self::registrations()->findCompletedLineageCandidates($studentId);
    }

    /** @return array<int, array<string, mixed>> */
    public static function getLineageChain(int $registrationId): array
    {
        return self::registrations()->getLineageChain($registrationId);
    }

    /**
     * Hợp đồng với Evaluation Module (M6 Architecture Contract 6.1):
     * Đánh dấu đề tài đã hoàn tất (registrations.status = 'completed') sau khi đã nghiệm thu hậu bảo vệ.
     */
    public static function completeRegistration(int $regId): bool
    {
        return (new SqlRegistrationRepository())->completeRegistration($regId);
    }
}
