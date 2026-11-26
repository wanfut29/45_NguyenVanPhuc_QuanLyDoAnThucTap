<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Application;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Modules\Submission\Domain\ArtifactReference;
use SmartThesis\Modules\Submission\Domain\ArtifactRepositoryInterface;

final class AuthorizeFileDownload
{
    public function __construct(private ArtifactRepositoryInterface $artifacts) {}
    public function execute(int $actorUserId, array|string $actorRoles, string $fileIdentifier): Result
    {
        $canonical = ArtifactReference::canonical($fileIdentifier);
        if ($actorUserId <= 0 || $canonical === null) return Result::failure('Định danh tệp không hợp lệ.', 'FILE_DENIED');
        try {
            $matches = $this->artifacts->findArtifacts($canonical);
            if (!$matches) return Result::failure('Không có quyền truy cập tệp.', 'FILE_DENIED');
            // Explicit roles already supported by the verified academic workflow.
            $staff = (bool)array_intersect((array)$actorRoles, ['admin', 'dean', 'secretary']);
            foreach ($matches as $resource) {
                $owner = in_array('student', (array)$actorRoles, true) && (int)$resource['student_id'] === $actorUserId;
                $groupMember = in_array('student', (array)$actorRoles, true) && in_array($actorUserId, $resource['group_member_ids'] ?? [], true);
                $supervisor = in_array('lecturer', (array)$actorRoles, true) && (int)$resource['lecturer_id'] === $actorUserId;
                // Ambiguous shared pointers must satisfy every persisted relationship.
                if (!$staff && !$owner && !$groupMember && !$supervisor) return Result::failure('Không có quyền truy cập tệp.', 'FILE_DENIED');
            }
            return Result::success(['authorized'=>true, 'isSubmissionFile'=>true, 'type'=>$matches[0]['type'], 'file'=>$canonical]);
        } catch (\Throwable $e) {
            error_log('[Submission file authorization] lookup failed: ' . $e->getMessage());
            return Result::failure('Không thể xác minh quyền truy cập tệp.', 'FILE_DENIED');
        }
    }
}
