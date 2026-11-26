<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;

/** @deprecated Compatibility adapter; provides a keyed digest, not a PKI signature. */
final class EvaluationPKIService
{
    public function __construct(PDO $db) {}
    public function submitAndSign(int $internshipId, array $criteriaScores, string $privateKey): string
    {
        $owner = EvaluationBridge::getEnterpriseInternshipOwner($internshipId);
        if ($owner === null) throw new RuntimeException('Không tìm thấy thông tin thực tập.');
        $result = EvaluationBridge::signEnterpriseEvaluation($internshipId, $owner, $criteriaScores, $privateKey);
        if ($result->isFailure()) throw new RuntimeException($result->getMessage());
        return (string)$result->getData()['signature'];
    }
    public function isLocked(int $internshipId): bool { return EvaluationBridge::isEnterpriseEvaluationLocked($internshipId); }
    public function verifyEvaluation(int $internshipId, string $privateKey): bool
    {
        $result = EvaluationBridge::verifyEnterpriseEvaluation($internshipId, $privateKey);
        return $result->isSuccess() && (bool)($result->getData()['valid'] ?? false);
    }
}
