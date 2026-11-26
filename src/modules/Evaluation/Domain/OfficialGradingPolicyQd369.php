<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

use DomainException;

/**
 * Authoritative CTUT QĐ 369/QĐ-ĐHKTCN (03/04/2025) & BM 2.5 grading policy.
 * Pure Domain logic: zero SQL, zero HTTP/session state.
 */
final class OfficialGradingPolicyQd369
{
    public const POLICY_ID = 'CTUT-QD369-BM25';
    public const VERSION = 'QD369-BM25-2025-04-03';
    public const SOURCE_DOCUMENT = 'biểu mẫu đính kèm quy định thực hiện ĐA,KLTN,TTTNKNKN (1).docx';
    public const SOURCE_SHA256 = 'f33fe38aad93d0be8894e3a03cb71adddd93b5314086ac24b952ff8c9d3d9337';
    public const REGULATION_DISCIPLINE_SHA256 = '48dc095894955e14b1c4a8d0aeb114fa272d6055e6de61bc7ff6de9a8154ad35';
    public const MAX_DISCREPANCY = 2.0;

    /** @var array<string, float> */
    public const BM26B_RATING_SCORES = [
        'gioi' => 10.0,
        'giỏi' => 10.0,
        'kha' => 8.4,
        'khá' => 8.4,
        'tb' => 6.9,
        'trung binh' => 6.9,
        'trung bình' => 6.9,
        'kem' => 3.9,
        'kém' => 3.9,
    ];

    /** @var float[] 13 criteria weights per CTUT BM 2.6.b (30% Attitude + 30% Soft Skills + 40% Professional) */
    public const BM26B_WEIGHTS = [
        0.06, 0.06, 0.06, 0.06, 0.06,
        0.10, 0.10, 0.10,
        0.08, 0.08, 0.08, 0.08, 0.08,
    ];

    /** @return array<string, mixed> */
    public static function descriptor(array $scope = []): array
    {
        return [
            'status' => 'POLICY_APPROVED',
            'policy_id' => self::POLICY_ID,
            'version' => self::VERSION,
            'source_hash' => self::SOURCE_SHA256,
            'regulation_ref' => '369/QĐ-ĐHKTCN (03/04/2025) & Điều 14',
            'formula_school' => 'CT1: 10%TP2 + 10%TP3 + 80%TP4',
            'formula_enterprise_and_internship' => 'CT2: 20%TP1 + 10%TP2 + 10%TP3 + 60%TP4',
            'tp4_thesis' => '(CBHD + CBPB + Thư ký + Trưởng ban) / 4',
            'tp4_internship' => '(CBHD + CBPB) / 2',
            'max_discrepancy' => self::MAX_DISCREPANCY,
            'scope' => $scope,
            'candidates' => [[
                'policy_id' => self::POLICY_ID,
                'version' => self::VERSION,
                'source_hash' => self::SOURCE_SHA256,
            ]],
            'rubric' => 'BM2.2 / BM2.3b / BM2.4 (Thang điểm 10 theo Khoa chuyên môn)',
            'template' => 'CTUT_BM25_QD369',
            'reason' => 'APPROVED_BY_QD369_BM25',
        ];
    }

