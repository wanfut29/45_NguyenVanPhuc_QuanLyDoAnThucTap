<?php
// services/DefenseService.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/MailService.php';

if (!defined('BASE_URL')) {
    define('BASE_URL', env('APP_URL', 'http://localhost:8080'));
}


class DefenseService {
    public static function sendNotifications($defense_id) {
        $info = fetchOne("
            SELECT 
                d.defense_date, d.location,
                s.id as student_id, s.email as student_email, s.full_name as student_name, 
                t.title as topic_title,
                l.email as supervisor_email, l.full_name as supervisor_name
            FROM defenses d
            JOIN registrations r ON d.registration_id = r.id 
            JOIN users s ON r.student_id = s.id 
            JOIN topics t ON r.topic_id = t.id 
            JOIN users l ON r.lecturer_id = l.id
            WHERE d.id = ?
        ", [$defense_id]);

        if (!$info) return false;

        $formatted_date = date('H:i - d/m/Y', strtotime($info['defense_date']));
        $location = $info['location'];
        
        // Format danh sách hội đồng
        $council_list = "";
        $members = fetchAll("
            SELECT u.full_name, u.academic_rank, d.council_role, u.email 
            FROM defense_council_members d 
            JOIN users u ON d.lecturer_id = u.id 
            WHERE d.defense_id = ?
        ", [$defense_id]);

        foreach ($members as $m) {
            $cleanName = trim((string)($m['full_name'] ?? ''));
            $rankStr = trim((string)($m['academic_rank'] ?? ''));
            $normRank = rtrim($rankStr, '. ');
            $displayMem = ($normRank !== '' && stripos($cleanName, $normRank) !== 0 && !preg_match('/^(GS(\.TS)?|PGS(\.TS)?|TS|ThS|CN|KS|GV)\.?\s/iu', $cleanName))
                ? ($normRank . '. ' . $cleanName)
                : $cleanName;
            $council_list .= "<li><b>{$m['council_role']}</b>: {$displayMem}</li>";
        }

        $subject = "Thông báo Lịch Bảo vệ Khóa luận/Thực tập Chính thức";
        
        // 1. Gửi cho Sinh viên
        if (!empty($info['student_email'])) {
            $body_student = "
                <h2>Thông báo Lịch Bảo vệ</h2>
                <p>Chào <b>{$info['student_name']}</b>,</p>
                <p>Hệ thống xin thông báo lịch bảo vệ chính thức cho đề tài: <b>{$info['topic_title']}</b></p>
                <div class='info-card'>
                    <p style='margin: 5px 0;'>📅 <b>Thời gian:</b> $formatted_date</p>
                    <p style='margin: 5px 0;'>📍 <b>Địa điểm:</b> $location</p>
                    <p style='margin: 15px 0 5px 0;'>👨‍🏫 <b>Hội đồng đánh giá:</b></p>
                    <ul style='margin: 5px 0; padding-left: 20px;'>$council_list</ul>
                </div>
                <p>Vui lòng chuẩn bị slide và có mặt trước 15 phút để làm thủ tục.</p>
                <a href='" . BASE_URL . "/student/dashboard.php' class='btn-primary'>Xem chi tiết Dashboard</a>
            ";
            MailService::send($info['student_email'], $subject, $body_student);
            
            // Thông báo hệ thống
            sendNotification($info['student_id'], "Lịch bảo vệ chính thức: $formatted_date tại $location", "student/dashboard.php");
        }

        // 2. Gửi cho Giảng viên hướng dẫn
        if (!empty($info['supervisor_email'])) {
            $body_sv = "
                <h2>Thông báo Lịch Bảo vệ</h2>
                <p>Kính thưa Thầy/Cô <b>{$info['supervisor_name']}</b>,</p>
                <p>Hệ thống xin thông báo lịch bảo vệ của sinh viên do Thầy/Cô hướng dẫn (<b>{$info['student_name']}</b>) đã được thiết lập.</p>
                <div class='info-card'>
                    <p>📅 <b>Thời gian:</b> $formatted_date</p>
                    <p>📍 <b>Địa điểm:</b> $location</p>
                </div>
                <p>Trân trọng kính mời Thầy/Cô đến tham dự buổi bảo vệ của sinh viên.</p>
                <a href='" . BASE_URL . "/lecturer/students.php' class='btn-primary'>Quản lý Sinh viên</a>
            ";
            MailService::send($info['supervisor_email'], $subject, $body_sv);

            // Thông báo hệ thống
            $lecturer = fetchOne("SELECT id FROM users WHERE email = ?", [$info['supervisor_email']]);
            if ($lecturer) {
                sendNotification($lecturer['id'], "Thông báo lịch bảo vệ của SV {$info['student_name']}: $formatted_date", "lecturer/students.php");
            }
        }

        // 3. Gửi cho từng Thành viên Hội đồng
        foreach ($members as $m) {
            if (!empty($m['email'])) {
                $body_member = "
                    <h2>Mời họp Hội đồng Bảo vệ</h2>
                    <p>Kính thưa Thầy/Cô <b>{$m['full_name']}</b>,</p>
                    <p>Thầy/Cô đã được phân công tham gia Hội đồng bảo vệ cho sinh viên <b>{$info['student_name']}</b> với vai trò: <b>{$m['council_role']}</b>.</p>
                    <div class='info-card'>
                        <p>📙 <b>Đề tài:</b> {$info['topic_title']}</p>
                        <p>📅 <b>Thời gian:</b> $formatted_date</p>
                        <p>📍 <b>Địa điểm:</b> $location</p>
                    </div>
                    <p>Trân trọng kính mời Thầy/Cô tham dự đúng giờ.</p>
                    <a href='" . BASE_URL . "/lecturer/dashboard.php' class='btn-primary'>Xem Lịch trình</a>
                ";
                MailService::send($m['email'], $subject, $body_member);

                // Thông báo hệ thống cho thành viên hội đồng
                $council_lecturer = fetchOne("SELECT id FROM users WHERE email = ?", [$m['email']]);
                if ($council_lecturer) {
                    sendNotification($council_lecturer['id'], "Bạn có lịch hội đồng bảo vệ mới vào $formatted_date", "lecturer/dashboard.php");
                }
            }
        }
        
        return true;
    }
}
