<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

use InvalidArgumentException;

/**
 * ScoreCalculationRule — Domain Service thực hiện tính toán điểm và phát hiện chênh lệch bất thường
 * theo Quyết định 339/QĐ-ĐHKTCN (INV-EVA-01, INV-EVA-02, INV-EVA-03).
 *
 * TUÂN THỦ NGHIÊM NGẶT RANH GIỚI DOMAIN:
 * - Thuần túy tính toán đại số và logic nghiệp vụ.
 * - Không truy vấn CSDL, không phụ thuộc HTTP, không chứa mã AI/LLM.
 */
class ScoreCalculationRule
{
    public const MAX_PERMISSIBLE_SCORE_DIFF = 2.0;

    /**
     * Xác thực khoảng điểm hợp lệ [0.0, 10.0].
     */
    public static function validateScoreRange(float $score, string $scoreName = 'Điểm'): void
    {
        if ($score < 0.0 || $score > 10.0 || is_nan($score)) {
            throw new InvalidArgumentException("{$scoreName} phải nằm trong khoảng từ 0.0 đến 10.0 (nhận được: {$score}).");
        }
    }

    /**
     * Tính toán điểm TP4 (Chuyên môn / Hội đồng) theo loại đề tài.
     *
     * @param bool $isInternship Đề tài thực tập tốt nghiệp hay Khóa luận tốt nghiệp
     * @param float $supervisor Điểm GV Hướng dẫn
     * @param float $score1 Điểm Trưởng ban / Thành viên 1
     * @param float $score2 Điểm Thư ký / Thành viên 2
     * @param float $score3 Điểm Phản biện / Thành viên 3
     */
    public static function calculateTP4(
        bool $isInternship,
        float $supervisor,
        float $score1 = 0.0,
        float $score2 = 0.0,
        float $score3 = 0.0
    ): float {
        self::validateScoreRange($supervisor, 'Điểm GVHD');
        self::validateScoreRange($score1, 'Điểm thành viên 1');
        self::validateScoreRange($score2, 'Điểm thành viên 2');
        self::validateScoreRange($score3, 'Điểm phản biện');

        if ($isInternship) {
            // TTTN: TP4 = (GVHD + GVPB) / 2
            $tp4 = ($supervisor + $score3) / 2.0;
        } else {
            // ĐATN/KLTN: TP4 = (GVHD + Trưởng ban + Thư ký + GVPB) / 4
            $scores = [$supervisor, $score1, $score2, $score3];
            $validScores = array_filter($scores, fn(float $s) => $s > 0.0);
            $count = count($validScores);
            if ($count === 0) {
                $tp4 = 0.0;
            } elseif ($count === 4) {
                $tp4 = array_sum($scores) / 4.0;
            } else {
                // Nếu chưa đủ cả 4 người chấm, tính trung bình các thành viên đã chấm
                $tp4 = array_sum($validScores) / (float)$count;
            }
        }

        return round($tp4, 2);
    }

    /**
     * Tính điểm tổng kết (Final Score) theo QĐ 339 (INV-EVA-01 & INV-EVA-02).
     *
     * Công thức QĐ 339:
     * - Có doanh nghiệp/thực tập (isEnterprise hoặc TP1 > 0):
     *   Final = (TP1 * 0.2) + (TP2 * 0.1) + (TP3 * 0.1) + (TP4 * 0.6)
     * - Không có doanh nghiệp/thực tập (TP1 = 0):
     *   Final = (TP2 * 0.1) + (TP3 * 0.1) + (TP4 * 0.8)
     *
     * Sau đó áp dụng chế tài vi phạm (PenaltyLevel):
     * - Level 2: Trừ 25% (nhân 0.75)
     * - Level 3: Trừ 50% (nhân 0.50)
     */
    public static function calculateFinalScore(
        float $tp1,
        float $tp2,
        float $tp3,
        float $tp4,
        bool $isInternship = false,
        ?PenaltyLevel $penaltyLevel = null
    ): float {
        self::validateScoreRange($tp1, 'Điểm TP1');
        self::validateScoreRange($tp2, 'Điểm TP2');
        self::validateScoreRange($tp3, 'Điểm TP3');
        self::validateScoreRange($tp4, 'Điểm TP4');

        $isEnterprise = $isInternship || ($tp1 > 0.0);

        if ($isEnterprise) {
            $rawFinal = ($tp1 * 0.2) + ($tp2 * 0.1) + ($tp3 * 0.1) + ($tp4 * 0.6);
        } else {
            $rawFinal = ($tp2 * 0.1) + ($tp3 * 0.1) + ($tp4 * 0.8);
        }

        $rawFinal = round($rawFinal, 2);

        $penalty = $penaltyLevel ?? new PenaltyLevel(PenaltyLevel::NONE);
        return $penalty->applyPenalty($rawFinal);
    }

    /**
     * Kiểm tra độ lệch điểm bất thường (Deterministic Score Discrepancy Rule — INV-EVA-03).
     *
     * Quy tắc phát hiện chênh lệch:
     * 1. Độ lệch giữa các thành viên chấm điểm hội đồng > 2.0 (Khoản 1b Điều 9).
     * 2. Hoặc độ lệch giữa Điểm doanh nghiệp (TP1) và Điểm chuyên môn (TP4) > 2.0.
     *
     * @return bool True nếu phát hiện chênh lệch bất thường (cần cờ 'flagged'), False nếu bình thường.
     */
    public static function hasScoreDiscrepancy(
        float $tp1,
        float $tp4,
        array $councilScores = []
    ): bool {
        // 1. Kiểm tra chênh lệch nội bộ hội đồng (max - min > 2.0)
        $validCouncilScores = array_filter($councilScores, fn(float $s) => $s > 0.0);
        if (count($validCouncilScores) >= 2) {
            $maxScore = max($validCouncilScores);
            $minScore = min($validCouncilScores);
            if (($maxScore - $minScore) > self::MAX_PERMISSIBLE_SCORE_DIFF) {
                return true;
            }
        }

        // 2. Kiểm tra chênh lệch giữa Doanh nghiệp và Chuyên môn
        if ($tp1 > 0.0 && $tp4 > 0.0) {
            if (abs($tp1 - $tp4) > self::MAX_PERMISSIBLE_SCORE_DIFF) {
                return true;
            }
        }

        return false;
    }
}