    public static function score(mixed $value): float
    {
        if (is_bool($value) || is_array($value) || is_object($value) || $value === null) {
            throw new DomainException('INVALID_SCORE_RANGE');
        }
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || !is_numeric($value)) {
                throw new DomainException('INVALID_SCORE_RANGE');
            }
        } elseif (!is_int($value) && !is_float($value)) {
            throw new DomainException('INVALID_SCORE_RANGE');
        }

        $num = (float) $value;
        if (!is_finite($num) || $num < 0.0 || $num > 10.0) {
            throw new DomainException('INVALID_SCORE_RANGE');
        }

        return $num;
    }

    public static function tp3MaxForCriterion(int $criterionNo): float
    {
        if ($criterionNo >= 1 && $criterionNo <= 4) {
            return 10.0;
        }
        if ($criterionNo >= 5 && $criterionNo <= 8) {
            return 5.0;
        }
        throw new DomainException('INVALID_TP3_CRITERION');
    }

    /**
     * Converts BM 2.6.b 13-criteria enterprise evaluation (ratings or numeric scores) to TP1.
     *
     * @param array<int, mixed> $ratings
     */
    public static function convertEnterpriseBm26b(array $ratings): float
    {
        $items = array_values($ratings);
        if (count($items) !== count(self::BM26B_WEIGHTS)) {
            throw new DomainException('BM26B_REQUIRES_13_CRITERIA');
        }

        $sum = 0.0;
        foreach ($items as $idx => $entry) {
            if (is_string($entry)) {
                $key = mb_strtolower(trim($entry), 'UTF-8');
                if (isset(self::BM26B_RATING_SCORES[$key])) {
                    $criterionScore = self::BM26B_RATING_SCORES[$key];
                } else {
                    $criterionScore = self::score($entry);
                }
            } else {
                $criterionScore = self::score($entry);
            }
            $sum += $criterionScore * self::BM26B_WEIGHTS[$idx];
        }

        return round($sum, 2);
    }

    /**
     * Computes official CT1/CT2 final score under QĐ 369 BM 2.5 + Điều 14 penalty + 2.0-point discrepancy check.
     *
     * @param array<string, mixed> $assessors
     * @return array<string, mixed>
     */
    public static function calculate(
        bool $isInternship,
        bool $atEnterprise,
        ?float $tp1,
        float $tp2,
        float $tp3,
        array $assessors,
        int $penaltyLevel = 0,
        bool $disciplinaryFailure = false
    ): array {
        if (!in_array($penaltyLevel, [0, 1, 2, 3], true)) {
            throw new DomainException('INVALID_PENALTY_LEVEL');
        }

        $tp2Val = self::score($tp2);
        $tp3Val = self::score($tp3);

        $useCt2 = $isInternship || $atEnterprise || ($tp1 !== null && $tp1 > 0.0);
        if ($useCt2) {
            if ($tp1 === null) {
                throw new DomainException('TP1_REQUIRED_FOR_CT2');
            }
            $tp1Val = self::score($tp1);
        } else {
            $tp1Val = null;
        }

        $required = $isInternship
            ? ['supervisor', 'examiner']
            : ['supervisor', 'chair', 'secretary', 'examiner'];

        $vals = [];
        foreach ($required as $role) {
            if (!array_key_exists($role, $assessors)) {
                throw new DomainException('MISSING_ASSESSOR_SCORE');
            }
            $vals[$role] = self::score($assessors[$role]);
        }

        if ($isInternship) {
            $tp4 = round(($vals['supervisor'] + $vals['examiner']) / 2.0, 2);
            $council = null;
            $panelDiscrepancy = abs($vals['supervisor'] - $vals['examiner']) > self::MAX_DISCREPANCY;
        } else {
            $tp4 = round(($vals['supervisor'] + $vals['chair'] + $vals['secretary'] + $vals['examiner']) / 4.0, 2);
            $panel = [$vals['chair'], $vals['secretary'], $vals['examiner']];
            $council = round(array_sum($panel) / 3.0, 2);
            $panelDiscrepancy = (max($panel) - min($panel)) > self::MAX_DISCREPANCY;
        }

        $enterpriseDiscrepancy = $useCt2 && abs($tp1Val - $tp4) > self::MAX_DISCREPANCY;
        $discrepancy = $panelDiscrepancy || $enterpriseDiscrepancy;

        $raw = $useCt2
            ? ((0.20 * $tp1Val) + (0.10 * $tp2Val) + (0.10 * $tp3Val) + (0.60 * $tp4))
            : ((0.10 * $tp2Val) + (0.10 * $tp3Val) + (0.80 * $tp4));
        $rawRounded = round($raw, 2);

        $multiplier = match ($penaltyLevel) {
            2 => 0.75,
            3 => 0.50,
            default => 1.0,
        };
        $final = $disciplinaryFailure ? 0.0 : round($rawRounded * $multiplier, 2);

        return [
            'policy_id' => self::POLICY_ID,
            'policy_version' => self::VERSION,
            'formula_code' => $useCt2 ? 'CT2' : 'CT1',
            'is_internship' => $isInternship,
            'at_enterprise' => $useCt2,
            'tp1' => $tp1Val,
            'tp2' => $tp2Val,
            'tp3' => $tp3Val,
            'tp4' => $tp4,
            'supervisor' => $vals['supervisor'],
            'chair' => $vals['chair'] ?? null,
            'secretary' => $vals['secretary'] ?? null,
            'examiner' => $vals['examiner'],
            'council' => $council,
            'raw_final' => $rawRounded,
            'penalty_level' => $penaltyLevel,
            'disciplinary_failure' => $disciplinaryFailure,
            'discrepancy' => $discrepancy,
            'panel_discrepancy' => $panelDiscrepancy,
            'enterprise_discrepancy' => $enterpriseDiscrepancy,
            'final' => $final,
        ];
    }
}
