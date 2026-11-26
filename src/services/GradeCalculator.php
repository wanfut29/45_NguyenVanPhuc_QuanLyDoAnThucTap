<?php

declare(strict_types=1);

namespace App\Services;

use Exception;

/**
 * GradeCalculator & AnomalyDetector
 * 
 * Tính toán điểm và kiểm tra độ lệch điểm theo Điều 9 Quyết định 339/QĐ-ĐHKTCN.
 */
class GradeCalculator
{
    // Tỷ lệ điểm thành phần (Điều 9)
    private const WEIGHT_TP1 = 0.3; // Chuyên cần/Tiến độ
    private const WEIGHT_TP2 = 0.1; // Điểm CBHD
    private const WEIGHT_TP3 = 0.6; // Điểm Hội đồng

    // Độ lệch điểm tối đa cho phép (Khoản 1b Điều 9)
    public const MAX_SCORE_DIFF = 2.0;

    /**
     * Tính điểm tổng kết ĐATN
     * 
     * @param float $tp1 Điểm tiến độ
     * @param float $tp2 Điểm CBHD
     * @param array $tp3Scores Mảng điểm của 4 thành viên Hội đồng [S1, S2, S3, S4]
     * @return float Điểm tổng kết làm tròn 1 chữ số
     * @throws Exception nếu phát hiện sai lệch điểm
     */
    public function calculateFinalGrade(float $tp1, float $tp2, array $tp3Scores): float
    {
        // 1. Kiểm tra độ lệch điểm trước khi tính toán
        $this->validateScoreDifference($tp3Scores);

        // 2. Tính trung bình cộng Hội đồng (TP3)
        if (count($tp3Scores) === 0) {
            throw new Exception("Hội đồng phải có ít nhất một thành viên chấm điểm.");
        }
        $tp3Average = array_sum($tp3Scores) / count($tp3Scores);

        // 3. Tính điểm tổng kết theo công thức
        $finalScore = (self::WEIGHT_TP1 * $tp1) + 
                       (self::WEIGHT_TP2 * $tp2) + 
                       (self::WEIGHT_TP3 * $tp3Average);

        return round($finalScore, 1);
    }

    /**
     * Kiểm tra độ lệch điểm giữa các thành viên hội đồng (Anomaly Detection)
     * 
     * @param array $scoresArray Mảng điểm [score1, score2, ...]
     * @throws Exception nếu độ lệch > 2.0 theo Khoản 1b Điều 9
     */
    public function validateScoreDifference(array $scoresArray): void
    {
        $count = count($scoresArray);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $diff = abs($scoresArray[$i] - $scoresArray[$j]);
                if ($diff > self::MAX_SCORE_DIFF) {
                    throw new Exception(
                        sprintf(
                            "Độ lệch điểm vượt quá %.1f theo Khoản 1b Điều 9 (Lệch %.1f giữa các thành viên). Yêu cầu hội ý!",
                            self::MAX_SCORE_DIFF,
                            $diff
                        )
                    );
                }
            }
        }
    }
}
