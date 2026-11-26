<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Infrastructure;

use SmartThesis\Modules\Evaluation\Domain\RegistrationCompletionGatewayInterface;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;

final class RegistrationCompletionGateway implements RegistrationCompletionGatewayInterface
{
    public function completeRegistration(int $registrationId): bool
    {
        $db=\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
        if (!$db->inTransaction()) throw new \DomainException('Academic completion transaction required.');
        $internship=$db->fetchOne('SELECT i.id,i.status,i.is_locked,g.final_score FROM enterprise_internships i JOIN grades g ON g.registration_id=i.registration_id WHERE i.registration_id=? FOR UPDATE',[$registrationId]);
        if ($internship) {
            $evaluation=$db->fetchOne('SELECT id FROM enterprise_evaluations WHERE internship_id=?',[$internship['id']]);
            if (!$evaluation || !in_array((string)$internship['status'], ['ongoing', 'completed'], true) || !(bool)$internship['is_locked'] || (float)$internship['final_score']<5) return false;
        }
        if (!RegistrationBridge::completeRegistration($registrationId)) return false;
        if ($internship) {
            // Same academic transaction: company evaluation alone can never elevate grading_status to finalized.
            $db->execute("UPDATE enterprise_internships i JOIN registrations r ON r.id=i.registration_id SET i.status='completed',i.grading_status='finalized' WHERE i.id=? AND r.status='completed' AND r.grading_status='finalized'",[$internship['id']]);
            $verified = $db->fetchOne("SELECT i.id FROM enterprise_internships i JOIN registrations r ON r.id=i.registration_id WHERE i.id=? AND i.status='completed' AND i.grading_status='finalized' AND r.status='completed' AND r.grading_status='finalized'", [$internship['id']]);
            if (!$verified) throw new \DomainException('Internship completion synchronization failed.');
        }
        return true;
    }
}
