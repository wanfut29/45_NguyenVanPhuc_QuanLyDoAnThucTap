<?php
require_once '../includes/auth.php';
require_once '../services/NotificationService.php';
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function notificationReply(int $status, array $body): never {
    http_response_code($status); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit;
}
if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) notificationReply(401, ['success'=>false,'code'=>'AUTH_REQUIRED']);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET','POST'], true)) { header('Allow: GET, POST'); notificationReply(405,['success'=>false,'code'=>'METHOD_NOT_ALLOWED']); }
$input = $method === 'POST' ? $_POST : $_GET;
$action = $input['action'] ?? 'list';
if (!is_string($action) || !in_array($action,['list','mark_read','mark_all_read','delete'],true)) notificationReply(422,['success'=>false,'code'=>'INVALID_ACTION']);
if (($action === 'list' && $method !== 'GET') || ($action !== 'list' && $method !== 'POST')) {
    header('Allow: '.($action === 'list' ? 'GET' : 'POST')); notificationReply(405,['success'=>false,'code'=>'METHOD_NOT_ALLOWED']);
}
$user_id = currentUser();
try {
    if ($action === 'list') {
        $filter = $input['tab'] ?? 'unread';
        if (!is_string($filter) || !in_array($filter,['unread','all'],true)) notificationReply(422,['success'=>false,'code'=>'INVALID_FILTER']);
        $unreadCount = (int)(fetchOne('SELECT COUNT(*) as c FROM notifications WHERE user_id = ? AND is_read = 0', [$user_id])['c'] ?? 0);
        $totalCount = (int)(fetchOne('SELECT COUNT(*) as c FROM notifications WHERE user_id = ?', [$user_id])['c'] ?? 0);
        $notifications = $filter === 'all' ? NotificationService::getAll($user_id) : NotificationService::getUnread($user_id);
        notificationReply(200,[
            'success' => true,
            'count' => $unreadCount,
            'unread_count' => $unreadCount,
            'total_count' => $totalCount,
            'notifications' => $notifications,
            'csrf_token' => CsrfManager::generateToken()
        ]);
    }
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!is_string($token) || !CsrfManager::validateToken($token)) notificationReply(403,['success'=>false,'code'=>'CSRF_INVALID']);
    if ($action === 'mark_all_read') {
        $affected = NotificationService::markAllAsRead($user_id);
        notificationReply(200,['success'=>true,'affected'=>(int)$affected]);
    }
    $rawId = $_POST['id'] ?? null;
    $id = is_string($rawId) ? filter_var($rawId,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) : false;
    if ($id === false) notificationReply(422,['success'=>false,'code'=>'INVALID_ID']);
    if (!fetchOne('SELECT id FROM notifications WHERE id = ? AND user_id = ?',[$id,$user_id])) notificationReply(404,['success'=>false,'code'=>'NOT_FOUND']);
    $affected = $action === 'delete' ? NotificationService::delete($id,$user_id) : NotificationService::markRead($id,$user_id);
    if ($action === 'delete' && !$affected) notificationReply(404,['success'=>false,'code'=>'NOT_FOUND']);
    notificationReply(200,['success'=>true,'affected'=>(int)$affected]);
} catch (Throwable $error) {
    error_log('Notification operation failed: '.get_class($error));
    notificationReply(500,['success'=>false,'code'=>'NOTIFICATION_UNAVAILABLE','message'=>'Không thể xử lý thông báo. Vui lòng thử lại.']);
}
