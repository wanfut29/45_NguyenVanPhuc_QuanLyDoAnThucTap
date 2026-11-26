<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/InternshipTransitionService.php';
require_once '../services/NotificationService.php';
require_once '../services/AuditService.php';

checkRole(['lecturer', 'admin']);

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$lid = currentUser();

$safeRedirectTarget = static function (): string {
    $ref = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));
    if ($ref === '') {
        return 'students.php';
    }
    $parsed = parse_url($ref);
    if (!is_array($parsed) || !empty($parsed['scheme']) || !empty($parsed['host'])) {
        $hostMatch = isset($parsed['host'], $_SERVER['HTTP_HOST']) && strcasecmp((string)$parsed['host'], (string)$_SERVER['HTTP_HOST']) === 0;
        if (!$hostMatch) {
            return 'students.php';
        }
    }
    $path = (string)($parsed['path'] ?? 'students.php');
    if (str_contains($path, '..') || !str_ends_with($path, '.php')) {
        return 'students.php';
    }
    $query = !empty($parsed['query']) ? ('?' . $parsed['query']) : '';
    return $path . $query;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_id'])) {
    if (!CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        setFlash('danger', 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.');
        redirect($safeRedirectTarget());
    }
    try {
        $student_id = (int)$_POST['student_id'];
        $reason = trim($_POST['reason'] ?? 'Vi phạm quy chế thực tập / Tự ý bỏ việc.');
        
        // Kiểm tra xem sinh viên này có thuộc quyền hướng dẫn của lecturer này không (Nếu không phải Admin)
        if ($_SESSION['role'] !== 'admin') {
            $check = fetchOne("
                SELECT r.id FROM registrations r
                JOIN topics t ON t.id = r.topic_id
                WHERE r.student_id = ? AND r.lecturer_id = ? AND r.section_id IS NULL
                  AND r.status IN ('approved', 'in_progress') AND t.type = 'internship'
                UNION
                SELECT i.id FROM enterprise_internships i
                JOIN topic_applications ta ON i.application_id = ta.id
                WHERE i.student_id = ? AND ta.lecturer_id = ? AND ta.status = 'accepted'
                  AND i.status IN ('approved', 'ongoing')
            ", [$student_id, $lid, $student_id, $lid]);
            
            if (!$check) {
                throw new Exception("Bạn không có quyền can thiệp vào hồ sơ sinh viên này.");
            }
        }
        
        $transitionService = new InternshipTransitionService($conn);
        $transitionService->suspendStudent($student_id, (int)$lid);
        
        // Ghi Audit Log
        AuditService::log('MANUAL_SUSPEND', 'users', $student_id, $lid, [
            'reason' => $reason,
            'actor_role' => $_SESSION['role']
        ]);
        
        // Gửi thông báo cho Sinh viên
        NotificationService::push($student_id, '🛑 QUYẾT ĐỊNH ĐÌNH CHỈ', "Bạn đã bị đình chỉ thực tập bởi Giảng viên/Hệ thống. Lý do: $reason. Điểm học phần của bạn là 0.0.", "profile.php", 'error');
        
        setFlash('success', 'Đã đình chỉ thực tập sinh viên thành công và gán điểm 0.0.');
        
    } catch (Exception $e) {
        setFlash('danger', $e->getMessage());
    }
}

redirect($safeRedirectTarget());
