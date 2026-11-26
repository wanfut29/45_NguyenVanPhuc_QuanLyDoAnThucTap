<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$user_id = (int)currentUser();
$role = (string)(currentRole() ?? '');
if (!in_array($role, ['admin', 'it_admin', 'secretary', 'dean', 'lecturer'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

try {
    $data = [
        'success' => true,
        'role' => $role,
        'stats' => [],
        'lists' => []
    ];

    if ($role === 'secretary' || $role === 'admin' || $role === 'it_admin' || $role === 'dean') {
        // Fetch Academic Stats for Secretary, Admin OR Dean
        if ($role === 'secretary' || $role === 'admin' || $role === 'dean') {
            $data['stats'] = fetchOne("
                SELECT 
                    (SELECT COUNT(*) FROM users WHERE role = 'student' AND is_deleted = 0 AND is_active = 1) as count_student,
                    (SELECT COUNT(*) FROM users WHERE role = 'lecturer' AND is_deleted = 0 AND is_active = 1) as count_lecturer,
                    (SELECT COUNT(*) FROM topics WHERE is_deleted = 0) as count_topic,
                    (SELECT COUNT(*) FROM topics WHERE approval_status = 'pending' AND source = 'student' AND deleted_at IS NULL) + 
                    (SELECT COUNT(*) FROM registrations WHERE status = 'pending') as count_pending,
                    (SELECT COUNT(*) FROM defenses WHERE defense_date >= CURDATE()) as count_defense
            ");

            $data['lists']['activities'] = fetchAll("
                SELECT 'reg' as type, r.registration_date as time, s.full_name as user, t.title as content
                FROM registrations r JOIN users s ON r.student_id = s.id JOIN topics t ON r.topic_id = t.id
                UNION
                SELECT 'sub' as type, sub.submitted_at as time, s.full_name as user, sub.file_name as content
                FROM submissions sub JOIN registrations r ON sub.registration_id = r.id JOIN users s ON r.student_id = s.id
                ORDER BY time DESC LIMIT 8
            ");
        }

        // Fetch IT Stats for Admin OR IT Admin
        if ($role === 'admin' || $role === 'it_admin') {
            $it_stats = fetchOne("
                SELECT 
                    (SELECT COUNT(*) FROM audit_logs) as count_logs,
                    (SELECT COUNT(*) FROM audit_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as count_logs_24h,
                    (SELECT COUNT(*) FROM users WHERE is_deleted = 0) as count_users
            ");
            
            // If admin, merge into existing stats
            if ($role === 'admin') {
                $data['stats'] = array_merge($data['stats'], $it_stats);
            } else {
                $data['stats'] = $it_stats;
            }

            $data['lists']['audit_logs'] = fetchAll("
                SELECT a.*, u.username as actor_name, u.role as actor_role
                FROM audit_logs a
                LEFT JOIN users u ON a.user_id = u.id
                ORDER BY a.created_at DESC LIMIT 10
            ");
        }
    } else if ($role === 'lecturer') {
        require_once '../includes/lecturer_dashboard_data.php';
        $dashboard = lecturerDashboardData($user_id);
        $data['stats'] = $dashboard['stats'];
        $data['lists'] = $dashboard['lists'];
    }

    echo json_encode($data);
} catch (Throwable $e) {
    error_log("[Dashboard Data Error] " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống khi tải dữ liệu bảng điều khiển.']);
}
