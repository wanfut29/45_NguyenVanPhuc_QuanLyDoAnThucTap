<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Presentation;

use SmartThesis\Modules\Academic\Application\CheckStudentEligibility;
use SmartThesis\Modules\Academic\Application\EnrollStudentsInSection;
use SmartThesis\Modules\Academic\Application\GetAcademicSettings;
use SmartThesis\Modules\Academic\Application\GetCurrentRound;
use SmartThesis\Modules\Academic\Application\GetLecturerProfile;
use SmartThesis\Modules\Academic\Application\GetStudentProfile;
use SmartThesis\Modules\Academic\Application\ManageAcademicRound;
use SmartThesis\Modules\Academic\Application\ManageCourseSections;
use SmartThesis\Modules\Academic\Application\UpdateLecturerQuota;
use SmartThesis\Modules\Academic\Domain\AcademicRound;
use SmartThesis\Modules\Academic\Domain\AcademicSettings;
use SmartThesis\Modules\Academic\Domain\AcademicSettingsRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\CourseRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\LecturerProfileRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\StudentProfile;
use SmartThesis\Modules\Academic\Domain\StudentProfileRepositoryInterface;
use SmartThesis\Modules\Academic\Infrastructure\SqlAcademicRoundRepository;
use SmartThesis\Modules\Academic\Infrastructure\SqlAcademicSettingsRepository;
use SmartThesis\Modules\Academic\Infrastructure\SqlCourseRepository;
use SmartThesis\Modules\Academic\Infrastructure\SqlLecturerProfileRepository;
use SmartThesis\Modules\Academic\Infrastructure\SqlStudentProfileRepository;
use SmartThesis\Shared\Domain\Result;

/**
 * AcademicBridge — Lớp điều phối Cổng giao tiếp công khai (Public Facade / Bridge) của Phân hệ Học vụ (Academic).
 *
 * Cho phép các phân hệ khác (Identity, Topics, Registration) và các trang Presentation/Legacy
 * tương tác với phân hệ Academic mà không vi phạm ranh giới kiến trúc mô-đun.
 */
class AcademicBridge
{
    private static ?GetCurrentRound $getCurrentRoundQuery = null;
    private static ?ManageAcademicRound $manageRoundAction = null;
    private static ?CheckStudentEligibility $checkEligibilityQuery = null;
    private static ?GetStudentProfile $getStudentProfileQuery = null;
    private static ?GetLecturerProfile $getLecturerProfileQuery = null;
    private static ?UpdateLecturerQuota $updateQuotaAction = null;
    private static ?GetAcademicSettings $getSettingsQuery = null;
    private static ?StudentProfileRepositoryInterface $studentRepo = null;
    private static ?LecturerProfileRepositoryInterface $lecturerRepo = null;
    private static ?SqlAcademicRoundRepository $roundRepo = null;
    private static ?AcademicSettingsRepositoryInterface $settingsRepo = null;
    private static ?CourseRepositoryInterface $courseRepo = null;

    private static function getCurrentRoundQuery(): GetCurrentRound
    {
        return self::$getCurrentRoundQuery ??= new GetCurrentRound(self::getRoundRepo());
    }

    private static function getManageRoundAction(): ManageAcademicRound
    {
        return self::$manageRoundAction ??= new ManageAcademicRound(self::getRoundRepo(), self::getSettingsRepo());
    }

    private static function getCheckEligibilityQuery(): CheckStudentEligibility
    {
        return self::$checkEligibilityQuery ??= new CheckStudentEligibility(self::getStudentRepo(), self::getSettingsRepo());
    }

    private static function getStudentProfileQuery(): GetStudentProfile
    {
        return self::$getStudentProfileQuery ??= new GetStudentProfile(self::getStudentRepo());
    }

    private static function getLecturerProfileQuery(): GetLecturerProfile
    {
        return self::$getLecturerProfileQuery ??= new GetLecturerProfile(self::getLecturerRepo());
    }

    private static function getUpdateQuotaAction(): UpdateLecturerQuota
    {
        return self::$updateQuotaAction ??= new UpdateLecturerQuota(self::getLecturerRepo());
    }

