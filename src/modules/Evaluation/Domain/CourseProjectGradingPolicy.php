<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

use InvalidArgumentException;

/**
 * CourseProjectGradingPolicy — Quy tắc tính điểm và kiểm tra bất biến cho Đồ án học phần tín chỉ.
 *
 * Hỗ trợ 2 chế độ chấm điểm theo lớp học phần:
 * - SUPERVISOR_ONLY: Điểm nền nhóm = Điểm GV hướng dẫn (tỷ trọng 1.00 / 0.00).
 * - DUAL_EXAMINER: Điểm nền nhóm = (GVHD * supervisor_weight) + (GV vấn đáp * examiner_weight).
 *   Phát hiện chênh lệch bất thường khi |GVHD - GV vấn đáp| > 2.0 điểm.
 *
 * Phân hóa cá nhân trong nhóm:
 * - Điều chỉnh cá nhân nằm trong [-3.00, +3.00].
 * - Điểm tổng kết cá nhân = clamp(round(group_base_score + adjustment, 2), 0.00, 10.00).
 */
final class CourseProjectGradingPolicy
{
    public const MODE_SUPERVISOR_ONLY = 'SUPERVISOR_ONLY';
    public const MODE_DUAL_EXAMINER = 'DUAL_EXAMINER';

    public const MIN_SCORE = 0.0;
    public const MAX_SCORE = 10.0;
    public const MIN_ADJUSTMENT = -3.0;
    public const MAX_ADJUSTMENT = 3.0;
    public const DISCREPANCY_THRESHOLD = 2.0;

    public static function validateMode(string $mode): string
    {
        $normalized = strtoupper(trim($mode));
        if (!in_array($normalized, [self::MODE_SUPERVISOR_ONLY, self::MODE_DUAL_EXAMINER], true)) {
            throw new InvalidArgumentException("Chế độ chấm điểm không hợp lệ: '{$mode}'.");
        }
        return $normalized;
    }

    public static function validateScore(float $score, string $label = 'Điểm'): float
    {
        if (!is_finite($score) || $score < self::MIN_SCORE || $score > self::MAX_SCORE) {
            throw new InvalidArgumentException("{$label} phải nằm trong khoảng 0.00 đến 10.00.");
        }
        return round($score, 2);
    }

    public static function validateWeights(string $mode, float $supervisorWeight, float $examinerWeight): void
    {
        $normalizedMode = self::validateMode($mode);
        if (!is_finite($supervisorWeight) || !is_finite($examinerWeight)) {
            throw new InvalidArgumentException('Tỷ trọng điểm phải là số hợp lệ.');
        }
        if ($supervisorWeight < 0.0 || $examinerWeight < 0.0 || abs(($supervisorWeight + $examinerWeight) - 1.0) > 0.001) {
            throw new InvalidArgumentException('Tổng tỷ trọng điểm GVHD và GV vấn đáp phải bằng 1.00.');
        }
        if ($normalizedMode === self::MODE_DUAL_EXAMINER && $examinerWeight <= 0.0) {
            throw new InvalidArgumentException('Chế độ DUAL_EXAMINER yêu cầu tỷ trọng GV vấn đáp lớn hơn 0.');
        }
    }

    public static function validateAdjustment(float $adjustment): float
    {
        if (!is_finite($adjustment) || $adjustment < self::MIN_ADJUSTMENT || $adjustment > self::MAX_ADJUSTMENT) {
            throw new InvalidArgumentException('Điều chỉnh điểm cá nhân phải nằm trong khoảng -3.00 đến +3.00.');
        }
        return round($adjustment, 2);
    }

    public static function hasDiscrepancy(string $mode, ?float $supervisorScore, ?float $examinerScore): bool
    {
        $normalizedMode = self::validateMode($mode);
        if ($normalizedMode !== self::MODE_DUAL_EXAMINER || $supervisorScore === null || $examinerScore === null) {
            return false;
        }
        return abs($supervisorScore - $examinerScore) > self::DISCREPANCY_THRESHOLD;
    }

    public static function computeGroupBaseScore(
        string $mode,
        ?float $supervisorScore,
        ?float $examinerScore,
        float $supervisorWeight,
        float $examinerWeight
    ): ?float {
        $normalizedMode = self::validateMode($mode);
        self::validateWeights($normalizedMode, $supervisorWeight, $examinerWeight);

        if ($normalizedMode === self::MODE_SUPERVISOR_ONLY) {
            if ($supervisorScore === null) {
                return null;
            }
            $sup = self::validateScore($supervisorScore, 'Điểm GV hướng dẫn');
            return abs($supervisorWeight - 1.0) < 0.001
                ? $sup
                : round($sup * $supervisorWeight, 2);
        }

        if ($supervisorScore === null || $examinerScore === null) {
            return null;
        }

        $sup = self::validateScore($supervisorScore, 'Điểm GV hướng dẫn');
        $exam = self::validateScore($examinerScore, 'Điểm GV vấn đáp');

        return round(($sup * $supervisorWeight) + ($exam * $examinerWeight), 2);
    }

    public static function computeIndividualFinalScore(float $groupBaseScore, float $adjustment): float
    {
        $base = self::validateScore($groupBaseScore, 'Điểm nền nhóm');
        $adj = self::validateAdjustment($adjustment);

        return round(max(self::MIN_SCORE, min(self::MAX_SCORE, $base + $adj)), 2);
    }

    public static function roundScore(float $score): float
    {
        return round(self::validateScore($score, 'Điểm tổng kết'), 1);
    }
}
