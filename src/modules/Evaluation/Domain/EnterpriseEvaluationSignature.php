<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Domain;

use InvalidArgumentException;

/** Compatibility keyed HMAC-SHA256 digest for enterprise evaluation integrity; this is not asymmetric PKI. */
final class EnterpriseEvaluationSignature
{
    /** @var array<int, string> Authoritative 13 BM 2.6.a/b criteria labels matching OfficialGradingPolicyQd369::BM26B_WEIGHTS */
    public const CRITERIA_LABELS = [
        1 => 'Chấp hành nội quy công ty, nhà máy',
        2 => 'Tuân thủ thời gian làm việc',
        3 => 'Thái độ ứng xử, giao tiếp với CB-CNV',
        4 => 'Ý thức bảo vệ tài sản công ty',
        5 => 'Ý thức an toàn lao động',
        6 => 'Làm việc độc lập',
        7 => 'Làm việc theo nhóm',
        8 => 'Năng động, tích cực trong công việc',
        9 => 'Mức độ tìm hiểu, học hỏi kiến thức chuyên môn',
        10 => 'Mức độ cập nhật hiểu biết những vấn đề cấp thiết',
        11 => 'Mức độ hoàn thành công việc được giao',
        12 => 'Khả năng viết báo cáo kết quả thực tập',
        13 => 'Khả năng nhận thức vấn đề, thu thập thông tin',
    ];

    /** @return float[] */
    public static function normalizeScores(array $scores): array
    {
        if (count($scores) !== 13) throw new InvalidArgumentException('Biểu mẫu đánh giá phải có đúng 13 tiêu chí.');
        $normalized = [];
        foreach (array_values($scores) as $score) {
            if (!is_numeric($score) || !is_finite((float)$score) || (float)$score < 0 || (float)$score > 10) {
                throw new InvalidArgumentException('Mỗi tiêu chí đánh giá phải nằm trong khoảng 0 đến 10.');
            }
            $normalized[] = round((float)$score, 2);
        }
        return $normalized;
    }

    public static function total(array $scores): float
    {
        return OfficialGradingPolicyQd369::convertEnterpriseBm26b(self::normalizeScores($scores));
    }

    private static function canonicalPayload(string $studentCode, float $total, string $signedAt, array $scores = []): string
    {
        $normalizedScores = $scores !== []
            ? array_map(static fn (float $s): string => number_format($s, 2, '.', ''), self::normalizeScores($scores))
            : [];
        $payload = [
            'student_code' => $studentCode,
            'scores' => $normalizedScores,
            'total' => number_format(round($total, 2), 2, '.', ''),
            'signed_at' => $signedAt,
        ];
        return (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function sign(string $studentCode, float $total, string $signedAt, string $secret, array $scores = []): string
    {
        if ($secret === '') throw new InvalidArgumentException('Khóa ký không được để trống.');
        return hash_hmac('sha256', self::canonicalPayload($studentCode, $total, $signedAt, $scores), $secret);
    }

    public static function verify(string $signature, string $studentCode, float $total, string $signedAt, string $secret, array $scores = []): bool
    {
        return $signature !== '' && $secret !== '' && hash_equals(self::sign($studentCode, $total, $signedAt, $secret, $scores), $signature);
    }
}