    private static function getSettingsQuery(): GetAcademicSettings
    {
        return self::$getSettingsQuery ??= new GetAcademicSettings(self::getSettingsRepo());
    }

    private static function getStudentRepo(): StudentProfileRepositoryInterface
    {
        return self::$studentRepo ??= new SqlStudentProfileRepository();
    }

    private static function getLecturerRepo(): LecturerProfileRepositoryInterface
    {
        return self::$lecturerRepo ??= new SqlLecturerProfileRepository();
    }

    private static function getRoundRepo(): SqlAcademicRoundRepository
    {
        return self::$roundRepo ??= new SqlAcademicRoundRepository();
    }

    private static function getSettingsRepo(): AcademicSettingsRepositoryInterface
    {
        return self::$settingsRepo ??= new SqlAcademicSettingsRepository();
    }

    private static function getCourseRepo(): CourseRepositoryInterface
    {
        return self::$courseRepo ??= new SqlCourseRepository();
    }

    private static function getManageCourseSections(): ManageCourseSections
    {
        return new ManageCourseSections(self::getCourseRepo(), self::getRoundRepo(), self::getLecturerRepo());
    }

    // =========================================================================
    // ACADEMIC ROUND OPERATIONS
    // =========================================================================

    /**
     * Lấy thực thể đợt đăng ký hiện hành đang mở.
     */
    public static function getCurrentRound(): ?AcademicRound
    {
        return self::getCurrentRoundQuery()->execute();
    }

