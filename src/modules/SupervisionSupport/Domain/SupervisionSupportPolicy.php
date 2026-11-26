<?php
declare(strict_types=1);

namespace SmartThesis\Modules\SupervisionSupport\Domain;

/**
 * Domain rules, value catalogs, and fairness/COI invariants for
 * Supervision Quality & Student Support (Smart-Thesis 2.0).
 */
final class SupervisionSupportPolicy
{
    public const POLICY_VERSION = 'SUPERVISION_SUPPORT_V1';

    public const KIND_CONTACT_REQUEST = 'SUP_CONTACT_REQUEST';
    public const KIND_FEEDBACK        = 'SUP_FEEDBACK';
    public const KIND_SUPPORT_CASE    = 'SUP_SUPPORT_CASE';

    public const DEFAULT_SLA_BUSINESS_DAYS = 3;

    public const WORK_TYPES = [
        'COURSE_PROJECT'        => 'Đồ án học kỳ',
        'GRADUATION_PROJECT'    => 'Đồ án / Khóa luận tốt nghiệp',
        'GRADUATION_INTERNSHIP' => 'Thực tập tốt nghiệp',
    ];

    public const EVALUATED_ROLES = [
        'COURSE_PROJECT'        => 'Giảng viên hướng dẫn / Phụ trách học phần',
        'GRADUATION_PROJECT'    => 'Giảng viên hướng dẫn / Cán bộ hỗ trợ',
        'GRADUATION_INTERNSHIP' => 'Giảng viên phụ trách / Người hướng dẫn doanh nghiệp',
    ];

    public const RESOLUTION_AUTHORITIES = [
        'COURSE_PROJECT'        => 'Giảng viên quản lý học phần / Bộ phận Học vụ Khoa',
        'GRADUATION_PROJECT'    => 'Ban Chủ nhiệm Khoa / Bộ phận Phụ trách Đồ án Tốt nghiệp',
        'GRADUATION_INTERNSHIP' => 'Điều phối Thực tập Khoa & Đầu mối Doanh nghiệp',
    ];

    public const FEEDBACK_CRITERIA = [
        'contactability'       => 'Khả năng liên lạc',
        'response_speed'       => 'Tốc độ phản hồi',
        'guidance_quality'     => 'Chất lượng hướng dẫn',
        'feedback_detail'      => 'Mức độ góp ý chi tiết',
        'respect_and_attitude' => 'Thái độ và sự tôn trọng',
    ];

    public const FEEDBACK_CRITERIA_DESCRIPTIONS = [
        'contactability'       => 'Mức độ thuận tiện khi liên hệ qua các kênh học vụ chính thức',
        'response_speed'       => 'Thời gian phản hồi câu hỏi, đề cương và báo cáo tiến độ',
        'guidance_quality'     => 'Mức độ rõ ràng, định hướng chuyên môn và phương pháp thực hiện',
        'feedback_detail'      => 'Mức độ cụ thể, chi tiết trong các nhận xét sửa bài',
        'respect_and_attitude' => 'Thái độ giao tiếp chuẩn mực, tôn trọng và khích lệ sinh viên',
    ];

    public const RATING_LABELS = [
        0 => 'Chưa chọn',
        1 => '1 — Rất cần cải thiện',
        2 => '2 — Cần cải thiện',
        3 => '3 — Đạt yêu cầu cơ bản',
        4 => '4 — Tốt, hỗ trợ kịp thời',
        5 => '5 — Rất tốt, tận tâm & rõ ràng',
    ];

    public const CONTACT_TOPICS = [
        'TOPIC_DIRECTION'     => 'Hỏi về định hướng đề tài & phạm vi nghiên cứu',
        'OUTLINE_REPORT'      => 'Xin góp ý đề cương / báo cáo tiến độ',
        'MEETING_SCHEDULE'    => 'Đăng ký lịch gặp trao đổi trực tiếp / trực tuyến',
        'MILESTONE_CHECK'     => 'Xác nhận điều kiện nộp mốc tiến độ / bảo vệ',
        'INTERNSHIP_SUPPORT'  => 'Hỗ trợ thủ tục & nội dung thực tập doanh nghiệp',
    ];

