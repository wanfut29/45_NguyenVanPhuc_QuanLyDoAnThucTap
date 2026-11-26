<?php
/**
 * init_editor.php
 * API xác định vai trò người dùng và đề xuất biểu mẫu tự động nạp.
 */

require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$allowedRoles = ['lecturer', 'admin', 'dean', 'secretary'];
$user_role = currentRole();
$lid = (int)(currentUser() ?? 0);
$reg_id = isset($_GET['reg_id']) ? (int)$_GET['reg_id'] : 0;

if ($lid <= 0 || !$user_role) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::hasRole($allowedRoles)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Forbidden.']);
    exit;
}

$response = [
    'status' => 'success',
    'role' => $user_role,
    'auto_load_id' => 0
];

if ($user_role === 'lecturer' && $reg_id > 0) {
    // Lấy loại đề tài để chọn đúng mẫu phản biện
    $reg = fetchOne("SELECT t.type FROM registrations r JOIN topics t ON r.topic_id = t.id WHERE r.id = ?", [$reg_id]);
    $project_type = $reg['type'] ?? 'thesis';
    $is_intern = (stripos($project_type, 'internship') !== false || stripos($project_type, 'thuc_tap') !== false);

    // 1. Kiểm tra GVHD
    $stmt = $conn->prepare("SELECT id FROM registrations WHERE id = ? AND lecturer_id = ?");
    $stmt->execute([$reg_id, $lid]);
    if ($stmt->fetch()) {
        $response['auto_load_id'] = 2; // BM 2.2
        $response['context'] = 'Nhận xét CBHD';
    } else {
        // 2. Kiểm tra vai trò trong Hội đồng
        $stmtC = $conn->prepare("
            SELECT dcm.council_role 
            FROM defense_council_members dcm
            JOIN defenses d ON dcm.defense_id = d.id
            WHERE d.registration_id = ? AND dcm.lecturer_id = ?
        ");
        $stmtC->execute([$reg_id, $lid]);
        $council = $stmtC->fetch();

        if ($council) {
            $role_str = $council['council_role'];
            if (mb_stripos($role_str, 'thư ký') !== false || mb_stripos($role_str, 'secretary') !== false) {
                $response['auto_load_id'] = 9; // BM 2.5 Biên bản thư ký
                $response['context'] = 'Biên bản Thư ký';
            } elseif (mb_stripos($role_str, 'phản biện') !== false || mb_stripos($role_str, 'reviewer') !== false) {
                $response['auto_load_id'] = $is_intern ? 4 : 3; // BM 2.3b (Thực tập) hoặc BM 2.3a (Đồ án)
                $response['context'] = 'Nhận xét Phản biện';
            } elseif (mb_stripos($role_str, 'trưởng') !== false || mb_stripos($role_str, 'chủ tịch') !== false || mb_stripos($role_str, 'ủy viên') !== false || mb_stripos($role_str, 'thành viên') !== false) {
                $response['auto_load_id'] = 5; // BM 2.4 Phiếu đánh giá
                $response['context'] = 'Phiếu đánh giá';
            } else {
                // Mặc định nạp mẫu đánh giá cá nhân nếu không khớp các tên gọi trên
                $response['auto_load_id'] = 5;
                $response['context'] = 'Phiếu đánh giá mặc định';
            }
        }
    }
}

echo json_encode($response);