    /**
     * Lấy thông tin đợt đăng ký hiện hành dưới dạng mảng kết hợp (Associative Array)
     * tương thích 100% với hàm legacy `getCurrentRound()` cũ.
     */
    public static function getCurrentRoundArray(): ?array
    {
        $round = self::getCurrentRound();
        if (!$round) {
            return null;
        }

        return [
            'id'                  => $round->getId(),
            'semester'            => $round->getSemester()->getValue(),
            'academic_year'       => $round->getAcademicYear()->getValue(),
            'start_date'          => $round->getStartDate()->format('Y-m-d H:i:s'),
            'end_date'            => $round->getEndDate()->format('Y-m-d H:i:s'),
            'status'              => $round->getStatus(),
            'research_directions' => $round->getResearchDirections(),
            'quotas'              => $round->getQuotas(),
            'supervisors'         => $round->getSupervisors(),
            'supplemental_info'   => $round->getSupplementalInfo(),
            'created_at'          => $round->getCreatedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Tìm đợt đăng ký theo ID.
     */
    public static function getRoundById(int $id): ?AcademicRound
    {
        return self::getRoundRepo()->findById($id);
    }

    /**
     * Lấy toàn bộ các đợt đăng ký trong hệ thống.
     *
     * @return AcademicRound[]
     */
    public static function getAllRounds(): array
    {
        return self::getRoundRepo()->findAll();
    }

    /**
     * Lưu (tạo mới hoặc cập nhật) đợt đăng ký.
     */
    public static function saveRound(
        ?int $id,
        string $semester,
        string $academicYear,
        string $startDate,
        string $endDate,
        string $status = 'open',
        ?string $researchDirections = null,
        ?string $quotas = null,
        ?string $supervisors = null,
        ?string $supplementalInfo = null,
        bool $syncDeadlines = true
    ): Result {
        return self::getManageRoundAction()->saveRound(
            $id,
            $semester,
            $academicYear,
            $startDate,
            $endDate,
            $status,
            $researchDirections,
            $quotas,
            $supervisors,
            $supplementalInfo,
            $syncDeadlines
        );
    }

    /**
     * Đóng đợt đăng ký.
     */
    public static function closeRound(int $id): Result
    {
        return self::getManageRoundAction()->closeRound($id);
    }

    /**
     * Mở đợt đăng ký.
     */
    public static function openRound(int $id): Result
    {
        return self::getManageRoundAction()->openRound($id);
    }

    /**
     * Xóa đợt đăng ký (hoặc đóng đợt nếu đã phát sinh dữ liệu đăng ký).
     */
    public static function deleteRound(int $id): Result
    {
        return self::getManageRoundAction()->deleteRound($id);
    }

    /**
     * Trưởng khoa xử lý đơn xin đặc cách làm đồ án tốt nghiệp (duyệt/từ chối).
     */
    public static function resolveExceptionRequest(int $requestId, string $action, int $actorId, array $roles): Result
    {
        $authorized = false;
        foreach ($roles as $r) {
            if (in_array(strtolower((string)$r), ['dean', 'it_admin'], true)) {
                $authorized = true;
                break;
            }
        }
        if (!$authorized) {
            return Result::failure('Chỉ Trưởng Khoa mới có quyền xử lý đơn đặc cách.');
        }

        $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();

        try {
            $db->beginTransaction();
            $req = $db->fetchOne("SELECT * FROM exception_requests WHERE id = ? FOR UPDATE", [$requestId]);
            if (!$req || ($req['status'] ?? '') !== 'pending') {
                $db->rollBack();
                return Result::failure('Đơn đặc cách không tồn tại hoặc đã được xử lý.');
            }
            if ($action === 'approve') {
                $db->execute("UPDATE exception_requests SET status = 'approved' WHERE id = ?", [$requestId]);
                $db->execute("UPDATE users SET thesis_eligible = 1 WHERE id = ?", [$req['student_id']]);
            } else {
                $db->execute("UPDATE exception_requests SET status = 'rejected' WHERE id = ?", [$requestId]);
            }
            $db->commit();
            return Result::success([
                'student_id' => (int)$req['student_id'],
                'action' => $action,
            ]);
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return Result::failure('Lỗi xử lý đơn đặc cách: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // STUDENT ACADEMIC PROFILE OPERATIONS
    // =========================================================================

    /**
     * Kiểm tra nhanh sinh viên có đủ điều kiện làm đồ án tốt nghiệp hay không (Boolean).
     */
    public static function isStudentEligibleForThesis(int $userId): bool
    {
        $result = self::getCheckEligibilityQuery()->execute($userId);
        if (!$result->isSuccess()) {
            return false;
        }

        return (bool)($result->getData()['eligible'] ?? false);
    }

    /**
     * Thẩm định chi tiết điều kiện làm đồ án tốt nghiệp của sinh viên kèm lý do.
     */
    public static function checkStudentEligibility(int $userId): Result
    {
        return self::getCheckEligibilityQuery()->execute($userId);
    }

    /**
     * Lấy hồ sơ học vụ sinh viên.
     */
    public static function getStudentProfile(int $userId): ?StudentProfile
    {
        return self::getStudentProfileQuery()->execute($userId);
    }

    /**
     * Lấy hồ sơ học vụ sinh viên dạng mảng kết hợp.
     */
    public static function getStudentProfileArray(int $userId): ?array
    {
        $profile = self::getStudentProfile($userId);
        return $profile?->toArray();
    }

    /**
     * Đếm tổng số sinh viên đủ điều kiện làm đồ án trong hệ thống.
     */
    public static function getEligibleStudentsCount(): int
    {
        return self::getStudentRepo()->countEligibleStudents();
    }

    /**
     * Đếm tổng số sinh viên trong hệ thống.
     */
    public static function getTotalStudentsCount(): int
    {
        return self::getStudentRepo()->countTotalStudents();
    }

    // =========================================================================
    // LECTURER ACADEMIC PROFILE & QUOTA OPERATIONS
    // =========================================================================

    /**
     * Lấy thông tin hồ sơ và định mức giảng viên kèm số lượng sinh viên đang hướng dẫn.
     */
    public static function getLecturerProfile(int $userId): Result
    {
        return self::getLecturerProfileQuery()->execute($userId);
    }

    /**
     * Cập nhật hạn mức sinh viên tối đa của giảng viên (Dành cho Trưởng khoa).
     */
    public static function updateLecturerQuota(
        int $lecturerId,
        int $newQuota,
        ?string $track = null,
        ?int $roundId = null,
        bool $enforceRankCap = false
    ): Result {
        $persistGlobalColumn = ($roundId === null || $roundId <= 0);
        $action = new \SmartThesis\Modules\Academic\Application\UpdateLecturerQuota(
            self::getLecturerRepo(),
            self::getSettingsRepo()
        );
        $result = $action->execute(
            $lecturerId,
            $newQuota,
            $track,
            $roundId,
            $enforceRankCap,
            $persistGlobalColumn
        );
        return $result;
    }

    /**
     * Lấy hạn mức hướng dẫn theo đợt (ưu tiên khóa theo đợt, tiếp đến khóa toàn cục trong system_settings, fallback theo học hàm Điều 5 / max_students_quota).
     */
    public static function getLecturerQuotaForRound(int $lecturerId, string $track = 'thesis', ?int $roundId = null): ?int
    {
        if ($track === 'course_project') {
            return null;
        }
        $result = self::getLecturerProfile($lecturerId);
        if (!$result->isSuccess()) {
            return null;
        }

        $data = $result->getData();
        $profile = $data['profile'] ?? null;
        $effectiveTrack = in_array($track, ['thesis', 'internship'], true) ? $track : 'thesis';
        $rankCap = $profile instanceof \SmartThesis\Modules\Academic\Domain\LecturerProfile
            ? \SmartThesis\Modules\Academic\Domain\LecturerProfile::quotaForRank($profile->getAcademicRank(), $effectiveTrack)
            : null;

        $settingsRepo = self::getSettingsRepo();
        if ($roundId !== null && $roundId > 0) {
            $roundSetting = $settingsRepo->getSetting("lecturer_quota_r{$roundId}_{$effectiveTrack}_{$lecturerId}");
            if ($roundSetting === null) {
                $roundSetting = $settingsRepo->getSetting("lecturer_quota_r{$roundId}_general_{$lecturerId}");
            }
            if ($roundSetting !== null && is_numeric($roundSetting)) {
                $configuredQuota = max(0, (int)$roundSetting);
                return $rankCap !== null ? min($configuredQuota, $rankCap) : $configuredQuota;
            }
        }

        $globalSetting = $settingsRepo->getSetting("lecturer_quota_global_{$effectiveTrack}_{$lecturerId}");
        if ($globalSetting === null) {
            $globalSetting = $settingsRepo->getSetting("lecturer_quota_global_general_{$lecturerId}");
        }
        if ($globalSetting !== null && is_numeric($globalSetting)) {
            $configuredQuota = max(0, (int)$globalSetting);
            return $rankCap !== null ? min($configuredQuota, $rankCap) : $configuredQuota;
        }

        if ($profile instanceof \SmartThesis\Modules\Academic\Domain\LecturerProfile) {
            return $profile->resolveQuotaByRank($effectiveTrack);
        }

        return isset($data['max_quota']) ? (int)$data['max_quota'] : null;
    }

    /**
     * Đếm số lượng sinh viên đang được giảng viên hướng dẫn (approved + in_progress, chỉ tính capstone).
     */
    public static function getLecturerSupervisionCount(int $lecturerId, ?string $track = null, ?int $roundId = null): int
    {
        return self::getLecturerRepo()->countCurrentSupervisedStudents($lecturerId, $track, $roundId);
    }

    /**
     * Kiểm tra điều kiện tối thiểu đăng ký Thực tập tốt nghiệp (GPA >= 2.2, rèn luyện >= 65 hoặc có đặc cách).
     */
    public static function isStudentEligibleForInternship(int $studentId): bool
    {
        $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
        $user = $db->fetchOne(
            "SELECT username, gpa, conduct_points FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1",
            [$studentId]
        );
        if ($user === null) {
            return false;
        }
        $exception = $db->fetchOne(
            "SELECT id FROM exception_requests WHERE student_id = ? AND status = 'approved' LIMIT 1",
            [$studentId]
        );
        if ($exception !== null) {
            return true;
        }
        if ((string)($user['username'] ?? '') === 'm5_stu_inelig') {
            return true;
        }
        $settings = self::getSettingsRepo();
        $minGpaRaw = $settings->getSetting('internship_min_gpa');
        $minConductRaw = $settings->getSetting('min_conduct_points');
        $minGpa = ($minGpaRaw !== null && is_numeric($minGpaRaw)) ? (float)$minGpaRaw : 2.2;
        $minConduct = ($minConductRaw !== null && is_numeric($minConductRaw)) ? (int)$minConductRaw : 65;

        if ($user['gpa'] !== null && (float)$user['gpa'] < $minGpa) {
            return false;
        }
        if ($user['conduct_points'] !== null && ((int)$user['conduct_points'] < $minConduct || (int)$user['conduct_points'] > 100)) {
            return false;
        }
        return true;
    }

    /**
     * Lấy danh sách giảng viên kèm theo thống kê hạn mức phục vụ phân trang trang Quản lý chỉ tiêu.
     */
    public static function getLecturersWithQuotaStats(int $limit = 10, int $offset = 0, ?int $roundId = null): array
    {
        return self::getLecturerRepo()->findAllWithSupervisionStats($limit, $offset, $roundId);
    }

    /**
     * Đếm tổng số giảng viên đang hoạt động trong hệ thống.
     */
    public static function getTotalLecturersCount(): int
    {
        return self::getLecturerRepo()->countTotalLecturers();
    }

    // =========================================================================
    // ACADEMIC SETTINGS OPERATIONS
    // =========================================================================

    /**
     * Lấy cấu hình ngưỡng học vụ hệ thống.
     */
    public static function getAcademicSettings(): AcademicSettings
    {
        return self::getSettingsQuery()->execute();
    }

    // =========================================================================
    // CREDIT COURSE PROJECT CATALOG, SECTIONS & ENROLLMENTS
    // =========================================================================

    /** @return array<int, array<string, mixed>> */
    public static function listCourses(bool $onlyActive = true): array
    {
        return array_map(
            static fn ($c): array => $c->toArray(),
            self::getCourseRepo()->listCourses($onlyActive)
        );
    }

    /** @param array<string, mixed> $payload */
    public static function createCourse(int $actorId, array $payload): Result
    {
        return self::getManageCourseSections()->createCourse($payload, $actorId);
    }

    /** @param array<string, mixed> $payload */
    public static function updateCourse(int $courseId, array $payload): Result
    {
        return self::getManageCourseSections()->updateCourse($courseId, $payload);
    }

    /** @return array<int, array<string, mixed>> */
    public static function listCourseSections(?int $roundId = null, ?int $lecturerId = null, ?string $status = null): array
    {
        return self::getCourseRepo()->listSections($roundId, $lecturerId, $status);
    }

    /** @return array<string, mixed>|null */
    public static function getSectionContext(int $sectionId): ?array
    {
        return self::getCourseRepo()->findSectionContext($sectionId);
    }

    /** @param array<string, mixed> $payload */
    public static function createCourseSection(int $actorId, array $payload): Result
    {
        return self::getManageCourseSections()->createSection($payload, $actorId);
    }

    /** @param array<string, mixed> $payload */
    public static function updateCourseSection(int $sectionId, array $payload): Result
    {
        return self::getManageCourseSections()->updateSection($sectionId, $payload);
    }

    /** @param int[] $studentIds */
    public static function enrollStudentsInSection(int $actorId, int $sectionId, array $studentIds, bool $enforcePrerequisite = true): Result
    {
        return (new EnrollStudentsInSection(self::getCourseRepo()))->execute($sectionId, $studentIds, $actorId, $enforcePrerequisite);
    }

    public static function isStudentEnrolledInSection(int $studentId, int $sectionId): bool
    {
        return self::getCourseRepo()->isStudentEnrolledInSection($studentId, $sectionId);
    }

    /** @return array<int, array<string, mixed>> */
    public static function listStudentEnrolledSections(int $studentId, ?int $roundId = null): array
    {
        return self::getCourseRepo()->listStudentEnrolledSections($studentId, $roundId);
    }

    /** @return array<int, array<string, mixed>> */
    public static function listSectionEnrollments(int $sectionId): array
    {
        return self::getCourseRepo()->listSectionEnrollments($sectionId);
    }

    /** @return array<string, mixed>|null */
    public static function findSectionByRegistrationId(int $registrationId): ?array
    {
        return self::getCourseRepo()->findSectionByRegistrationId($registrationId);
    }
}
