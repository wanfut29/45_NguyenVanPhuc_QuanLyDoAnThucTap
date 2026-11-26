<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Profile\Presentation;
use SmartThesis\Modules\Profile\Application\GetElectronicAcademicProfile;
use SmartThesis\Modules\Profile\Application\ProfileMerkleSnapshotService;
use SmartThesis\Modules\Profile\Application\ProfileProjectionPolicy;
use SmartThesis\Modules\Profile\Infrastructure\SqlProfileAccessQuery;
use SmartThesis\Modules\Profile\Infrastructure\SqlProfileOptionalEvidenceQuery;
use SmartThesis\Modules\Profile\Infrastructure\SqlProfileSourceQuery;
use SmartThesis\Shared\Domain\Result;
final class ProfileBridge {
    public static function getElectronicAcademicProfile(int $actorId,string $authoritativeRole,int $studentId): Result {
        $access=new SqlProfileAccessQuery();
        $result=(new GetElectronicAcademicProfile(new ProfileProjectionPolicy($access),new SqlProfileSourceQuery(),new SqlProfileOptionalEvidenceQuery()))
            ->execute($actorId,$authoritativeRole,$studentId);
        if ($result->isSuccess()) {
            return Result::success((new ProfileMerkleSnapshotService())->attachToProfile($result->getData()));
        }
        return $result;
    }
}
