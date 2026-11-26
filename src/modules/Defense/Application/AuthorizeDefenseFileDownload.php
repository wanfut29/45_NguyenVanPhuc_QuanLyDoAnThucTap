<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Defense\Application;

use SmartThesis\Shared\Domain\Result;
use SmartThesis\Modules\Defense\Domain\DefenseArtifactRepositoryInterface;

/**
 * AuthorizeDefenseFileDownload — Xác thực quyền tải tệp hành chính thuộc phân hệ Defense (resolution_file).
 *
 * TUÂN THỦ NGUYÊN TẮC BẢO MẬT FAIL-CLOSED:
 * - Resource không tồn tại -> TỪ CHỐI (DENY).
 * - Tra cứu tuyệt đối (Exact Match), 0 fuzzy LIKE queries.
 * - Chỉ cho phép: Sinh viên sở hữu, GVHD của đề tài, Giảng viên trong Hội đồng, hoặc Quản trị / Trưởng khoa / Giáo vụ.
 */
class AuthorizeDefenseFileDownload
{
    private DefenseArtifactRepositoryInterface $repo;

    public function __construct(DefenseArtifactRepositoryInterface $repo)
    {
        $this->repo = $repo;
    }

    public function execute(int $actorUserId, array|string $actorRoles, string $fileIdentifier): Result
    {
        $roles = is_array($actorRoles) ? $actorRoles : [$actorRoles];
        $fileIdentifier = trim($fileIdentifier);

        if ($fileIdentifier === '') {
            return Result::failure("Tên tệp tin không được để trống.");
        }

        // 1. Kiểm tra quyền quản trị toàn cục (Admin / Dean / Secretary)
        $adminRoles = ['admin', 'dean', 'secretary', 'it_admin'];
        foreach ($roles as $r) {
            if (in_array(strtolower((string)$r), $adminRoles, true)) {
                return Result::success(['authorized' => true, 'role' => 'admin_privileged']);
            }
        }

        // 2. Tra cứu chính xác trên bảng registrations theo resolution_file
        $regRow = $this->repo->findResolutionArtifact($fileIdentifier);

        if (!$regRow) {
            // Fail-closed: Không tìm thấy tệp trong phạm vi phân hệ Defense
            return Result::failure("Truy cập bị từ chối: Tệp tin không tồn tại hoặc không thuộc quyền quản lý của phân hệ Hội đồng.");
        }

        $regId = (int)$regRow['id'];
        $studentId = (int)$regRow['student_id'];
        $supervisorId = (int)($regRow['lecturer_id'] ?? 0);

        // 3. Sinh viên sở hữu hồ sơ
        if ($actorUserId === $studentId) {
            return Result::success(['authorized' => true, 'role' => 'student_owner', 'registration_id' => $regId]);
        }

        // 4. Giảng viên hướng dẫn
        if ($actorUserId === $supervisorId) {
            return Result::success(['authorized' => true, 'role' => 'supervisor', 'registration_id' => $regId]);
        }

        // 5. Giảng viên tham gia Hội đồng bảo vệ đã được Dean phê duyệt
        if ($this->repo->isCouncilMember($regId, $actorUserId)) {
            return Result::success(['authorized' => true, 'role' => 'council_member', 'registration_id' => $regId]);
        }

        // Mặc định từ chối (Fail-closed)
        return Result::failure("Truy cập bị từ chối: Bạn không có quyền truy cập tệp quyết định này.");
    }
}