    public const CONTACT_CHANNELS = [
        'SMART_THESIS_PORTAL' => 'Cổng Smart-Thesis (Ghi nhận trực tiếp)',
        'UNIVERSITY_EMAIL'    => 'Email học vụ của Trường',
        'IN_PERSON_OFFICE'    => 'Gặp trực tiếp tại Khoa / Bộ môn',
        'PHONE_MESSAGING'     => 'Điện thoại / Nhóm trao đổi học vụ',
    ];

    public const OFFICIAL_CHANNELS = self::CONTACT_CHANNELS;

    public const ISSUE_CATEGORIES = [
        'UNREACHABLE_SUPERVISOR'        => 'Không liên lạc được với giảng viên',
        'DELAYED_FEEDBACK_DEADLINE'     => 'Chưa nhận được phản hồi khi hạn nộp sắp đến',
        'GUIDANCE_LACK_OR_AMBIGUITY'    => 'Thiếu hướng dẫn cụ thể làm ảnh hưởng tiến độ',
        'SERIOUS_ACADEMIC_DISAGREEMENT' => 'Bất đồng nghiêm trọng về phạm vi đề tài / phương pháp',
        'INTERNSHIP_SUPERVISION_ISSUE'  => 'Vướng mắc phối hợp hướng dẫn tại đơn vị thực tập',
    ];

    public const SUPPORT_ISSUE_CATEGORIES = self::ISSUE_CATEGORIES;

    public const URGENT_BYPASS_REASONS = [
        'NONE'                    => 'Theo quy trình thông thường (sau khi gửi yêu cầu liên hệ)',
        'DEADLINE_WITHIN_72H'     => 'Hạn nộp báo cáo / đề cương sắp đến (trong vòng 72 giờ)',
        'CANNOT_CONTACT_DIRECTLY' => 'Có lý do chính đáng không thể liên hệ trực tiếp với giảng viên',
        'REPEATED_UNANSWERED'     => 'Đã liên hệ nhiều lần qua kênh chính thức nhưng chưa có phản hồi',
    ];

    public const CASE_STATUS_LABELS = [
        'SUBMITTED'            => 'Đã tiếp nhận yêu cầu hỗ trợ',
        'AWAITING_EXPLANATION' => 'Đang mời giảng viên phản hồi / giải trình',
        'UNDER_REVIEW'         => 'Cấp có thẩm quyền đang xác minh bằng chứng',
        'RESOLVED'             => 'Đã có kết quả xử lý & phương án hỗ trợ',
        'APPEAL_REQUESTED'     => 'Đang yêu cầu xem xét lại kết quả',
        'CLOSED'               => 'Đã hoàn tất & đóng hồ sơ',
    ];

    /**
     * Compute proposed response deadline (default: 3 business days skipping Saturday/Sunday).
     */
    public static function calculateResponseDeadline(string|\DateTimeInterface $fromUtcOrLocal, int $businessDays = self::DEFAULT_SLA_BUSINESS_DAYS): string
    {
        if ($fromUtcOrLocal instanceof \DateTimeInterface) {
            $dt = \DateTimeImmutable::createFromInterface($fromUtcOrLocal);
        } else {
            $dt = new \DateTimeImmutable($fromUtcOrLocal ?: 'now');
        }
        $added = 0;
        while ($added < $businessDays) {
            $dt = $dt->modify('+1 day');
            $dow = (int)$dt->format('N'); // 1 (Mon) .. 7 (Sun)
            if ($dow < 6) {
                $added++;
            }
        }
        return $dt->format('Y-m-d H:i:s');
    }

    /**
     * Enforce Strict Conflict of Interest (COI) Guard:
     * Reported supervisor can NEVER be assigned to adjudicate or close their own support case.
     */
    public static function assertNoConflictOfInterest(int $handlerUserId, int $reportedSubjectId): void
    {
        if ($handlerUserId <= 0) {
            throw new \InvalidArgumentException('Người xử lý hồ sơ không hợp lệ.');
        }
        if ($handlerUserId === $reportedSubjectId) {
            throw new \DomainException('COI_VIOLATION: Giảng viên có tên trong phản ánh không được tự xử lý hoặc tự đóng hồ sơ của chính mình.');
        }
    }
}
