<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

use SmartThesis\Shared\Domain\BaseEntity;

/**
 * LecturerProfile — Thực thể Hồ sơ học vụ & định mức của Giảng viên.
 *
 * Quản lý học hàm/học vị, bộ môn, chuyên môn, kỹ năng và hạn mức (quota)
 * số lượng sinh viên được phép hướng dẫn làm khóa luận / đồ án tốt nghiệp.
 */
class LecturerProfile extends BaseEntity
{
    private int $userId;
    private ?string $academicRank;
    private ?string $department;
    private ?string $expertise;
    private ?string $skills;
    private int $maxStudentsQuota;

    public function __construct(
        int $userId,
        ?string $academicRank = null,
        ?string $department = null,
        ?string $expertise = null,
        ?string $skills = null,
        int $maxStudentsQuota = 5
    ) {
        parent::__construct($userId);
        $this->userId = $userId;
        $this->academicRank = $academicRank;
        $this->department = $department;
        $this->expertise = $expertise;
        $this->skills = $skills;
        $this->maxStudentsQuota = max(0, $maxStudentsQuota);
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getAcademicRank(): ?string
    {
        return $this->academicRank;
    }

    public function setAcademicRank(?string $academicRank): self
    {
        $this->academicRank = $academicRank;
        $this->markAsUpdated();
        return $this;
    }

    public function getDepartment(): ?string
    {
        return $this->department;
    }

    public function setDepartment(?string $department): self
    {
        $this->department = $department;
        $this->markAsUpdated();
        return $this;
    }

    public function getExpertise(): ?string
    {
        return $this->expertise;
    }

    public function setExpertise(?string $expertise): self
    {
        $this->expertise = $expertise;
        $this->markAsUpdated();
        return $this;
    }

    public function getSkills(): ?string
    {
        return $this->skills;
    }

    public function setSkills(?string $skills): self
    {
        $this->skills = $skills;
        $this->markAsUpdated();
        return $this;
    }

    public function getMaxStudentsQuota(): int
    {
        return $this->maxStudentsQuota;
    }

    public function updateQuota(int $newQuota): self
    {
        $this->maxStudentsQuota = max(0, $newQuota);
        $this->markAsUpdated();
        return $this;
    }

    /**
     * Xác định định mức hướng dẫn theo Điều 5 Dự thảo Quyết định 339 (Phương án 1 - Quy tắc chuyển tiếp).
     *
     * Bảng định mức cho Giảng viên cơ hữu theo đợt học vụ:
     * - GS / GVCC: 9 (khóa luận/đồ án) / 18 (thực tập)
     * - PGS / TS / GVC: 6 (khóa luận/đồ án) / 12 (thực tập)
     * - ThS / Giảng viên: 3 (khóa luận/đồ án) / 6 (thực tập)
     * - Không rõ chức danh / ngoại lệ: Fallback về maxStudentsQuota do Trưởng khoa phê duyệt riêng.
     *
     * @param string $track 'thesis' hoặc 'internship'
     * @return int
     */
    public function resolveQuotaByRank(string $track = 'thesis'): int
    {
        $rankQuota = self::quotaForRank($this->academicRank, $track);
        if ($rankQuota !== null) {
            return $rankQuota;
        }

        return $this->maxStudentsQuota;
    }

    /**
     * Tra cứu định mức chuẩn theo chức danh/học vị và phân hệ đào tạo (Điều 5 Dự thảo 339).
     *
     * @param string|null $academicRank
     * @param string $track 'thesis' | 'internship'
     * @return int|null null nếu không khớp chức danh chuẩn, yêu cầu fallback về quota phê duyệt riêng
     */
    public static function quotaForRank(?string $academicRank, string $track = 'thesis'): ?int
    {
        if ($track === 'course_project') {
            return null;
        }
        if ($academicRank === null) {
            return null;
        }

        $rank = mb_strtoupper(trim($academicRank), 'UTF-8');
        if ($rank === '') {
            return null;
        }

        $isInternship = ($track === 'internship');

        // 1. Nhóm GS / GVCC
        // Lưu ý: Cần loại trừ 'PGS' hoặc 'PHÓ GIÁO SƯ' trước khi so khớp 'GS' hoặc 'GIÁO SƯ'
        if (
            !str_contains($rank, 'PGS') &&
            !str_contains($rank, 'PHÓ GIÁO SƯ') &&
            !str_contains($rank, 'PHO GIAO SU') &&
            (
                $rank === 'GS' ||
                str_contains($rank, 'GS.') ||
                str_contains($rank, 'GVCC') ||
                str_contains($rank, 'GIÁO SƯ') ||
                str_contains($rank, 'GIAO SU') ||
                str_contains($rank, 'GIẢNG VIÊN CAO CẤP') ||
                str_contains($rank, 'GIANG VIEN CAO CAP')
            )
        ) {
            return $isInternship ? 18 : 9;
        }

        // 2. Nhóm PGS / TS / GVC
        if (
            str_contains($rank, 'PGS') ||
            str_contains($rank, 'PHÓ GIÁO SƯ') ||
            str_contains($rank, 'PHO GIAO SU') ||
            $rank === 'TS' ||
            str_contains($rank, 'TS.') ||
            str_contains($rank, 'TIẾN SĨ') ||
            str_contains($rank, 'TIEN SI') ||
            $rank === 'GVC' ||
            str_contains($rank, 'GIẢNG VIÊN CHÍNH') ||
            str_contains($rank, 'GIANG VIEN CHINH')
        ) {
            return $isInternship ? 12 : 6;
        }

        // 3. Nhóm ThS / Giảng viên
        if (
            str_contains($rank, 'THS') ||
            str_contains($rank, 'THẠC SĨ') ||
            str_contains($rank, 'THAC SI') ||
            $rank === 'GV' ||
            str_contains($rank, 'GIẢNG VIÊN') ||
            str_contains($rank, 'GIANG VIEN')
        ) {
            return $isInternship ? 6 : 3;
        }

        return null;
    }

    /**
     * Kiểm tra giảng viên còn hạn mức nhận thêm sinh viên hướng dẫn hay không.
     *
     * @param int $currentSupervisedCount Số sinh viên đang được hướng dẫn hiện tại
     * @return bool
     */
    public function hasAvailableQuota(int $currentSupervisedCount): bool
    {
        return $currentSupervisedCount < $this->maxStudentsQuota;
    }

    /**
     * Lấy số lượng chỉ tiêu còn trống.
     *
     * @param int $currentSupervisedCount Số sinh viên đang được hướng dẫn hiện tại
     * @return int
     */
    public function getRemainingQuota(int $currentSupervisedCount): int
    {
        return max(0, $this->maxStudentsQuota - $currentSupervisedCount);
    }

    /**
     * Tính tỷ lệ sử dụng chỉ tiêu hướng dẫn (%).
     *
     * @param int $currentSupervisedCount
     * @return float
     */
    public function getUsagePercentage(int $currentSupervisedCount): float
    {
        if ($this->maxStudentsQuota <= 0) {
            return 100.0;
        }

        return round(($currentSupervisedCount / $this->maxStudentsQuota) * 100, 1);
    }

    public function toArray(): array
    {
        return array_merge(parent::toArray(), [
            'user_id'            => $this->userId,
            'academic_rank'      => $this->academicRank,
            'department'         => $this->department,
            'expertise'          => $this->expertise,
            'skills'             => $this->skills,
            'max_students_quota' => $this->maxStudentsQuota,
            'quota_thesis'       => $this->resolveQuotaByRank('thesis'),
            'quota_internship'   => $this->resolveQuotaByRank('internship'),
        ]);
    }
}
