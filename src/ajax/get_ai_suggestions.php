<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../services/StudentTopicIntelligence.php';
require_once '../shared/Infrastructure/Security/RateLimiter.php';
checkRole('student');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed.'], JSON_UNESCAPED_UNICODE);
    exit;
}
try {
    $query=is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
    $mode=is_string($_GET['mode'] ?? null) ? $_GET['mode'] : 'HYBRID';
    $result=(new StudentTopicIntelligence($conn))->recommend($query,3,$mode);
    if (!empty($result['provenance']['rate_limit_exceeded'])) {
        http_response_code(429);
        echo json_encode(['status' => 'error', 'message' => 'Bạn đã gửi quá nhiều yêu cầu gợi ý.', 'provenance' => $result['provenance']], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $unavailable=($result['provenance']['actual_mode'] ?? '')==='UNAVAILABLE';
    if ($unavailable) { http_response_code(503); }
    echo json_encode(['status'=>$unavailable ? 'unavailable' : 'success','source'=>'AI03_PRODUCT',
        'data'=>$result['data'],'provenance'=>$result['provenance']],JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(400); echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
} catch (DomainException $e) {
    http_response_code(403); echo json_encode(['status'=>'error','message'=>'RESOURCE_ACCESS_DENIED']);
} catch (Throwable $e) {
    http_response_code(503); echo json_encode(['status'=>'unavailable','message'=>'SEMANTIC_UNAVAILABLE']);
}
