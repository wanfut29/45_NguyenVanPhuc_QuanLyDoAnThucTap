<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Application;
use SmartThesis\Modules\Profile\Domain\ProfileAccessQueryInterface;
use SmartThesis\Modules\Profile\Domain\AuthorizedProfileScope;

final class ProfileProjectionPolicy {
    public const STUDENT='STUDENT',SUPERVISOR='SUPERVISOR',ACADEMIC_MANAGEMENT='ACADEMIC_MANAGEMENT';
    public function __construct(private ProfileAccessQueryInterface $access) {}
    public function authorize(int $actorId,string $claimedRole,int $studentId): ?AuthorizedProfileScope {
        $actor=$this->access->findActiveActor($actorId);
        if ($actor===null || strtolower($claimedRole)!==strtolower($actor['role'])) return null;
        
        switch (strtolower($actor['role'])) {
            case 'student':
                return $actorId===$studentId ? new AuthorizedProfileScope(self::STUDENT, true) : null;
            case 'lecturer':
                $scopes = $this->access->getSupervisedScopes($actorId, $studentId);
                if (!empty($scopes['registrations']) || !empty($scopes['internships'])) {
                    return new AuthorizedProfileScope(self::SUPERVISOR, false, $scopes['registrations'], $scopes['internships']);
                }
                return null;
            case 'dean':
            case 'secretary':
            case 'admin':
                return new AuthorizedProfileScope(self::ACADEMIC_MANAGEMENT, true);
            default:
                return null;
        }
    }
}
