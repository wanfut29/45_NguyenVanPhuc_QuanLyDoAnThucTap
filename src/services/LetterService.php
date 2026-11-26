<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;
use SmartThesis\Modules\Registration\Presentation\RegistrationBridge;

require_once __DIR__ . '/../vendor/autoload.php';

/** @deprecated Thin compatibility adapter; Registration owns the letter lifecycle. */
final class LetterService
{
    public function __construct(PDO $db) {}
    public function requestLetter(int $studentId, int $enterpriseId, ?int $registrationId = null, ?int $topicApplicationId = null): int
    { return (int)$this->unwrap(RegistrationBridge::requestIntroductionLetter($studentId, $enterpriseId, $registrationId, $topicApplicationId))['letter_id']; }
    public function issueLetter(int $letterId, string $batchNumber): bool { $this->unwrap(RegistrationBridge::issueIntroductionLetter($letterId, $batchNumber)); return true; }
    public function cancelLetter(int $letterId, string $reason): bool { $this->unwrap(RegistrationBridge::cancelIntroductionLetter($letterId, $reason)); return true; }
    public function reportLost(int $letterId, string $reason): bool { $this->unwrap(RegistrationBridge::reportIntroductionLetterLost($letterId, $reason)); return true; }
    public function getActiveLetter(int $studentId): ?array { return RegistrationBridge::getActiveIntroductionLetter($studentId); }
    public function getLettersByBatch(string $batchNumber): array { return RegistrationBridge::getIntroductionLettersByBatch($batchNumber); }
    public function getAuditStats(): array { return RegistrationBridge::getIntroductionLetterAuditStats(); }
    public function searchLetters(array $params, int $limit = 50, int $offset = 0): array { return RegistrationBridge::searchIntroductionLetters($params, $limit, $offset); }
    public function getLetterDetail(int $id): ?array { return RegistrationBridge::getIntroductionLetterDetail($id); }
    private function unwrap(\SmartThesis\Shared\Domain\Result $result): array
    { if ($result->isFailure()) throw new RuntimeException($result->getMessage()); return (array)$result->getData(); }
}
