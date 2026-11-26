<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature;
use SmartThesis\Shared\Domain\Result;

final class VerifyEnterpriseEvaluation
{
    public function __construct(private EnterpriseEvaluationRepositoryInterface $repository) {}
    public function execute(int $internshipId, string $secret): Result
    {
        $row = $this->repository->findSigned($internshipId);
        if ($row === null || empty($row['digital_signature'])) return Result::success(['valid' => false]);
        try {
            $scores = [];
            if (isset($row['scores']) && is_array($row['scores'])) {
                $scores = $row['scores'];
            } elseif (!empty($row['score_json']) && is_string($row['score_json'])) {
                $decoded = json_decode($row['score_json'], true);
                if (is_array($decoded) && count($decoded) === 13) {
                    $scores = array_values($decoded);
                }
            }
            if ($scores === []) {
                $hasAllCriteria = true;
                for ($i = 1; $i <= 13; $i++) {
                    if (!isset($row['criteria_' . $i]) || !is_numeric($row['criteria_' . $i])) {
                        $hasAllCriteria = false;
                        break;
                    }
                    $scores[] = (float)$row['criteria_' . $i];
                }
                if (!$hasAllCriteria) {
                    $scores = [];
                }
            }
            return Result::success(['valid' => EnterpriseEvaluationSignature::verify((string)$row['digital_signature'], (string)$row['student_code'], (float)$row['score'], (string)$row['signed_at'], $secret, $scores)]);
        } catch (\Throwable) { return Result::success(['valid' => false]); }
    }
}
