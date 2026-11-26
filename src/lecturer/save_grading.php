<?php
declare(strict_types=1);
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/auth.php';
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
try {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $reg_id = filter_var($_POST['reg_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    if (isset($_POST['course_project_grade']) && $reg_id > 0 && EvaluationBridge::isCourseProjectRegistration($reg_id)) {
        $actor = (int)currentUser();
        if ($actor <= 0) {
            http_response_code(401);
            echo '{"ok":false,"code":"AUTH_REQUIRED"}';
            exit;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            echo '{"ok":false,"code":"METHOD_NOT_ALLOWED"}';
            exit;
        }
        if (!is_string($token) || !CsrfManager::validateToken($token)) {
            http_response_code(403);
            echo '{"ok":false,"code":"CSRF_INVALID"}';
            exit;
        }
        $role = currentRole() ?? '';
        $cpRes = EvaluationBridge::saveCourseProjectGrade($actor, $role !== '' ? [$role] : [], $reg_id, $_POST);
        if ($cpRes->isSuccess()) {
            http_response_code(200);
            echo json_encode([
                'ok' => true,
                'code' => 'COURSE_PROJECT_GRADE_SAVED',
                'data' => $cpRes->getData(),
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } else {
            $errCode = $cpRes->getErrorCode() ?? 'VALIDATION_ERROR';
            $http = match ($errCode) {
                'AUTH_FORBIDDEN', 'OBJECT_SCOPE_DENIED', 'EXAMINER_SCORE_FORBIDDEN', 'SUPERVISOR_OR_FINALIZE_FORBIDDEN' => 403,
                'ALREADY_FINALIZED' => 409,
                default => 422,
            };
            http_response_code($http);
            echo json_encode([
                'ok' => false,
                'code' => $errCode,
                'message' => $cpRes->getMessage(),
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        exit;
    }
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $isUnifiedRequest = isset($_POST['binding'])
        || isset($_POST['request_key'])
        || isset($_POST['record_version'])
        || in_array($action, ['save_draft', 'rebind_draft', 'submit_score', 'compute', 'publish', 'unlock'], true);

    if ($isUnifiedRequest || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $action === '') {
        $result = EvaluationBridge::unifiedGradingController()->save(
            (int)currentUser(),
            $_SERVER['REQUEST_METHOD'] ?? '',
            is_string($token) && CsrfManager::validateToken($token),
            $_POST
        );
        http_response_code($result['http']);
        unset($result['http']);
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    $actor = (int)currentUser();
    if ($actor <= 0) {
        http_response_code(401);
        echo '{"ok":false,"status":"error","code":"AUTH_REQUIRED","message":"Yêu cầu đăng nhập."}';
        exit;
    }
    if (!is_string($token) || !CsrfManager::validateToken($token)) {
        http_response_code(403);
        echo '{"ok":false,"status":"error","code":"CSRF_INVALID","message":"Token CSRF không hợp lệ."}';
        exit;
    }
    if ($reg_id <= 0) {
        http_response_code(422);
        echo '{"ok":false,"status":"error","code":"INVALID_REQUEST","message":"Mã đăng ký không hợp lệ."}';
        exit;
    }

    $role = currentRole() ?? '';
    $roles = $role !== '' ? [$role] : [];

    if ($action === 'complete_project') {
        $res = EvaluationBridge::completeProjectEvaluation($reg_id, $actor, $roles);
        if ($res->isSuccess()) {
            $data = $res->getData();
            http_response_code(200);
            echo json_encode([
                'ok' => true,
                'status' => 'success',
                'code' => 'PROJECT_COMPLETED',
                'data' => $data,
                'message' => (string)($data['message'] ?? 'Đã xét hoàn tất đề tài.'),
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } else {
            $msg = $res->getError();
            http_response_code(str_contains($msg, 'không có quyền') ? 403 : 422);
            echo json_encode([
                'ok' => false,
                'status' => 'error',
                'code' => 'COMPLETION_DENIED',
                'message' => $msg,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        exit;
    }

    $payload = $_POST;
    foreach (['declaration', 'tp2_review_confirmed', 'quorum_confirmed', 'faculty_approval_confirmed'] as $boolKey) {
        if (isset($payload[$boolKey])) {
            $payload[$boolKey] = !empty($payload[$boolKey]);
        }
    }
    if (empty($payload['evaluation_at']) && !empty($payload['evaluation_date']) && is_string($payload['evaluation_date'])) {
        $parsedTs = strtotime($payload['evaluation_date']);
        if ($parsedTs !== false) {
            $payload['evaluation_at'] = $parsedTs;
        }
    }

    $res = EvaluationBridge::assessmentAction($reg_id, $actor, $roles, $action, $payload);
    if ($res->isSuccess()) {
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'status' => 'success',
            'code' => 'ASSESSMENT_SAVED',
            'data' => $res->getData(),
            'message' => 'Đã lưu hồ sơ đánh giá thành công.',
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } else {
        $msg = $res->getError();
        http_response_code(str_contains($msg, 'Không có quyền') ? 403 : 422);
        echo json_encode([
            'ok' => false,
            'status' => 'error',
            'code' => 'ASSESSMENT_DENIED',
            'message' => $msg,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
} catch (\Throwable $e) {
    // Do not expose SQL, comments, identifiers or exception messages.
    http_response_code(503); echo '{"ok":false,"code":"GRADING_UNAVAILABLE"}';
}
