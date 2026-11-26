<?php
require_once __DIR__ . '/../config/db.php';

function syncAllUsersFromERP($pdo) {
    // 1. TỰ ĐỘNG NHẬN DIỆN URL DỰ ÁN (Không cần gõ tay localhost nữa)
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST']; // Tự động lấy localhost hoặc localhost:8080
    
    // Tìm thư mục gốc của dự án dựa trên request hiện tại (cắt bỏ phần /admin/...)
    $request_uri = $_SERVER['REQUEST_URI'];
    $base_path = explode('/admin/', $request_uri)[0]; 
    
    // Tối ưu hóa tải trọng lớn (5,000+ sinh viên)
    set_time_limit(300);
    ini_set('memory_limit', '256M');
    
    // Ghép thành URL hoàn chỉnh gọi đến file mock API
    $api_url = $protocol . "://" . $host . $base_path . "/api_mock/erp_api.php?type=all";

    // 2. CẤU HÌNH CURL MẠNH MẼ
    require_once __DIR__ . '/../config/env.php'; // Đảm bảo đã load env
    $sslVerify = env('SSL_VERIFY', true) == 'true' || env('SSL_VERIFY', true) === true;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $sslVerify); 
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $sslVerify ? 2 : 0);
    
    // Một số máy tính yêu cầu phải có User-Agent để không bị chặn
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'); 
    
    $response = curl_exec($ch);
    
    // 3. BẮT LỖI CURL CHI TIẾT
    if(curl_errno($ch)){
        $error_msg = curl_error($ch);
        curl_close($ch);
        return ['status' => false, 'message' => "Lỗi cURL: $error_msg <br>Đang cố gọi URL: <b>$api_url</b>"];
    }

    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // 4. KIỂM TRA MÃ HTTP TRẢ VỀ
    if ($http_code != 200 || !$response) {
        return ['status' => false, 'message' => "Máy chủ API báo lỗi (HTTP $http_code). <br>URL đã gọi: <b>$api_url</b>"];
    }

    $result = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['status' => false, 'message' => 'Dữ liệu trả về không phải chuẩn JSON. Có thể file API đang bị lỗi cú pháp PHP.'];
    }

    if (!isset($result['status']) || $result['status'] !== 'success') {
        return ['status' => false, 'message' => 'API trả về trạng thái thất bại.'];
    }

    // --- TIẾN HÀNH ĐỒNG BỘ VÀO DATABASE ---
    $count_sv = 0;
    $count_gv = 0;
    $default_password = password_hash('123456', PASSWORD_DEFAULT);

    $pdo->beginTransaction();
    try {
        // Đồng bộ Sinh viên
        $sql_student = "INSERT INTO users (username, full_name, email, role, department, gpa, credits_accumulated, total_credits_required, password) 
                        VALUES (?, ?, ?, 'student', ?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE 
                        full_name = VALUES(full_name), email = VALUES(email), department = VALUES(department), 
                        gpa = VALUES(gpa), credits_accumulated = VALUES(credits_accumulated), total_credits_required = VALUES(total_credits_required)";
        $stmt_student = $pdo->prepare($sql_student);

        if (isset($result['data']['students'])) {
            foreach ($result['data']['students'] as $sv) {
                $stmt_student->execute([
                    $sv['username'], $sv['full_name'], $sv['email'], $sv['department'], 
                    $sv['gpa'], $sv['credits'], $sv['total_credits'], $default_password
                ]);
                $count_sv++;
            }
        }

        // Đồng bộ Giảng viên
        $sql_lecturer = "INSERT INTO users (username, full_name, email, role, department, password) 
                         VALUES (?, ?, ?, 'lecturer', ?, ?)
                         ON DUPLICATE KEY UPDATE 
                         full_name = VALUES(full_name), email = VALUES(email), department = VALUES(department)";
        $stmt_lecturer = $pdo->prepare($sql_lecturer);

        if (isset($result['data']['lecturers'])) {
            foreach ($result['data']['lecturers'] as $gv) {
                $stmt_lecturer->execute([
                    $gv['username'], $gv['full_name'], $gv['email'], $gv['department'], $default_password
                ]);
                $count_gv++;
            }
        }

        $pdo->commit();
        return ['status' => true, 'message' => "Đã đồng bộ thành công $count_sv Sinh viên và $count_gv Giảng viên."];

    } catch (Exception $e) {
        $pdo->rollBack();
        return ['status' => false, 'message' => 'Lỗi lưu Database: ' . $e->getMessage()];
    }
}
?>
