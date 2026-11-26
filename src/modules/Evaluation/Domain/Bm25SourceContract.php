<?php

declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;
require_once __DIR__ . '/OfficialGradingPolicyQd369.php';

/** Source structure only. Never a grade calculator or authority for faculty rubric. */
final class Bm25SourceContract
{
    public const TEMPLATE_ID = 'CTUT_BM25';
    public const VERSION = 1;
    public const RESOLUTIONS = [
        'Thông qua, không cần chỉnh sửa',
        'Thông qua, có chỉnh sửa',
        'Viết lại đề cương mới theo ý kiến góp ý của Hội đồng',
    ];
    public const FIELDS = [
        'decision_read' => 'Thư ký đọc quyết định thành lập Ban chấm (Đồ án/Khóa luận tốt nghiệp)',
        'presentation_duration' => '4.1. Sinh viên trình bày Đồ án/Khóa luận tốt nghiệp trong thời gian',
        'review_comments' => '4.2. Nhận xét, đánh giá và câu hỏi của cán bộ hướng dẫn, cán bộ phản biện (đính kèm 02 bản nhận xét).',
        'discussion' => '4.3. Câu hỏi của các thành viên và trả lời của sinh viên, thảo luận của Ban chấm',
        'deliberation' => '5.1. Ban chấm hội ý:',
        'resolution' => 'QUYẾT NGHỊ CỦA BAN CHẤM ĐỒ ÁN/KHÓA LUẬN TỐT NGHIỆP',
        'corrections' => 'Nội dung cần chỉnh sửa/ đề xuất tên đề tài mới:',
        'closing_time' => '6. Trưởng ban chấm Đồ án/Khóa luận tốt nghiệp tuyên bố kết thúc buổi bảo vệ lúc',
    ];

    public static function narrative(mixed $input): array
    {
        if (!is_array($input) || array_diff(array_keys($input),array_keys(self::FIELDS))) {
            throw new \DomainException('BM2.5 chỉ nhận các mục nội dung nguồn; không nhận điểm/rubric từ người gọi.');
        }
        $result=[];$total=0;
        foreach ($input as $key=>$value) {
            if (!is_string($value) || strlen($value)>20000) throw new \DomainException('Mục nội dung BM2.5 tối đa 20.000 byte.');
            $value=trim($value);$total+=strlen($value);
            if ($key==='resolution' && $value!=='' && !in_array($value,self::RESOLUTIONS,true)) throw new \DomainException('Quyết nghị phải dùng lựa chọn từ biểu mẫu nguồn.');
            $result[$key]=$value;
        }
        if ($total>60000) throw new \DomainException('Tổng nội dung BM2.5 tối đa 60.000 byte.');
        return $result;
    }

    /** Authoritative CTUT QĐ 369/QĐ-ĐHKTCN BM 2.5 status. */
    public static function sourceStatus(): array
    {
        return [
            'template' => 'AVAILABLE',
            'structure' => 'AVAILABLE',
            'formula' => 'APPROVED_QD369_BM25',
            'policy_version' => OfficialGradingPolicyQd369::VERSION,
            'rubric' => 'FACULTY_DETAIL_OPTIONAL_10_POINT_SCALE',
            'score_allocation' => 'CT1_10_10_80_AND_CT2_20_10_10_60',
        ];
    }
}
