<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

require_once '../../includes/auth.php';
require_once '../../config/db.php';
require_once '../../services/AuditService.php';

use SmartThesis\Modules\Academic\Presentation\AcademicBridge;
use SmartThesis\Modules\Identity\Presentation\IdentityBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

function courseApiRespond(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function courseApiParseBool(mixed $value, bool $default): bool
{
    if (is_bool($value)) {
        return $value;
    }
    if (is_int($value) || is_float($value)) {
        return ((int)$value) !== 0;
    }
    if (is_string($value)) {
        $norm = strtolower(trim($value));
        if ($norm === '') {
            return $default;
        }
        if (in_array($norm, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($norm, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }
    }
    return $default;
}

function courseApiNormalizeCoursePayload(array $input, bool $isUpdate): array
{
    $prereqRaw = $input['prerequisite_course_id'] ?? null;
    $prereqId = ($prereqRaw !== null && $prereqRaw !== '' && (int)$prereqRaw > 0) ? (int)$prereqRaw : null;

    $gradingMode = strtoupper(trim((string)($input['default_grading_mode'] ?? 'SUPERVISOR_ONLY')));
    $minTeam = max(1, (int)($input['default_min_team_size'] ?? 1));
    $maxTeam = max($minTeam, (int)($input['default_max_team_size'] ?? 4));

    $payload = [
        'course_code' => strtoupper(trim((string)($input['course_code'] ?? ''))),
        'course_name' => trim((string)($input['course_name'] ?? '')),
        'department' => isset($input['department']) ? trim((string)$input['department']) : null,
        'credits' => (int)($input['credits'] ?? 3),
        'sequence_order' => max(1, (int)($input['sequence_order'] ?? 1)),
        'prerequisite_course_id' => $prereqId,
        'default_grading_mode' => $gradingMode,
        'default_min_team_size' => $minTeam,
        'default_max_team_size' => $maxTeam,
        'description' => isset($input['description']) ? trim((string)$input['description']) : null,
        'is_active' => array_key_exists('is_active', $input)
            ? courseApiParseBool($input['is_active'], true)
            : ($isUpdate ? true : true),
    ];

    if ($payload['department'] === '') {
        $payload['department'] = null;
    }
    if ($payload['description'] === '') {
        $payload['description'] = null;
    }

    return $payload;
}

function courseApiNormalizeSectionPayload(array $input, bool $isUpdate): array
{
    $gradingMode = strtoupper(trim((string)($input['grading_mode'] ?? 'SUPERVISOR_ONLY')));
    $examinerRaw = $input['examiner_id'] ?? null;
    $examinerId = ($examinerRaw !== null && $examinerRaw !== '' && (int)$examinerRaw > 0) ? (int)$examinerRaw : null;

    if ($gradingMode === 'SUPERVISOR_ONLY') {
        $examinerId = null;
        $supWeight = 1.00;
        $examWeight = 0.00;
    } else {
        $supWeight = isset($input['supervisor_weight']) && $input['supervisor_weight'] !== ''
            ? round((float)$input['supervisor_weight'], 2)
            : 0.60;
        $examWeight = isset($input['examiner_weight']) && $input['examiner_weight'] !== ''
            ? round((float)$input['examiner_weight'], 2)
            : round(1.00 - $supWeight, 2);
    }

    $payload = [
        'section_code' => strtoupper(trim((string)($input['section_code'] ?? ''))),
        'lecturer_id' => (int)($input['lecturer_id'] ?? 0),
        'examiner_id' => $examinerId,
        'grading_mode' => $gradingMode,
        'supervisor_weight' => $supWeight,
        'examiner_weight' => $examWeight,
        'min_team_size' => max(1, (int)($input['min_team_size'] ?? 1)),
        'max_team_size' => max(1, (int)($input['max_team_size'] ?? 4)),
        'max_students' => max(1, (int)($input['max_students'] ?? 60)),
        'max_groups' => max(1, (int)($input['max_groups'] ?? 20)),
        'require_outline' => courseApiParseBool($input['require_outline'] ?? false, false),
        'allow_lineage_inheritance' => courseApiParseBool($input['allow_lineage_inheritance'] ?? true, true),
        'status' => strtolower(trim((string)($input['status'] ?? 'open'))),
    ];

    if (!$isUpdate) {
        $payload['course_id'] = (int)($input['course_id'] ?? 0);
        $payload['round_id'] = (int)($input['round_id'] ?? 0);
    }

    $openAt = trim((string)($input['enroll_open_at'] ?? ''));
    $closeAt = trim((string)($input['enroll_close_at'] ?? ''));
    if ($openAt !== '') {
        $payload['enroll_open_at'] = $openAt;
    }
    if ($closeAt !== '') {
        $payload['enroll_close_at'] = $closeAt;
    }

    return $payload;
}

/** @return int[] */
function courseApiParseIds(mixed $raw): array
{
    if (is_array($raw)) {
        $items = $raw;
    } elseif (is_string($raw) && trim($raw) !== '') {
        $items = preg_split('/[\s,;]+/', trim($raw)) ?: [];
    } else {
        $items = [];
    }

    $ids = [];
    foreach ($items as $item) {
        $id = (int)$item;
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
    return array_values($ids);
}

/** @return string[] */
function courseApiParseCodes(mixed $raw): array
{
    if (is_array($raw)) {
        $items = $raw;
    } elseif (is_string($raw) && trim($raw) !== '') {
        $items = preg_split('/[\s,;]+/', trim($raw)) ?: [];
    } else {
        $items = [];
    }

    $codes = [];
    foreach ($items as $item) {
        $clean = strtoupper(trim((string)$item));
        if ($clean !== '') {
            $codes[$clean] = $clean;
        }
    }
    return array_values($codes);
}

if (!IdentityBridge::verifyActiveSession()) {
    courseApiRespond(401, [
        'success' => false,
        'code' => 'AUTH_REQUIRED',
        'message' => 'Vui lòng đăng nhập để thực hiện thao tác.',
    ]);
}

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'GET') {
    if (!hasRole(['admin', 'secretary', 'dean', 'it_admin'])) {
        courseApiRespond(403, [
            'success' => false,
            'code' => 'AUTH_FORBIDDEN',
            'message' => 'Bạn không có quyền xem dữ liệu lớp học phần.',
        ]);
    }
    checkRoles(['admin', 'secretary', 'dean', 'it_admin']);

    $action = trim((string)($_GET['action'] ?? 'list_enrollments'));
    if ($action !== 'list_enrollments') {
        courseApiRespond(422, [
            'success' => false,
            'code' => 'UNSUPPORTED_ACTION',
            'message' => 'Tác vụ GET không được hỗ trợ.',
        ]);
    }

    $sectionId = (int)($_GET['section_id'] ?? 0);
    if ($sectionId <= 0) {
        courseApiRespond(422, [
            'success' => false,
            'code' => 'INVALID_SECTION_ID',
            'message' => 'Mã lớp học phần không hợp lệ.',
        ]);
    }

    $section = AcademicBridge::getSectionContext($sectionId);
    if ($section === null) {
        courseApiRespond(404, [
            'success' => false,
            'code' => 'SECTION_NOT_FOUND',
            'message' => 'Không tìm thấy lớp học phần.',
        ]);
    }

    $enrollments = AcademicBridge::listSectionEnrollments($sectionId);
    courseApiRespond(200, [
        'success' => true,
        'section' => $section,
        'enrollments' => $enrollments,
    ]);
}

if ($method !== 'POST') {
    header('Allow: GET, POST');
    courseApiRespond(405, [
        'success' => false,
        'code' => 'METHOD_NOT_ALLOWED',
        'message' => 'Phương thức không hợp lệ. Chỉ hỗ trợ GET và POST.',
    ]);
}

// POST Authorization -> CSRF -> AcademicBridge Mutation
if (!hasRole(['admin', 'secretary', 'dean'])) {
    courseApiRespond(403, [
        'success' => false,
        'code' => 'AUTH_FORBIDDEN',
        'message' => 'Bạn không có quyền quản trị học phần hoặc ghi danh sinh viên.',
    ]);
}
checkRoles(['admin', 'secretary', 'dean']);

$rawInput = file_get_contents('php://input');
$jsonBody = (is_string($rawInput) && $rawInput !== '') ? json_decode($rawInput, true) : null;
$payload = $_POST !== [] ? $_POST : (is_array($jsonBody) ? $jsonBody : []);

$csrfToken = $_POST['csrf_token']
    ?? $_SERVER['HTTP_X_CSRF_TOKEN']
    ?? ($payload['csrf_token'] ?? null);

if (!is_string($csrfToken) || !CsrfManager::validateToken($csrfToken)) {
    courseApiRespond(403, [
        'success' => false,
        'code' => 'CSRF_INVALID',
        'message' => 'Lỗi bảo mật: Token CSRF không hợp lệ hoặc đã hết hạn.',
    ]);
}

$actorId = (int)currentUser();
$action = trim((string)($payload['action'] ?? ''));

try {
    if ($action === 'create_course') {
        $coursePayload = courseApiNormalizeCoursePayload($payload, false);
        $res = AcademicBridge::createCourse($actorId, $coursePayload);
        if (!$res->isSuccess()) {
            courseApiRespond(422, [
                'success' => false,
                'code' => 'COURSE_CREATE_FAILED',
                'message' => $res->getMessage() ?: 'Không thể tạo học phần.',
            ]);
        }

        $data = (array)($res->getData() ?? []);
        $courseId = (int)($data['id'] ?? 0);
        AuditService::log('CREATE_COURSE', 'courses', $courseId, null, $data['course'] ?? $coursePayload, $actorId);

        courseApiRespond(200, [
            'success' => true,
            'message' => 'Đã khởi tạo học phần đồ án thành công.',
            'data' => $data,
        ]);
    }

    if ($action === 'update_course') {
        $courseId = (int)($payload['course_id'] ?? ($payload['id'] ?? 0));
        if ($courseId <= 0) {
            courseApiRespond(422, [
                'success' => false,
                'code' => 'INVALID_COURSE_ID',
                'message' => 'Mã định danh học phần không hợp lệ.',
            ]);
        }

        $oldCourse = null;
        foreach (AcademicBridge::listCourses(false) as $cRow) {
            if ((int)($cRow['id'] ?? 0) === $courseId) {
                $oldCourse = $cRow;
                break;
            }
        }

        $coursePayload = courseApiNormalizeCoursePayload($payload, true);
        $res = AcademicBridge::updateCourse($courseId, $coursePayload);
        if (!$res->isSuccess()) {
            courseApiRespond(422, [
                'success' => false,
                'code' => 'COURSE_UPDATE_FAILED',
                'message' => $res->getMessage() ?: 'Không thể cập nhật học phần.',
            ]);
        }

        $data = (array)($res->getData() ?? []);
        AuditService::log('UPDATE_COURSE', 'courses', $courseId, $oldCourse, $data['course'] ?? $coursePayload, $actorId);

        courseApiRespond(200, [
            'success' => true,
            'message' => 'Đã cập nhật thông tin học phần thành công.',
            'data' => $data,
        ]);
    }

    if ($action === 'create_section') {
        $sectionPayload = courseApiNormalizeSectionPayload($payload, false);
        $res = AcademicBridge::createCourseSection($actorId, $sectionPayload);
        if (!$res->isSuccess()) {
            courseApiRespond(422, [
                'success' => false,
                'code' => 'SECTION_CREATE_FAILED',
                'message' => $res->getMessage() ?: 'Không thể mở lớp học phần.',
            ]);
        }

        $data = (array)($res->getData() ?? []);
        $sectionId = (int)($data['id'] ?? 0);
        AuditService::log('CREATE_COURSE_SECTION', 'course_sections', $sectionId, null, $data['section'] ?? $sectionPayload, $actorId);

        courseApiRespond(200, [
            'success' => true,
            'message' => 'Đã mở lớp học phần mới thành công.',
            'data' => $data,
        ]);
    }

    if ($action === 'update_section') {
        $sectionId = (int)($payload['section_id'] ?? ($payload['id'] ?? 0));
        if ($sectionId <= 0) {
            courseApiRespond(422, [
                'success' => false,
                'code' => 'INVALID_SECTION_ID',
                'message' => 'Mã lớp học phần không hợp lệ.',
            ]);
        }

        $oldSection = AcademicBridge::getSectionContext($sectionId);
        $sectionPayload = courseApiNormalizeSectionPayload($payload, true);
        $res = AcademicBridge::updateCourseSection($sectionId, $sectionPayload);
        if (!$res->isSuccess()) {
            courseApiRespond(422, [
                'success' => false,
                'code' => 'SECTION_UPDATE_FAILED',
                'message' => $res->getMessage() ?: 'Không thể cập nhật lớp học phần.',
            ]);
        }

        $data = (array)($res->getData() ?? []);
        AuditService::log('UPDATE_COURSE_SECTION', 'course_sections', $sectionId, $oldSection, $data['section'] ?? $sectionPayload, $actorId);

        courseApiRespond(200, [
            'success' => true,
            'message' => 'Đã cập nhật cấu hình lớp học phần thành công.',
            'data' => $data,
        ]);
    }

    if ($action === 'enroll_students') {
        $sectionId = (int)($payload['section_id'] ?? 0);
        if ($sectionId <= 0) {
            courseApiRespond(422, [
                'success' => false,
                'code' => 'INVALID_SECTION_ID',
                'message' => 'Vui lòng chọn lớp học phần cần ghi danh.',
            ]);
        }

        $enforcePrerequisite = courseApiParseBool($payload['enforce_prerequisite'] ?? true, true);
        $studentIds = courseApiParseIds($payload['student_ids'] ?? []);
        $studentCodes = courseApiParseCodes($payload['student_codes'] ?? []);

        $resolvedIdMap = [];
        foreach ($studentIds as $sid) {
            $resolvedIdMap[$sid] = $sid;
        }

        $unresolvedCodes = [];
        if ($studentCodes !== []) {
            $placeholders = implode(',', array_fill(0, count($studentCodes), '?'));
            $matchedRows = fetchAll(
                "SELECT id, UPPER(username) AS code_upper
                 FROM users
                 WHERE role = 'student' AND deleted_at IS NULL AND UPPER(username) IN ({$placeholders})",
                $studentCodes
            );
            $matchedByCode = [];
            foreach ($matchedRows as $mRow) {
                $codeKey = (string)($mRow['code_upper'] ?? '');
                $uid = (int)($mRow['id'] ?? 0);
                if ($codeKey !== '' && $uid > 0) {
                    $matchedByCode[$codeKey] = $uid;
                    $resolvedIdMap[$uid] = $uid;
                }
            }
            foreach ($studentCodes as $code) {
                if (!isset($matchedByCode[$code])) {
                    $unresolvedCodes[] = $code;
                }
            }
        }

        $finalStudentIds = array_values($resolvedIdMap);
        if ($finalStudentIds === []) {
            $msg = $unresolvedCodes !== []
                ? 'Không tìm thấy sinh viên đang hoạt động cho MSSV: ' . implode(', ', $unresolvedCodes)
                : 'Vui lòng chọn sinh viên hoặc nhập ít nhất một MSSV hợp lệ.';
            courseApiRespond(422, [
                'success' => false,
                'code' => 'NO_VALID_STUDENTS',
                'message' => $msg,
                'unresolved_codes' => $unresolvedCodes,
            ]);
        }

        $res = AcademicBridge::enrollStudentsInSection($actorId, $sectionId, $finalStudentIds, $enforcePrerequisite);
        if (!$res->isSuccess()) {
            courseApiRespond(422, [
                'success' => false,
                'code' => 'ENROLLMENT_FAILED',
                'message' => $res->getMessage() ?: 'Không thể ghi danh sinh viên vào lớp học phần.',
                'unresolved_codes' => $unresolvedCodes,
            ]);
        }

        $data = (array)($res->getData() ?? []);
        $enrolledIds = array_values(array_map('intval', (array)($data['enrolled'] ?? [])));
        $skippedMap = (array)($data['skipped'] ?? []);

        $reasonLabels = [
            'CHUA_HOAN_THANH_TIEN_QUYET' => 'Chưa hoàn thành học phần tiên quyết',
            'ALREADY_ENROLLED' => 'Đã ghi danh trong lớp',
            'SECTION_FULL' => 'Lớp đã đủ sĩ số tối đa',
            'NOT_ACTIVE_STUDENT' => 'Tài khoản sinh viên không hợp lệ/đã khóa',
        ];

        $lookupIds = array_values(array_unique(array_merge($enrolledIds, array_map('intval', array_keys($skippedMap)))));
        $studentInfoMap = [];
        if ($lookupIds !== []) {
            $ph = implode(',', array_fill(0, count($lookupIds), '?'));
            $uRows = fetchAll("SELECT id, username, full_name FROM users WHERE id IN ({$ph})", $lookupIds);
            foreach ($uRows as $uRow) {
                $studentInfoMap[(int)$uRow['id']] = [
                    'student_code' => (string)($uRow['username'] ?? ''),
                    'full_name' => (string)($uRow['full_name'] ?? ''),
                ];
            }
        }

        $skippedDetails = [];
        foreach ($skippedMap as $sid => $reasonCode) {
            $sidInt = (int)$sid;
            $codeStr = (string)$reasonCode;
            $info = $studentInfoMap[$sidInt] ?? ['student_code' => '#' . $sidInt, 'full_name' => ''];
            $skippedDetails[] = [
                'student_id' => $sidInt,
                'student_code' => $info['student_code'],
                'full_name' => $info['full_name'],
                'reason_code' => $codeStr,
                'reason_label' => $reasonLabels[$codeStr] ?? $codeStr,
            ];
        }

        AuditService::log(
            'ENROLL_SECTION_STUDENTS',
            'course_sections',
            $sectionId,
            null,
            [
                'enrolled' => $enrolledIds,
                'skipped' => $skippedMap,
                'unresolved_codes' => $unresolvedCodes,
                'enforce_prerequisite' => $enforcePrerequisite,
            ],
            $actorId
        );

        $enrollments = AcademicBridge::listSectionEnrollments($sectionId);
        $sectionCtx = AcademicBridge::getSectionContext($sectionId);

        $summaryParts = ['Đã ghi danh thành công ' . count($enrolledIds) . ' sinh viên.'];
        if ($skippedDetails !== []) {
            $summaryParts[] = 'Bỏ qua ' . count($skippedDetails) . ' sinh viên.';
        }
        if ($unresolvedCodes !== []) {
            $summaryParts[] = 'Không tìm thấy ' . count($unresolvedCodes) . ' MSSV.';
        }

        courseApiRespond(200, [
            'success' => true,
            'message' => implode(' ', $summaryParts),
            'data' => [
                'section_id' => $sectionId,
                'enrolled' => $enrolledIds,
                'enrolled_count' => count($enrolledIds),
                'skipped_count' => count($skippedDetails),
                'skipped_details' => $skippedDetails,
                'unresolved_codes' => $unresolvedCodes,
                'section' => $sectionCtx,
                'enrollments' => $enrollments,
            ],
        ]);
    }

    courseApiRespond(422, [
        'success' => false,
        'code' => 'UNSUPPORTED_ACTION',
        'message' => 'Tác vụ không hợp lệ.',
    ]);
} catch (Throwable $e) {
    error_log('[Admin Course Sections API Error] ' . $e->getMessage());
    courseApiRespond(500, [
        'success' => false,
        'code' => 'INTERNAL_ERROR',
        'message' => 'Hệ thống quản trị lớp học phần tạm thời gián đoạn. Vui lòng thử lại.',
    ]);
}
