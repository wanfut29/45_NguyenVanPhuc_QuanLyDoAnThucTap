<?php
require_once __DIR__ . '/../config/db.php';

class NotificationService
{

    /**
     * Bắn thông báo nội tuyến kiểu Mạng Xã hội
     * @param string $type: success, warning, info, error
     */
    public static function push($user_id, $title, $message, $link = '', $type = 'info')
    {
        try {
            $sql = "INSERT INTO notifications (user_id, title, message, link, type, is_read) VALUES (?, ?, ?, ?, ?, 0)";
            execute($sql, [$user_id, $title, $message, $link, $type]);
        } catch (Exception $e) {
            // Im lặng (Fail-safe)
        }
    }

    /**
     * Gửi thông báo đa kênh (In-app + Email)
     */
    public static function send($user_id, $type, $title, $message, $link = '', $send_email = false)
    {
        // 1. Lưu thông báo vào Database (Material 3 UI)
        self::push($user_id, $title, $message, $link, $type);

        // 2. Gửi Email nếu được yêu cầu
        if ($send_email) {
            require_once __DIR__ . '/MailService.php';
            $user = fetchOne("SELECT email, full_name FROM users WHERE id = ?", [$user_id]);
            
            if ($user && !empty($user['email'])) {
                $safeName = function_exists('htmlE')
                    ? htmlE($user['full_name'])
                    : htmlspecialchars((string)($user['full_name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $baseUrl = defined('BASE_URL') ? (string)BASE_URL : '';
                $emailBody = "
                <h2>Thông báo hệ thống</h2>
                <p>Xin chào <b>" . $safeName . "</b>,</p>
                <p>$message</p>
                <p>Vui lòng đăng nhập hệ thống để xem chi tiết và thực hiện các bước tiếp theo.</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='" . $baseUrl . "/$link' class='btn-primary'>Truy cập ngay</a>
                </div>";
                
                // Sử dụng Queue thay vì Send trực tiếp để tránh treo UI khi gửi số lượng lớn
                return MailService::queue($user['email'], $title, $emailBody);
            }
        }
        return true;
    }



    /**
     * Lấy các thông báo chưa đọc của user
     */
    public static function getUnread($user_id)
    {
        return fetchAll("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC", [$user_id]);
    }

    /**
     * Đánh dấu toàn bộ thông báo là đã đọc
     */
    public static function markAllAsRead($user_id)
    {
        return execute("UPDATE notifications SET is_read = 1 WHERE user_id = ?", [$user_id]);
    }

    /**
     * Lấy toàn bộ thông báo (bao gồm cả đã đọc)
     */
    public static function getAll($user_id, $limit = 40)
    {
        $limit = (int)$limit;
        return fetchAll("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT $limit", [$user_id]);
    }

    public static function delete($id, $user_id)
    {
        return execute("DELETE FROM notifications WHERE id = ? AND user_id = ?", [$id, $user_id]);
    }

    /**
     * Đánh dấu 1 thông báo là đã đọc
     */
    public static function markRead($noti_id, $user_id)
    {
        return execute("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?", [$noti_id, $user_id]);
    }

    /**
     * Engine mô phỏng Scheduled Cronjob: Check Deadline Nộp bài
     */
    public static function triggerDeadlineCronjob()
    {
        // Fix lỗi đường dẫn tmp trên Windows/XAMPP
        $tmp_file = sys_get_temp_dir() . '/ctut_cron_last_run.txt';
        $last_run = file_exists($tmp_file) ? (int)file_get_contents($tmp_file) : 0;

        // Mỗi 12 tiếng (43200 giây) chạy 1 lần để tối ưu RAM Server
        if (time() - $last_run < 43200) {
            return;
        }
        @file_put_contents($tmp_file, time());

        // Lấy Deadlines của hệ thống
        $settings = fetchAll("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('deadline_thesis', 'deadline_internship')");
        $dl = [];
        foreach ($settings as $s) {
            $dl[$s['setting_key']] = strtotime($s['setting_value']);
        }

        // Fix logic SQL: Sinh viên đã được duyệt đề tài nhưng trạng thái đề cương vẫn là 'pending' (chưa nộp)
        $lazy_students = fetchAll("
            SELECT r.id, r.student_id, t.type as prog_type 
            FROM registrations r
            JOIN topics t ON r.topic_id = t.id
            WHERE r.outline_status = 'pending' AND r.status = 'approved'
        ");

        $now = time();
        foreach ($lazy_students as $st) {
            $deadline = ($st['prog_type'] === 'thesis') ? ($dl['deadline_thesis'] ?? 0) : ($dl['deadline_internship'] ?? 0);

            if ($deadline > 0) {
                $days_left = floor(($deadline - $now) / 86400);

                if ($days_left <= 3 && $days_left >= 0) {
                    // Check xem đã nhắc nhở trong vòng 24h chưa để khỏi Spam Noti
                    $check = fetchOne("SELECT id FROM notifications WHERE user_id = ? AND title LIKE '%Sắp tới hạn nộp%' AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)", [$st['student_id']]);

                    if (!$check) {
                        self::push(
                            $st['student_id'],
                            '🛑 CẢNH BÁO: Sắp tới hạn nộp Báo cáo',
                            "Bạn chỉ còn $days_left ngày nữa để chốt file lên hệ thống. Giao diện tải tệp sẽ BỊ KHÓA VÀO ĐÚNG DEADLINE!",
                            'submissions.php' // Link tương đối
                        );
                    }
                }
            }
        }
    }
}
