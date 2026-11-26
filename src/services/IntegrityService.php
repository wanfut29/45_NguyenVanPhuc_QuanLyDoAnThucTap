<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Submission\Domain\PlagiarismAssessment;
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge;
use SmartThesis\Shared\Domain\Result;

/** @deprecated Evidence-only compatibility adapter for the Submission module. */
final class IntegrityService
{
    /** @var null|callable(int,string):Result */
    private $codeScanner;

    public function __construct(?callable $codeScanner = null)
    {
        $this->codeScanner = $codeScanner;
    }

    public function scanCodeSimilarity(int $submissionId, string $filePath): array
    {
        $result = $this->codeScanner !== null
            ? ($this->codeScanner)($submissionId, $filePath)
            : SubmissionBridge::scanCodeIntegrity($submissionId, $filePath);
        if (!$result instanceof Result || $result->isFailure()) {
            throw new RuntimeException($result instanceof Result ? $result->getMessage() : 'Integrity scanner contract failed.');
        }
        $payload = (array)$result->getData();
        $assessment = $payload['assessment'] ?? null;
        if (!$assessment instanceof PlagiarismAssessment) {
            throw new RuntimeException('Integrity scanner did not return canonical evidence.');
        }
        return [
            'score' => $assessment->getScore(),
            'status' => $assessment->getStatus()->getValue(),
            'matches' => $assessment->getMatches() ?? [],
            'match_with' => $assessment->getMatchedRegistrationId(),
            'report' => $assessment->getReport(),
        ];
    }

    public function scanOutline(int $registrationId, string $drivePointer): array
    {
        throw new RuntimeException('Legacy Drive-pointer outline scan retired; use SubmissionBridge::rescanOutline().');
    }
}
