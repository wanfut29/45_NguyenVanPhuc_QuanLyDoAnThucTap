<?php
declare(strict_types=1);

function lecturerDashboardData(int $lid): array
{
    // 1. Lấy thống kê số liệu
    $stats = fetchOne("
        SELECT
            (
                (SELECT COUNT(*) FROM registrations WHERE lecturer_id = ? AND status = 'pending') +
                (SELECT COUNT(*) FROM topic_applications WHERE lecturer_id = ? AND enterprise_status = 'approved' AND mentor_status = 'pending')
            ) as pending,
            (
                (SELECT COUNT(*) FROM registrations WHERE lecturer_id = ? AND status = 'approved') +
                (SELECT COUNT(*) FROM enterprise_internships i JOIN topic_applications ta ON i.student_id = ta.student_id AND i.topic_id = ta.topic_id WHERE ta.lecturer_id = ? AND i.status = 'ongoing')
            ) as active,
            (SELECT COUNT(*) FROM registrations WHERE lecturer_id = ? AND status = 'approved' AND (outline_status = 'submitted' OR final_submission_status = 'submitted')) as pending_outlines,
            (SELECT COUNT(*) FROM topics WHERE lecturer_id = ? AND status = 'open' AND deleted_at IS NULL) as open_topics,

            -- Radar: Sinh viên trễ báo cáo (Quá 7 ngày chưa có báo cáo mới)
            (
                (
                    SELECT COUNT(*) FROM registrations r
                    WHERE r.lecturer_id = ? AND r.status = 'approved'
                    AND NOT EXISTS (
                        SELECT 1 FROM weekly_reports w
                        WHERE w.registration_id = r.id AND w.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    )
                ) + (
                    SELECT COUNT(*) FROM enterprise_internships i
                    JOIN topic_applications ta ON i.student_id = ta.student_id AND i.topic_id = ta.topic_id
                    WHERE ta.lecturer_id = ? AND i.status = 'ongoing'
                    AND NOT EXISTS (
                        SELECT 1 FROM enterprise_weekly_reports ew
                        WHERE ew.internship_id = i.id AND ew.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    )
                )
            ) as late_reports,

            (
                SELECT COUNT(*) FROM enterprise_internships i
                JOIN topic_applications ta ON i.student_id = ta.student_id AND i.topic_id = ta.topic_id
                WHERE ta.lecturer_id = ? AND i.status = 'ongoing' AND i.score IS NULL
            ) as waiting_enterprise
    ", [$lid, $lid, $lid, $lid, $lid, $lid, $lid, $lid, $lid]);

    // 2. Lấy danh sách cần duyệt gấp (Đăng ký mới: ĐATN + B2B Mentor)
    $pending_list = fetchAll("
        SELECT r.id, u.full_name, u.username, t.title, r.registration_date, 'thesis' as reg_type
        FROM registrations r
        JOIN users u ON r.student_id = u.id
        JOIN topics t ON r.topic_id = t.id
        WHERE r.lecturer_id = ? AND r.status = 'pending'
        UNION ALL
        SELECT ta.id, u.full_name, u.username, et.title, ta.application_date as registration_date, 'b2b' as reg_type
        FROM topic_applications ta
        JOIN users u ON ta.student_id = u.id
        JOIN enterprise_topics et ON ta.topic_id = et.id
        WHERE ta.lecturer_id = ? AND ta.enterprise_status = 'approved' AND ta.mentor_status = 'pending'
        ORDER BY registration_date ASC LIMIT 10
    ", [$lid, $lid]);

    // 3. Lấy danh sách Sinh viên mới nộp đề cương / bản nộp cuối
    $new_outlines = fetchAll("
        SELECT r.id, u.full_name, u.username, t.title, r.registration_date,
               CASE
                   WHEN r.final_submission_status = 'submitted' THEN 'Bản cuối'
                   WHEN r.outline_status = 'submitted' THEN 'Đề cương'
                   ELSE 'Báo cáo'
               END as submission_type
        FROM registrations r
        JOIN users u ON r.student_id = u.id
        JOIN topics t ON r.topic_id = t.id
        WHERE r.lecturer_id = ? AND r.status = 'approved'
          AND (r.outline_status = 'submitted' OR r.final_submission_status = 'submitted')
        ORDER BY r.registration_date DESC LIMIT 5
    ", [$lid]);

    $quotaRow = fetchOne("SELECT max_students_quota FROM users WHERE id = ?", [$lid]);
    $maxQuota = ($quotaRow && $quotaRow['max_students_quota'] !== null && (int)$quotaRow['max_students_quota'] > 0)
        ? (int)$quotaRow['max_students_quota']
        : null;
    $stats['max_quota'] = $maxQuota;

    return [
        'stats' => $stats,
        'lists' => ['pending_regs' => $pending_list, 'new_outlines' => $new_outlines],
    ];
}
