<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
use SmartThesis\Modules\Topics\Presentation\TopicBridge;
use SmartThesis\Modules\Identity\Domain\UserManagementPolicy;
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) { http_response_code(401); echo json_encode(['error'=>'AUTH_REQUIRED']); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { header('Allow: GET'); http_response_code(405); echo json_encode(['error'=>'METHOD_NOT_ALLOWED']); exit; }
$query = $_GET['q'] ?? '';
if (!is_string($query) || !mb_check_encoding($query,'UTF-8') || mb_strlen($query)>256) { http_response_code(422); echo json_encode(['error'=>'INVALID_QUERY']); exit; }
$query = trim($query);
if (mb_strlen($query)<2) { echo json_encode(['results'=>[]]); exit; }
$role = currentRole();
$results = [];
try {
    // The same approved/open/not-deleted projection used by topic browsing.
    $canBrowseTopics = in_array($role,['student','lecturer','admin','secretary','it_admin','dean'],true);
    $projection = $canBrowseTopics ? TopicBridge::searchOpenTopics(1,5,null,$query) : ['items'=>[]];
    $folder = in_array($role,['student','lecturer'],true) ? $role : 'admin';
    foreach ($projection['items'] as $topic) {
        $t = $topic->toArray();
        $results[] = ['id'=>(int)$t['id'],'title'=>$t['title'],'subtitle'=>mb_substr(strip_tags($t['description'] ?? ''),0,60),'type'=>'topic','url'=>BASE_URL.'/'.$folder.'/topics.php'];
    }
    $policy = new UserManagementPolicy();
    if (hasPermission('USER_MANAGE') && $policy->canManage((string)$role)) {
        $users = [];
        $seenUserIds = [];
        // Use indexed username prefix search first to avoid full-table scan for code/username queries
        if (!preg_match('/\s/', $query)) {
            $byUsername = fetchAll(
                'SELECT id,full_name,username,role FROM users WHERE username LIKE ? AND is_deleted=0 AND deleted_at IS NULL LIMIT 20',
                [$query . '%']
            );
            foreach ($byUsername as $u) {
                $uid = (int)$u['id'];
                $seenUserIds[$uid] = true;
                $users[] = $u;
            }
        }
        if (count($users) < 20) {
            $byName = fetchAll(
                'SELECT id,full_name,username,role FROM users WHERE full_name LIKE ? AND is_deleted=0 AND deleted_at IS NULL LIMIT 20',
                ['%' . $query . '%']
            );
            foreach ($byName as $u) {
                $uid = (int)$u['id'];
                if (!isset($seenUserIds[$uid])) {
                    $seenUserIds[$uid] = true;
                    $users[] = $u;
                }
            }
        }
        $shown = 0;
        foreach ($users as $u) {
            if (!$policy->canManageTarget((string)$role,$u['role'])) continue;
            $results[] = ['id'=>(int)$u['id'],'title'=>$u['full_name'],'subtitle'=>strtoupper($u['role']).' • '.$u['username'],'type'=>'user','url'=>BASE_URL.'/admin/users.php?id='.(int)$u['id'],'avatar_char'=>mb_substr($u['full_name'],0,1)];
            if (++$shown === 5) break;
        }
    }
    // No persisted announcement audience contract exists here; do not broaden access.
    $unavailable = ['announcement'=>'VISIBILITY_SCOPE_UNAVAILABLE'];
    if (!$canBrowseTopics) $unavailable['topic']='ACTOR_ROUTE_SCOPE_UNAVAILABLE';
    echo json_encode(['results'=>$results,'unavailable_types'=>$unavailable],JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    error_log('Global search unavailable: '.get_class($error));
    http_response_code(503); echo json_encode(['error'=>'SEARCH_UNAVAILABLE','results'=>[]]);
}
