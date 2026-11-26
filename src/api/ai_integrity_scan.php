<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');
if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'error' => 'UNAUTHORIZED']));
}
if (!hasRole(['dean', 'secretary', 'admin', 'it_admin', 'student'])) {
    http_response_code(403);
    exit(json_encode(['success' => false, 'error' => 'FORBIDDEN']));
}
checkRoles(['dean','secretary','admin','it_admin','student']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405); exit(json_encode(['success'=>false,'error'=>'POST required']));
}
if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    http_response_code(403); exit(json_encode(['success'=>false,'error'=>'Invalid CSRF token']));
}
require_once __DIR__ . '/../services/AiExternalProcessingPolicy.php';
if (AiExternalProcessingPolicy::decision('outline_embedding') !== AiExternalProcessingPolicy::PROCESSING_ALLOWED) {
    http_response_code(403);
    exit(json_encode(['success' => false, 'error' => 'EXTERNAL_PROCESSING_NOT_AUTHORIZED']));
}
$regId = (int)($_POST['id'] ?? 0);
$result = \SmartThesis\Modules\Submission\Presentation\SubmissionBridge::rescanOutline(
    $regId, currentUser(), (array)($_SESSION['roles'] ?? [$_SESSION['role'] ?? 'guest'])
);
if ($result->isFailure()) {
    $errorMessage = (string)$result->getMessage();
    $errorCode = (string)($result->getErrorCode() ?? '');
    $isForbidden = str_contains($errorMessage, 'Không có quyền')
        || in_array($errorCode, ['FORBIDDEN', 'OBJECT_SCOPE_DENIED'], true);
    http_response_code($isForbidden ? 403 : 422);
    exit(json_encode([
        'success' => false,
        'authority' => 'ADVISORY',
        'mode' => 'OUTLINE_INTEGRITY_STATE',
        'error' => $errorMessage
    ]));
}
$regState = $regId > 0 ? fetchOne(
    'SELECT outline_status, plagiarism_status, outline_content_hash FROM registrations WHERE id = ?',
    [$regId]
) : null;
echo json_encode([
    'success' => true,
    'authority' => 'ADVISORY',
    'mode' => 'OUTLINE_INTEGRITY_STATE',
    'outline_state' => $regState,
    'data' => $result->getData()
]);
