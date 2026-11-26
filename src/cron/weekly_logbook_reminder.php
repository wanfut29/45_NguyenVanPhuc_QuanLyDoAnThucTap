<?php
/**
 * Cronjob: Weekly Logbook Reminder
 * Chạy định kỳ (ví dụ: mỗi thứ 6 hàng tuần) để nhắc nhở sinh viên chưa nộp nhật ký.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../config/db.php';
if (!defined('BASE_URL')) {
    $envBase = env('BASE_URL', null);
    define('BASE_URL', $envBase !== null ? rtrim((string)$envBase, '/') : '');
}
if (!function_exists('htmlE')) {
    function htmlE(mixed $str): string {
        return htmlspecialchars((string)($str ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
require_once __DIR__ . '/../services/NotificationService.php';

$lockRow = fetchOne("SELECT GET_LOCK('st_weekly_logbook_reminder_lock', 0) AS locked");
if ((int)($lockRow['locked'] ?? 0) !== 1) {
    echo "[SKIP] Another weekly_logbook_reminder instance is already running.\n";
    exit(0);
}

try {
// Giả định: Internships kéo dài 12 tuần.
// Ta lấy các sinh viên đang 'ongoing' và chưa nộp báo cáo cho tuần hiện tại (tính từ ngày bắt đầu).

$ongoingInternships = fetchAll("
    SELECT ei.id, ei.student_id, ei.created_at, u.full_name, u.email
    FROM enterprise_internships ei
    JOIN users u ON ei.student_id = u.id
    WHERE ei.status = 'ongoing'
");

$now = time();

foreach ($ongoingInternships as $ei) {
    $startDate = strtotime($ei['created_at']);
    $weeksElapsed = floor(($now - $startDate) / (7 * 24 * 3600)) + 1;
    
    if ($weeksElapsed > 12) continue; // Đã quá 12 tuần (hoàn thành)

    // Kiểm tra xem đã nộp báo cáo cho tuần $weeksElapsed chưa
    $report = fetchOne("
        SELECT id FROM enterprise_weekly_reports 
        WHERE internship_id = ? AND week_number = ?
    ", [$ei['id'], $weeksElapsed]);

    if (!$report) {
        $notifTitle = '🔔 Nhắc nhở: Chưa nộp nhật ký Tuần ' . $weeksElapsed;
        $alreadySent = fetchOne("
            SELECT id FROM notifications
            WHERE user_id = ? AND title = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 DAY)
            LIMIT 1
        ", [$ei['student_id'], $notifTitle]);
        if (!$alreadySent) {
            NotificationService::send(
                $ei['student_id'], 
                'warning', 
                $notifTitle, 
                'Bạn chưa ghi nhận nhật ký cho tuần thực tập hiện tại. Vui lòng cập nhật tiến độ trước cuối tuần.',
                'student/logbook.php',
                true // Gửi cả email
            );
            echo "Sent reminder to Student ID: {$ei['student_id']} for Week $weeksElapsed\n";
        }
    }
}

// Tương tự cho Internal Internship/Thesis
$ongoingRegistrations = fetchAll("
    SELECT r.id, r.student_id, r.approved_at, r.registration_date, u.full_name, u.email
    FROM registrations r
    JOIN users u ON r.student_id = u.id
    WHERE r.status = 'approved' AND r.outline_status = 'approved'
");

foreach ($ongoingRegistrations as $r) {
    $startDate = strtotime((string)($r['approved_at'] ?: $r['registration_date']));
    $weeksElapsed = floor(($now - $startDate) / (7 * 24 * 3600)) + 1;
    
    if ($weeksElapsed > 15) continue; // Thesis thường 15 tuần

    $report = fetchOne("
        SELECT id FROM weekly_reports 
        WHERE registration_id = ? AND week_number = ?
    ", [$r['id'], $weeksElapsed]);

    if (!$report) {
        $notifTitle = '🔔 Nhắc nhở: Chưa nộp nhật ký Tuần ' . $weeksElapsed;
        $alreadySent = fetchOne("
            SELECT id FROM notifications
            WHERE user_id = ? AND title = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 DAY)
            LIMIT 1
        ", [$r['student_id'], $notifTitle]);
        if (!$alreadySent) {
            NotificationService::send(
                $r['student_id'], 
                'warning', 
                $notifTitle, 
                'Bạn chưa ghi nhận nhật ký cho tuần hiện tại. Hãy cập nhật tiến độ để Giảng viên hướng dẫn theo dõi.',
                'student/logbook.php',
                true
            );
            echo "Sent reminder to Student ID: {$r['student_id']} for Week $weeksElapsed (Internal)\n";
        }
    }
}
} finally {
    try {
        fetchOne("SELECT RELEASE_LOCK('st_weekly_logbook_reminder_lock')");
    } catch (Throwable) {
        // Best-effort lock release
    }
}
