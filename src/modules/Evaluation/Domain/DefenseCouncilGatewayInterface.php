<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

/**
 * DefenseCouncilGatewayInterface — Port for Evaluation use cases to verify council
 * membership and retrieve session details without coupling to Defense Presentation layer.
 */
interface DefenseCouncilGatewayInterface
{
    public function isLecturerInCouncil(int $registrationId, int $lecturerId): bool;

    /** @return array{id:int,council_id:int,registration_id:int,defense_date:string,location:string,status:string,dean_approval_status:string,dean_signature_token:?string,approved_at:?string,start_time:?string,end_time:?string,members:array<int,array{lecturer_id:int,role:string}>}|null */
    public function getDefenseSessionByRegistration(int $registrationId): ?array;
}
