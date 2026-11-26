<?php
declare(strict_types=1);

require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/config/db.php';

use SmartThesis\Modules\Academic\Presentation\AcademicDocumentBridge as Bridge;
use SmartThesis\Modules\Academic\Presentation\AcademicDocumentRenderer as Renderer;
use SmartThesis\Modules\Academic\Domain\AcademicDocumentTemplateCatalog as Catalog;
use SmartThesis\Modules\Academic\Domain\AcademicDocumentPolicy as Policy;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;

if (!getenv('ACADEMIC_DOCUMENT_SIGNING_KEYRING')) {
    foreach (['/twin-storage/academic_keyring.json', '/var/lib/smart-thesis/academic_keyring.json'] as $candidateKeyring) {
        if (file_exists($candidateKeyring)) {
            putenv('ACADEMIC_DOCUMENT_SIGNING_KEYRING=' . $candidateKeyring);
            $_ENV['ACADEMIC_DOCUMENT_SIGNING_KEYRING'] = $candidateKeyring;
            break;
        }
    }
}

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: SAMEORIGIN');

$json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$actor = (int)(currentUser() ?? 0);
$user_role = (string)(currentRole() ?? '');
$error = null;
$doc = null;
$rows = [];
$scope = [];
$context = null;
$result = null;
$method = $_SERVER['REQUEST_METHOD'];

function positive(mixed $value): int {
    if (!is_scalar($value) || !preg_match('/^[1-9][0-9]*$/D', (string)$value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
        throw new InvalidArgumentException('INVALID_REFERENCE');
    }
    return (int)$value;
}

function textInput(array $input, string $key, string $default = ''): string {
    $v = $input[$key] ?? $default;
    if (!is_string($v)) {
        throw new InvalidArgumentException('INVALID_FIELD');
    }
    return $v;
}

// Danh sách các tùy chọn hồ sơ khả dụng cho actor (được điền thông minh khi scope rỗng)
$available_registrations = [];
$available_rounds = [];

try {
    if (!$actor) {
        throw new DomainException('AUTH_REQUIRED');
    }
    if (!in_array($method, ['GET', 'POST'], true)) {
        http_response_code(405);
        throw new LogicException('METHOD_NOT_ALLOWED');
    }

    $input = $method === 'POST' ? $_POST : $_GET;
    $action = textInput($input, 'action', $method === 'POST' ? 'create' : 'list');

    if ($method === 'GET' && !in_array($action, ['list', 'view', 'pdf', 'proof'], true)) {
        http_response_code(405);
        throw new LogicException('METHOD_NOT_ALLOWED');
    }
    if ($method === 'POST' && !CsrfManager::validateToken(textInput($input, 'csrf_token'))) {
        throw new DomainException('CSRF_INVALID');
    }

    $allowed = ['action', 'id', 'registration_id', 'round_id', 'template', 'revision', 'fields', 'request_id', 'csrf_token', 'slot'];
    if (array_diff(array_keys($input), $allowed)) {
        throw new InvalidArgumentException('UNKNOWN_FIELD');
    }

    $workflow = Bridge::workflow();
    $scope = [];

    if (isset($input['id'])) {
        $id = positive($input['id']);
        $doc = $workflow->view($actor, $id);
        $scope = $doc['payload']['scope'];
    } else {
        foreach (['registration_id', 'round_id'] as $key) {
            if (isset($input[$key]) && $input[$key] !== '') {
                $scope[$key] = positive($input[$key]);
            }
        }
    }

    // Tự động tìm nạp danh sách hồ sơ / đợt mà người dùng hiện tại có thẩm quyền
    $identity = fetchOne("SELECT role, department FROM users WHERE id = ?
        AND is_active = 1 AND account_status IN ('active', 'graduated') AND deleted_at IS NULL AND is_deleted = 0", [$actor]);
    if (!$identity) {
        throw new DomainException('AUTH_REQUIRED');
    }
    $user_role = (string)($identity['role'] ?? $user_role);
    if ($user_role === 'student') {
        $available_registrations = fetchAll("
            SELECT r.id, r.status, t.title as topic_title, t.type as track, l.full_name as supervisor_name,
                   (SELECT dc.council_name FROM defenses d JOIN defense_councils dc ON dc.id = d.council_id WHERE d.registration_id = r.id AND d.deleted_at IS NULL AND d.status <> 'cancelled' ORDER BY d.id DESC LIMIT 1) as council_name,
                   (COALESCE(dcnt.cnt_base, 0) + IF(r.grading_status = 'finalized', COALESCE(dcnt.cnt_bm25_signed, 0), 0)) as doc_count
            FROM registrations r
            JOIN topics t ON r.topic_id = t.id
            JOIN users l ON r.lecturer_id = l.id
            LEFT JOIN (
                SELECT CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.scope.registration_id')) AS UNSIGNED) AS reg_id,
                       SUM(
                           JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.template.code')) IN ('BM17', 'BM18', 'BM32')
                           OR (JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.template.code')) = 'BM11'
                               AND JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.status')) = 'SIGNED_APP_DOCUMENT')
                           OR CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.created_by')) AS UNSIGNED) = ?
                       ) AS cnt_base,
                       SUM(
                           JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.template.code')) = 'BM25'
                           AND JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.status')) = 'SIGNED_APP_DOCUMENT'
                           AND CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.created_by')) AS UNSIGNED) <> ?
                           AND JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.template.code')) NOT IN ('BM17', 'BM18', 'BM32', 'BM11')
                       ) AS cnt_bm25_signed
                FROM documents doc
                WHERE JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.schema')) = 'smart-thesis-academic-document/v1'
                GROUP BY reg_id
                HAVING reg_id > 0
            ) dcnt ON dcnt.reg_id = r.id
            WHERE r.student_id = ? AND t.deleted_at IS NULL
            ORDER BY ((COALESCE(dcnt.cnt_base, 0) + IF(r.grading_status = 'finalized', COALESCE(dcnt.cnt_bm25_signed, 0), 0)) > 0) DESC,
                     (EXISTS (SELECT 1 FROM defenses d WHERE d.registration_id = r.id AND d.council_id IS NOT NULL AND d.deleted_at IS NULL AND d.status <> 'cancelled')) DESC,
                     (t.type IN ('thesis', 'internship')) DESC,
                     r.id DESC
        ", [$actor, $actor, $actor]);
        if (empty($scope) && !empty($available_registrations) && $method === 'GET') {
            $scope = ['registration_id' => (int)$available_registrations[0]['id']];
        }
    } elseif ($user_role === 'lecturer') {
        $available_registrations = fetchAll("
            WITH doc_agg AS (
                SELECT
                    CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.scope.registration_id')) AS UNSIGNED) AS reg_id,
                    SUM(
                        JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.template.code')) IN ('BM18', 'BM22', 'BM32')
                        OR CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.created_by')) AS UNSIGNED) = ?
                    ) AS cbhd_cnt,
                    SUM(
                        CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.created_by')) AS UNSIGNED) = ?
                        OR JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.template.code')) IN ('BM23A', 'BM23B', 'BM24')
                    ) AS pb_cnt,
                    SUM(
                        CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.created_by')) AS UNSIGNED) = ?
                        OR JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.template.code')) IN ('BM24', 'BM25')
                    ) AS cttk_cnt,
                    SUM(
                        CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.created_by')) AS UNSIGNED) = ?
                    ) AS own_cnt
                FROM documents doc
                WHERE JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.schema')) = 'smart-thesis-academic-document/v1'
                GROUP BY reg_id
                HAVING reg_id > 0
            )
            SELECT * FROM (
                SELECT r.id, r.status, u.full_name as student_name, u.username as student_code, t.title as topic_title, t.type as track, 'CBHD' as role_label,
                       (SELECT dc.council_name FROM defenses d JOIN defense_councils dc ON dc.id = d.council_id WHERE d.registration_id = r.id AND d.deleted_at IS NULL AND d.status <> 'cancelled' ORDER BY d.id DESC LIMIT 1) as council_name,
                       COALESCE(da.cbhd_cnt, 0) as doc_count
                FROM registrations r
                JOIN users u ON r.student_id = u.id
                JOIN topics t ON r.topic_id = t.id
                LEFT JOIN doc_agg da ON da.reg_id = r.id
                WHERE r.lecturer_id = ? AND r.status IN ('approved', 'in_progress', 'completed') AND t.deleted_at IS NULL AND u.is_deleted = 0 AND u.deleted_at IS NULL
                UNION
                SELECT r.id, r.status, u.full_name as student_name, u.username as student_code, t.title as topic_title, t.type as track, CONCAT('HĐ: ', m.council_role) as role_label,
                       (SELECT dc.council_name FROM defenses d2 JOIN defense_councils dc ON dc.id = d2.council_id WHERE d2.registration_id = r.id AND d2.deleted_at IS NULL AND d2.status <> 'cancelled' ORDER BY d2.id DESC LIMIT 1) as council_name,
                       CASE
                           WHEN m.council_role = 'Phản biện' THEN COALESCE(da.pb_cnt, 0)
                           WHEN m.council_role IN ('Chủ tịch', 'Thư ký') THEN COALESCE(da.cttk_cnt, 0)
                           ELSE COALESCE(da.own_cnt, 0)
                       END as doc_count
                FROM registrations r
                JOIN users u ON r.student_id = u.id
                JOIN topics t ON r.topic_id = t.id
                JOIN defenses d ON d.registration_id = r.id
                JOIN defense_council_members m ON m.defense_id = d.id
                LEFT JOIN doc_agg da ON da.reg_id = r.id
                WHERE m.lecturer_id = ? AND d.deleted_at IS NULL AND d.status <> 'cancelled' AND t.deleted_at IS NULL AND u.is_deleted = 0 AND u.deleted_at IS NULL
            ) AS lec_regs
            ORDER BY (doc_count > 0) DESC, (council_name IS NOT NULL) DESC, (track IN ('thesis', 'internship')) DESC, id DESC
        ", [$actor, $actor, $actor, $actor, $actor, $actor]);
        if (empty($scope) && !empty($available_registrations) && $method === 'GET') {
            $scope = ['registration_id' => (int)$available_registrations[0]['id']];
        }
    } elseif (in_array($user_role, ['admin', 'dean', 'secretary'], true)) {
        $dept = $identity['department'];
        if ($user_role !== 'admin' && (!is_string($dept) || trim($dept) === '')) {
            throw new DomainException('OBJECT_SCOPE_DENIED');
        }
        $available_rounds = fetchAll("
            SELECT rr.id, rr.semester, rr.academic_year, rr.status,
                   COALESCE(dcnt.cnt, 0) as doc_count
            FROM registration_rounds rr
            LEFT JOIN (
                SELECT CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.scope.round_id')) AS UNSIGNED) AS rnd_id,
                       COUNT(*) AS cnt
                FROM documents doc
                WHERE JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.schema')) = 'smart-thesis-academic-document/v1'
                GROUP BY rnd_id
                HAVING rnd_id > 0
            ) dcnt ON dcnt.rnd_id = rr.id
            ORDER BY (COALESCE(dcnt.cnt, 0) > 0) DESC, rr.id DESC
            LIMIT 10
        ");
        $regSql = "
            SELECT r.id, r.status, u.full_name as student_name, u.username as student_code, u.department, t.title as topic_title, t.type as track, l.full_name as supervisor_name,
                   (SELECT dc.council_name FROM defenses d JOIN defense_councils dc ON dc.id = d.council_id WHERE d.registration_id = r.id AND d.deleted_at IS NULL AND d.status <> 'cancelled' ORDER BY d.id DESC LIMIT 1) as council_name,
                   COALESCE(dcnt.cnt, 0) as doc_count
            FROM registrations r
            JOIN users u ON r.student_id = u.id
            JOIN topics t ON r.topic_id = t.id
            JOIN users l ON r.lecturer_id = l.id
            LEFT JOIN (
                SELECT CAST(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.payload.scope.registration_id')) AS UNSIGNED) AS reg_id,
                       COUNT(*) AS cnt
                FROM documents doc
                WHERE JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(doc.content), doc.content, '{}'), '$.schema')) = 'smart-thesis-academic-document/v1'
                GROUP BY reg_id
                HAVING reg_id > 0
            ) dcnt ON dcnt.reg_id = r.id
            WHERE t.deleted_at IS NULL AND u.is_deleted = 0 AND u.deleted_at IS NULL
        ";
        $args = [];
        if ($user_role !== 'admin') {
            $regSql .= " AND TRIM(u.department) = TRIM(?)";
            $args[] = $dept;
        }
        $regSql .= " ORDER BY (COALESCE(dcnt.cnt, 0) > 0) DESC, (EXISTS (SELECT 1 FROM defenses d WHERE d.registration_id = r.id AND d.council_id IS NOT NULL AND d.deleted_at IS NULL AND d.status <> 'cancelled')) DESC, (r.status IN ('completed', 'in_progress', 'approved')) DESC, r.id ASC LIMIT 60";
        $available_registrations = fetchAll($regSql, $args);
        if (empty($scope) && $method === 'GET') {
            if (!empty($available_registrations)) {
                $scope = ['registration_id' => (int)$available_registrations[0]['id']];
            } elseif (!empty($available_rounds)) {
                $scope = ['round_id' => (int)$available_rounds[0]['id']];
            }
        }
    } elseif ($user_role === 'enterprise') {
        $available_registrations = Bridge::enterpriseScopeOptions($actor);
        if (!$scope && $available_registrations && $method === 'GET') {
            $scope = ['registration_id' => (int)$available_registrations[0]['id']];
        }
    }

    if ($scope) {
        $context = $workflow->context($actor, $scope);
    }

    if ($method === 'POST') {
        $request = textInput($input, 'request_id');
        $fields = $input['fields'] ?? [];
        if (!is_array($fields)) {
            throw new InvalidArgumentException('INVALID_FIELD');
        }
        $doc = match($action) {
            'create' => $workflow->create($actor, textInput($input, 'template'), $scope, $fields, $request),
            'edit'   => $workflow->edit($actor, positive($input['id'] ?? null), positive($input['revision'] ?? null), $fields, $request),
            'sign'   => $workflow->sign($actor, positive($input['id'] ?? null), positive($input['revision'] ?? null), textInput($input, 'slot'), $request),
            'revise' => $workflow->revise($actor, positive($input['id'] ?? null), $request),
            default  => throw new InvalidArgumentException('UNKNOWN_ACTION')
        };

        if (!$json) {
            header('Location: '.BASE_URL.'/academic-documents.php?action=view&id='.$doc['id'], true, 303);
            exit;
        }
    }

    if (in_array($action, ['pdf', 'proof'], true)) {
        if (!$doc) {
            throw new InvalidArgumentException('INVALID_REFERENCE');
        }
        if ($action === 'pdf') {
            $bytes = $workflow->download($actor, $doc['id']);
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="academic_document_'.$doc['id'].'.pdf"');
            echo $bytes;
        } else {
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="document_proof_'.$doc['id'].'.json"');
            echo json_encode($workflow->proof($actor, $doc['id']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    if ($context) {
        $rows = $workflow->listing($actor, $scope);
    }

    if ($json) {
        $result = $doc;
        unset($result['frozen']['pdf_base64'], $result['requests']);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'         => true,
            'document'   => $result,
            'documents'  => $rows,
            'templates'  => Catalog::all(),
            'csrf_token' => CsrfManager::generateToken()
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        exit;
    }
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    $error = $e->getMessage();
} catch (DomainException $e) {
    $error = $e->getMessage();
    http_response_code($error === 'AUTH_REQUIRED' ? 401 : (str_contains($error, 'CONFLICT') || str_contains($error, 'REPLAY') || str_contains($error, 'IMMUTABLE') ? 409 : 403));
} catch (LogicException $e) {
    $error = $e->getMessage();
    if (http_response_code() < 400) {
        http_response_code(422);
    }
} catch (Throwable $e) {
    error_log('DOC-FORMS: '.$e->getMessage());
    http_response_code(503);
    $error = 'DOCUMENT_SERVICE_UNAVAILABLE';
}

if ($error !== null && in_array(http_response_code(), [401, 403], true)) {
    $available_registrations = [];
    $available_rounds = [];
}

if ($json) {
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'code' => $error]);
    exit;
}

if ($error === 'AUTH_REQUIRED') {
    require_once __DIR__ . '/includes/error_page.php';
    render_error_page(
        401,
        'Yêu cầu đăng nhập',
        'Phiên làm việc đã hết hạn hoặc bạn chưa đăng nhập. Vui lòng đăng nhập để truy cập Văn bản học thuật.',
        defined('LOGIN_PAGE') ? LOGIN_PAGE : (BASE_URL . '/login.php')
    );
}

$defaultTemplateCode = is_string($_GET['template'] ?? null) ? $_GET['template'] : 'BM17';
$template = Catalog::all()[$defaultTemplateCode] ?? Catalog::get('BM17');
if ($doc) {
    $template = $doc['payload']['template'];
}
$scope = $scope ?? [];
$base = BASE_URL.'/academic-documents.php';

// Helper tạo hidden inputs cho bảo mật CSRF và request_id
$hidden = function(string $action) use ($doc, $scope) {
    echo CsrfManager::getFieldHtml();
    echo '<input type="hidden" name="action" value="'.htmlspecialchars($action, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'">';
    echo '<input type="hidden" name="request_id" value="'.bin2hex(random_bytes(16)).'">';
    if ($doc) {
        echo '<input type="hidden" name="id" value="'.(int)$doc['id'].'">';
        echo '<input type="hidden" name="revision" value="'.(int)$doc['revision'].'">';
    } else {
        foreach ($scope as $k => $v) {
            echo '<input type="hidden" name="'.htmlspecialchars((string)$k, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" value="'.(int)$v.'">';
        }
    }
};

$statusBadges = [
    'DRAFT'               => ['label' => 'Bản nháp', 'class' => 'bg-amber-50 text-amber-700 border border-amber-200', 'icon' => 'edit_note'],
    'PARTIALLY_SIGNED'    => ['label' => 'Đang ký', 'class' => 'bg-blue-50 text-blue-700 border border-blue-200', 'icon' => 'draw'],
    'SIGNED_APP_DOCUMENT' => ['label' => 'Đã ký hoàn tất', 'class' => 'bg-emerald-50 text-emerald-700 border border-emerald-200', 'icon' => 'verified'],
];

$slotLabels = [
    'student'    => 'Sinh viên',
    'supervisor' => 'Cán bộ hướng dẫn',
    'examiner'   => 'Cán bộ phản biện',
    'chair'      => 'Trưởng ban chấm',
    'secretary'  => 'Thư ký ban chấm',
    'assessor'   => 'Thành viên ban chấm',
    'enterprise' => 'Đại diện doanh nghiệp',
    'delegated'  => 'Người được phân công / ủy quyền',
];

// --- COMPUTE COMPACT METRICS ---
$docStats = [
    'total'            => count($rows),
    'signed'           => 0,
    'partially_signed' => 0,
    'draft'            => 0,
    'catalog_count'    => count(Catalog::all())
];
foreach ($rows as $r) {
    $st = $r['app_status'] ?? '';
    if ($st === 'SIGNED_APP_DOCUMENT') {
        $docStats['signed']++;
    } elseif ($st === 'PARTIALLY_SIGNED') {
        $docStats['partially_signed']++;
    } elseif ($st === 'DRAFT') {
        $docStats['draft']++;
    }
}
$signedPct = $docStats['total'] > 0 ? min(100, (int)round(($docStats['signed'] / $docStats['total']) * 100)) : 0;

// Catalog category counts
$catalogCategories = [
    'all' => count(Catalog::all()),
    'bm1' => 0,
    'bm2' => 0,
    'bm3' => 0,
];
foreach (Catalog::all() as $code => $tpl) {
    if (str_starts_with($code, 'BM1')) $catalogCategories['bm1']++;
    elseif (str_starts_with($code, 'BM2')) $catalogCategories['bm2']++;
    elseif (str_starts_with($code, 'BM3')) $catalogCategories['bm3']++;
}

$page_title = 'Văn bản học thuật - Smart-Thesis';
$isStudentShell = ($user_role === 'student');
if ($isStudentShell):
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<?php include __DIR__ . '/includes/student_header.php'; ?>
</head>
<body class="st-compact-scope bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 font-body antialiased min-h-screen flex flex-col">
<?php include __DIR__ . '/includes/student_navbar.php'; ?>
<main id="mainContent" tabindex="-1" class="flex-1 w-full max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-28 lg:pb-12">
<?php else:
include __DIR__.'/includes/header.php';
include __DIR__.'/includes/sidebar.php';
endif;
?>

<style>
.doc-table-link:hover .doc-table-title { color: #1d4ed8; }
html.dark .doc-table-link:hover .doc-table-title { color: #60a5fa; }
.doc-mono-stamp { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-variant-numeric: tabular-nums; }
</style>

<div class="space-y-6 pb-20 <?= $isStudentShell ? 'px-0 py-2' : 'px-4 sm:px-6 lg:px-10 py-4' ?> font-sans min-w-0 max-w-full">

    <!-- ===================================================================== -->
    <!-- 1. INSTITUTIONAL HEADER                                               -->
    <!-- ===================================================================== -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
        <div>
            <div class="flex items-center gap-2 mb-2 flex-wrap">
                <span class="text-xs font-medium text-blue-700 dark:text-blue-400">Học vụ số · Biểu mẫu và ký số Ed25519</span>
                <span class="doc-mono-stamp text-xs px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-medium border border-slate-200 dark:border-slate-700">
                    QĐ 339 CTUT
                </span>
                <span class="doc-mono-stamp text-xs px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-medium border border-emerald-200">
                    RFC 8785 JCS
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-slate-100 tracking-tight font-headline">
                Văn bản học thuật
            </h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 text-sm max-w-2xl leading-relaxed">
                Hồ sơ biểu mẫu điện tử, soạn thảo và lưu vết chữ ký mật mã Ed25519 cho đợt đào tạo và hồ sơ sinh viên.
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <?php if ($doc): ?>
                <a href="<?= htmlspecialchars($base.'?action=pdf&id='.$doc['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-xs font-semibold transition-colors no-underline">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">picture_as_pdf</span>
                    <span>Xuất PDF</span>
                </a>
                <a href="<?= htmlspecialchars($base.'?action=proof&id='.$doc['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold transition-colors no-underline">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">fingerprint</span>
                    <span>Bằng chứng JSON</span>
                </a>
                <a href="<?= htmlspecialchars($base.(!empty($scope['registration_id']) ? '?registration_id='.$scope['registration_id'] : (!empty($scope['round_id']) ? '?round_id='.$scope['round_id'] : '')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold transition-colors no-underline">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_back</span>
                    <span>Quay lại</span>
                </a>
            <?php else: ?>
                <a href="<?= htmlspecialchars($base.(!empty($scope['registration_id']) ? '?registration_id='.$scope['registration_id'] : (!empty($scope['round_id']) ? '?round_id='.$scope['round_id'] : '')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold transition-colors no-underline">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">sync</span>
                    <span>Làm mới</span>
                </a>
                <?php if (!empty($user_role) && in_array($user_role, ['admin', 'dean', 'secretary'], true)): ?>
                    <a href="<?= BASE_URL ?>/admin/academic-credentials.php" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-xs font-semibold transition-colors no-underline">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">verified</span>
                        <span>Cấp chứng nhận</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Error Banner (if any) -->
    <?php if ($error): ?>
        <?php
            $errorCode = (string)$error;
            $errorMessagesVi = [
                'AUTH_REQUIRED' => 'Phiên đăng nhập không hợp lệ hoặc đã hết hạn.',
                'OBJECT_SCOPE_DENIED' => 'Bạn không có thẩm quyền truy cập hồ sơ hoặc đợt xét duyệt này.',
                'VERSION_CONFLICT' => 'Tài liệu đã có phiên bản chỉnh sửa mới hơn từ người dùng khác. Vui lòng tải lại trang để nạp dữ liệu cập nhật.',
                'CSRF_INVALID' => 'Phiên làm việc (CSRF) không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang và thử lại.',
                'INVALID_REFERENCE' => 'Tham chiếu hồ sơ, đợt hoặc văn bản không hợp lệ.',
                'INVALID_FIELD' => 'Dữ liệu trường nhập không đúng định dạng.',
                'UNKNOWN_FIELD' => 'Yêu cầu chứa tham số không hợp lệ.',
                'UNKNOWN_ACTION' => 'Thao tác được yêu cầu không hợp lệ.',
                'METHOD_NOT_ALLOWED' => 'Phương thức HTTP không được hỗ trợ cho thao tác này.',
                'COUNCIL_SOURCE_UNAVAILABLE' => 'Chưa có nguồn quyết định Hội đồng cấp khoa cho biểu mẫu này.',
                'DOCUMENT_INCOMPLETE' => 'Văn bản chưa điền đầy đủ các trường thông tin bắt buộc.',
                'ACTOR_DENIED' => 'Vai trò hiện tại không có quyền thực hiện thao tác này trên biểu mẫu.',
                'TEMPLATE_TRACK_DENIED' => 'Biểu mẫu không áp dụng cho loại đề tài của hồ sơ này.',
                'TEMPLATE_SCOPE_MISMATCH' => 'Biểu mẫu không khớp với phạm vi (hồ sơ cá nhân / đợt xét duyệt) đang chọn.',
                'SIGNER_ASSIGNMENT_DENIED' => 'Bạn chưa được phân công vào vị trí ký xác nhận này.',
                'SIGNER_SLOT_DENIED' => 'Vị trí ký xác nhận không hợp lệ hoặc không thuộc thẩm quyền của bạn.',
                'SLOT_ALREADY_SIGNED' => 'Vị trí ký này đã được ký xác nhận trước đó.',
                'SOURCE_CHANGED_REQUIRE_REVISION' => 'Dữ liệu nguồn của hồ sơ đã thay đổi sau khi tạo bản nháp. Vui lòng tạo bản nháp mới (phiên bản tiếp theo) để đồng bộ dữ liệu trước khi ký.',
                'SIGNED_DOCUMENT_IMMUTABLE' => 'Văn bản đã có chữ ký số nên được đóng băng và không thể chỉnh sửa trực tiếp. Vui lòng lập phiên bản mới nếu cần điều chỉnh.',
                'DOCUMENT_OWNER_REQUIRED' => 'Chỉ người khởi tạo bản nháp hoặc cán bộ được ủy quyền mới có quyền chỉnh sửa.',
                'REQUEST_REPLAY_MISMATCH' => 'Mã yêu cầu trùng lặp với nội dung khác. Vui lòng tải lại trang và thực hiện lại.',
                'SCOPE_TOO_LARGE' => 'Số lượng hồ sơ trong đợt vượt quá ngưỡng cho phép của một biểu mẫu.',
                'ENTERPRISE_DOCUMENT_SCOPE_UNAVAILABLE' => 'Chức năng văn bản phạm vi doanh nghiệp chưa khả dụng trên lược đồ thực tập hiện tại.',
                'DOCUMENT_SERVICE_UNAVAILABLE' => 'Dịch vụ xử lý văn bản học thuật hiện chưa sẵn sàng.',
                'SIGNATURE_INVALID' => 'Không thể xác minh chữ ký số Ed25519 của văn bản bằng kho khóa hiện hành. Vui lòng liên hệ quản trị viên để đồng bộ khóa xác minh.',
                'SIGNING_KEY_UNAVAILABLE' => 'Khóa ký số Ed25519 hiện chưa sẵn sàng. Vui lòng liên hệ quản trị viên để đồng bộ khóa.',
                'SIGNING_KEY_SCOPE_DENIED' => 'Không được phép sử dụng khóa ký số Ed25519 cho vai trò hoặc phạm vi hiện tại.',
                'AMBIGUOUS_ASSIGNMENT' => 'Phân công hội đồng của hồ sơ đang bị trùng lặp. Vui lòng liên hệ giáo vụ khoa kiểm tra lại.',
                'ASSIGNMENT_CONFLICT' => 'Phân công cán bộ hướng dẫn và phản biện đang xung đột. Vui lòng liên hệ giáo vụ khoa kiểm tra lại.',
            ];
            $errorMessageVi = $errorMessagesVi[$errorCode] ?? 'Đã xảy ra lỗi khi xử lý yêu cầu văn bản học thuật. Vui lòng kiểm tra lại dữ liệu và thử lại.';
        ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 flex items-start gap-3" role="alert" data-error-code="<?= htmlspecialchars($errorCode, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <span class="material-symbols-outlined text-rose-600 text-xl shrink-0 mt-0.5" aria-hidden="true">error</span>
            <div class="text-xs">
                <strong class="font-semibold text-rose-950">Thông báo từ hệ thống:</strong>
                <p class="mt-1 text-rose-700"><?= htmlspecialchars($errorMessageVi, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- ===================================================================== -->
    <!-- 2. STAT SUMMARY ROW (4 EQUAL-PADDING 12PX CARDS)                      -->
    <!-- ===================================================================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

        <!-- CARD 1: FOCAL SIGNING COMPLETION -->
        <div class="bg-slate-900 dark:bg-slate-800 text-white p-5 rounded-xl border border-slate-800 dark:border-slate-700 flex flex-col justify-between gap-4">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-300">Ký số Ed25519</span>
                    <span class="material-symbols-outlined text-blue-400 text-xl" aria-hidden="true">verified</span>
                </div>
                <div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl sm:text-3xl font-semibold font-headline text-white tabular-nums"><?= number_format($docStats['signed']) ?></span>
                        <span class="text-xs font-medium text-emerald-400 tabular-nums">/ <?= $docStats['total'] ?> hoàn tất</span>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Lưu vết mật mã chuẩn RFC 8785</p>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-800 dark:border-slate-700">
                <div class="w-full bg-slate-800 dark:bg-slate-900 rounded-md h-1.5 overflow-hidden">
                    <div class="bg-emerald-500 h-full rounded-md" style="width: <?= $signedPct ?>%"></div>
                </div>
                <div class="flex justify-between items-center text-xs text-slate-400 tabular-nums mt-2">
                    <span>Tỷ lệ hoàn tất ký</span>
                    <span class="text-emerald-400 font-semibold"><?= $signedPct ?>%</span>
                </div>
            </div>
        </div>

        <!-- CARD 2: TOTAL DOCUMENTS IN SCOPE -->
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between gap-4">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Văn bản hồ sơ</span>
                    <span class="material-symbols-outlined text-slate-400 text-xl" aria-hidden="true">folder_shared</span>
                </div>
                <div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl sm:text-3xl font-semibold font-headline text-slate-900 dark:text-slate-100 tabular-nums"><?= number_format($docStats['total']) ?></span>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">văn bản</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Trong phạm vi đang chọn</p>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs">
                <span class="text-slate-500 dark:text-slate-400">Trạng thái sổ bộ</span>
                <span class="text-blue-700 dark:text-blue-400 font-medium">Đồng bộ</span>
            </div>
        </div>

        <!-- CARD 3: PARTIALLY SIGNED / IN CIRCULATION -->
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between gap-4">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Luân chuyển ký</span>
                    <span class="material-symbols-outlined text-slate-400 text-xl" aria-hidden="true">draw</span>
                </div>
                <div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl sm:text-3xl font-semibold font-headline text-slate-900 dark:text-slate-100 tabular-nums"><?= number_format($docStats['partially_signed']) ?></span>
                        <span class="text-xs font-medium text-blue-700 dark:text-blue-400">đang ký</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Hồ sơ chờ các bên xác nhận</p>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs">
                <span class="text-slate-500 dark:text-slate-400">Luồng phê duyệt</span>
                <span class="text-blue-700 dark:text-blue-400 font-medium"><?= $docStats['partially_signed'] > 0 ? 'Cần duyệt ký' : 'Hoàn tất' ?></span>
            </div>
        </div>

        <!-- CARD 4: CTUT CATALOG SPECIFICATION -->
        <div class="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between gap-4">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Danh mục CTUT</span>
                    <span class="material-symbols-outlined text-slate-400 text-xl" aria-hidden="true">menu_book</span>
                </div>
                <div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl sm:text-3xl font-semibold font-headline text-slate-900 dark:text-slate-100 tabular-nums"><?= number_format($docStats['catalog_count']) ?></span>
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">biểu mẫu</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Chuẩn quy định QĐ 339 CTUT</p>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs">
                <span class="text-slate-500 dark:text-slate-400">Bản nháp chờ xử lý</span>
                <span class="text-amber-700 font-medium tabular-nums"><?= $docStats['draft'] ?> nháp</span>
            </div>
        </div>

    </div>

    <!-- ===================================================================== -->
    <!-- 3. ACTIVE SCOPE SELECTOR BAR                                          -->
    <!-- ===================================================================== -->
    <div class="p-4 sm:p-5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 min-w-0 max-w-full">

        <div class="flex items-center gap-3.5 w-full max-w-full min-w-0">
            <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-blue-700 dark:text-blue-400 flex items-center justify-center shrink-0 border border-slate-200 dark:border-slate-700">
                <span class="material-symbols-outlined text-xl" aria-hidden="true">school</span>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Phạm vi kích hoạt</span>
                    <?php if (isset($scope['registration_id'])): ?>
                        <span class="doc-mono-stamp text-xs px-2 py-0.5 rounded-md font-medium bg-blue-50 text-blue-700 border border-blue-200">
                            Hồ sơ #<?= (int)$scope['registration_id'] ?>
                        </span>
                    <?php elseif (isset($scope['round_id'])): ?>
                        <span class="doc-mono-stamp text-xs px-2 py-0.5 rounded-md font-medium bg-teal-50 text-teal-700 border border-teal-200">
                            Đợt #<?= (int)$scope['round_id'] ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate mt-0.5 max-w-full sm:max-w-xl font-headline">
                    <?php if (!empty($context['metadata']['topic_title'])): ?>
                        <?= htmlspecialchars((string)($context['metadata']['student_name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — <?= htmlspecialchars((string)$context['metadata']['topic_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    <?php elseif (!empty($context['metadata']['semester'])): ?>
                        <?php
                            $ctxSem = (string)$context['metadata']['semester'];
                            $ctxSemLabel = str_starts_with(strtoupper($ctxSem), 'HK') ? $ctxSem : ('HK' . $ctxSem);
                        ?>
                        Đợt <?= htmlspecialchars($ctxSemLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (<?= htmlspecialchars((string)($context['metadata']['academic_year'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>) — Danh sách cấp đợt / hội đồng
                    <?php else: ?>
                        Hồ sơ sinh viên hoặc đợt xét duyệt đang kích hoạt
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2.5 w-full sm:w-auto shrink-0 flex-wrap">
            <?php if (!empty($available_registrations)): ?>
                <form method="get" class="m-0 w-full sm:w-auto">
                    <select name="registration_id" aria-label="Chọn hồ sơ sinh viên" onchange="this.form.submit()" class="text-xs font-medium rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-200 py-2 px-3 min-h-[44px] lg:min-h-0 focus:border-blue-500 focus:bg-white dark:focus:bg-slate-900 transition-colors w-full sm:max-w-md cursor-pointer">
                        <option value="">-- Chọn hồ sơ sinh viên --</option>
                        <?php foreach ($available_registrations as $regOpt): ?>
                            <?php
                                $isSel = isset($scope['registration_id']) && (int)$scope['registration_id'] === (int)$regOpt['id'];
                                $regCodeBadge = !empty($regOpt['student_code']) ? ' ['.$regOpt['student_code'].']' : '';
                                $councilTag = '';
                                if (!empty($regOpt['council_name'])) {
                                    if (preg_match('/(Tiểu ban\s*\d+)/u', (string)$regOpt['council_name'], $cm)) {
                                        $councilTag = ' · '.$cm[1];
                                    } else {
                                        $councilTag = ' · HĐ';
                                    }
                                }
                                $roleTag = !empty($regOpt['role_label']) ? ' · '.(string)$regOpt['role_label'] : '';
                                $docTag = isset($regOpt['doc_count']) ? (' · '.(int)$regOpt['doc_count'].' VB') : '';
                                $rawTopic = (string)($regOpt['topic_title'] ?? '');
                                $shortTopic = mb_strlen($rawTopic, 'UTF-8') > 24 ? mb_substr($rawTopic, 0, 24, 'UTF-8').'…' : $rawTopic;
                                $regLabel = ($regOpt['student_name'] ?? 'Hồ sơ').$regCodeBadge.' #'.$regOpt['id'].$councilTag.$roleTag.$docTag.' — '.$shortTopic;
                            ?>
                            <option value="<?= (int)$regOpt['id'] ?>" <?= $isSel ? 'selected' : '' ?>><?= htmlspecialchars($regLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>

            <?php if (!empty($available_rounds)): ?>
                <form method="get" class="m-0 w-full sm:w-auto">
                    <select name="round_id" aria-label="Chọn đợt xét duyệt" onchange="this.form.submit()" class="text-xs font-medium rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-200 py-2 px-3 min-h-[44px] lg:min-h-0 focus:border-blue-500 focus:bg-white dark:focus:bg-slate-900 transition-colors w-full sm:max-w-xs cursor-pointer">
                        <option value="">-- Chọn đợt xét duyệt --</option>
                        <?php foreach ($available_rounds as $rndOpt): ?>
                            <?php
                                $isSel = isset($scope['round_id']) && (int)$scope['round_id'] === (int)$rndOpt['id'];
                                $rndSem = (string)($rndOpt['semester'] ?? '');
                                $rndSemLabel = str_starts_with(strtoupper($rndSem), 'HK') ? $rndSem : ('HK' . $rndSem);
                                $rndStatusVi = match ((string)($rndOpt['status'] ?? '')) {
                                    'open' => 'Đang mở',
                                    'closed' => 'Đã đóng',
                                    'draft' => 'Bản nháp',
                                    'archived' => 'Lưu trữ',
                                    default => (string)($rndOpt['status'] ?? ''),
                                };
                                $rndDocTag = isset($rndOpt['doc_count']) ? (' · '.(int)$rndOpt['doc_count'].' VB') : '';
                            ?>
                            <option value="<?= (int)$rndOpt['id'] ?>" <?= $isSel ? 'selected' : '' ?>>Đợt #<?= (int)$rndOpt['id'] ?> — <?= htmlspecialchars($rndSemLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (<?= htmlspecialchars((string)$rndOpt['academic_year'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>) · <?= htmlspecialchars($rndStatusVi, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= htmlspecialchars($rndDocTag, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
        </div>

    </div>

    <!-- ===================================================================== -->
    <!-- 4. STICKY ZERO-RELOAD FILTER BAR                                      -->
    <!-- ===================================================================== -->
    <div class="sticky top-4 z-40 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-4 rounded-xl shadow-sm flex flex-col xl:flex-row items-center justify-between gap-3 min-w-0 max-w-full">

        <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 overflow-x-auto w-full xl:w-auto xl:shrink-0 max-w-full">
            <button type="button" onclick="filterDocs('all', this)" data-tab="all"
               class="doc-filter-btn text-xs font-semibold text-slate-900 dark:text-slate-100 bg-white dark:bg-slate-900 px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer">
                <span>Tất cả</span>
                <span class="doc-mono-stamp text-xs text-slate-500 dark:text-slate-400 tabular-nums">(<?= $docStats['total'] ?>)</span>
            </button>
            <button type="button" onclick="filterDocs('SIGNED_APP_DOCUMENT', this)" data-tab="SIGNED_APP_DOCUMENT"
               class="doc-filter-btn text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 px-3.5 py-2 rounded-lg border border-transparent transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer bg-transparent">
                <span>Đã ký số</span>
                <span class="doc-mono-stamp text-xs opacity-75 tabular-nums">(<?= $docStats['signed'] ?>)</span>
            </button>
            <button type="button" onclick="filterDocs('PARTIALLY_SIGNED', this)" data-tab="PARTIALLY_SIGNED"
               class="doc-filter-btn text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 px-3.5 py-2 rounded-lg border border-transparent transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer bg-transparent">
                <span>Đang ký</span>
                <span class="doc-mono-stamp text-xs opacity-75 tabular-nums">(<?= $docStats['partially_signed'] ?>)</span>
            </button>
            <button type="button" onclick="filterDocs('DRAFT', this)" data-tab="DRAFT"
               class="doc-filter-btn text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 px-3.5 py-2 rounded-lg border border-transparent transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer bg-transparent">
                <span>Bản nháp</span>
                <span class="doc-mono-stamp text-xs opacity-75 tabular-nums">(<?= $docStats['draft'] ?>)</span>
            </button>
        </div>

        <div class="flex items-center gap-2 w-full xl:w-auto xl:flex-1 min-w-0 justify-end">
            <form onsubmit="event.preventDefault(); applyDocFilters(); return false;" class="relative flex-1 min-w-0 max-w-md flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-lg pointer-events-none" aria-hidden="true">search</span>
                    <input type="search" id="docSearchInput" aria-label="Tìm theo mã biểu mẫu, tên văn bản, người tạo" placeholder="Tìm mã biểu mẫu, tên văn bản, người tạo" oninput="applyDocFilters()"
                           class="w-full pl-10 pr-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium text-slate-800 dark:text-slate-200 outline-none focus:border-blue-500 focus:bg-white dark:focus:bg-slate-900 transition-colors" />
                </div>
                <button type="button" onclick="clearAllDocFilters()" class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 hover:text-rose-600 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0 transition-colors cursor-pointer" title="Xóa bộ lọc" aria-label="Xóa bộ lọc">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">close</span>
                </button>
            </form>
            <?php if (!$doc): ?>
                <a href="#draft-section" class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-xs font-semibold transition-colors no-underline shrink-0">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">post_add</span>
                    <span>Soạn thảo</span>
                </a>
            <?php endif; ?>
        </div>

    </div>

    <?php if ($doc): ?>
        <!-- ===================================================================== -->
        <!-- 5. ACTIVE DOCUMENT DETAIL & SIGNING WORKFLOW (8 / 4 COLS)             -->
        <!-- ===================================================================== -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- LEFT COLUMN: ACTIVE DOCUMENT CANVAS (8 COLS) -->
            <div class="lg:col-span-8 space-y-6">
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-7 border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200 dark:border-slate-800">
                        <div>
                            <div class="flex items-center gap-2 mb-2 flex-wrap">
                                <span class="doc-mono-stamp px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-900 dark:bg-slate-800 text-white border border-slate-800 dark:border-slate-700">
                                    Mẫu <?= htmlspecialchars((string)$doc['payload']['template']['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </span>
                                <?php $sBadge = $statusBadges[$doc['status']] ?? ['label' => $doc['status'], 'class' => 'bg-slate-100 text-slate-700 border border-slate-200', 'icon' => 'info']; ?>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-semibold <?= $sBadge['class'] ?>">
                                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true"><?= $sBadge['icon'] ?></span>
                                    <?= htmlspecialchars($sBadge['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </span>
                                <span class="doc-mono-stamp text-xs font-medium text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 rounded-md border border-slate-200 dark:border-slate-700">
                                    Phiên bản <?= (int)$doc['revision'] ?> (v<?= (int)$doc['revision'] ?>)
                                </span>
                            </div>
                            <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 tracking-tight font-headline">
                                <?= htmlspecialchars((string)$doc['payload']['template']['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </h2>
                            <?php
                                $tplVerRaw = (string)($doc['payload']['template']['version'] ?? '');
                                $tplVerVi = $tplVerRaw === 'CTUT_339_ADAPTED_FORMS_V1' ? 'CTUT QĐ 339 (Biểu mẫu v1)' : ($tplVerRaw !== '' ? $tplVerRaw : '—');
                            ?>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                Khởi tạo: <span class="doc-mono-stamp"><?= htmlspecialchars((string)($doc['payload']['created_at'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span> · Quy chuẩn: <span class="doc-mono-stamp"><?= htmlspecialchars($tplVerVi, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                            </p>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 overflow-x-auto text-xs text-slate-800 dark:text-slate-200 leading-relaxed font-sans">
                        <?= Renderer::html($doc) ?>
                    </div>

                    <?php if (!empty($doc['frozen'])): ?>
                        <?php $frozenDigest = (string)($doc['frozen']['pdf_hash'] ?? $doc['frozen']['payload_hash'] ?? ''); ?>
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 dark:text-slate-400">
                            <span class="flex items-center gap-1.5 font-semibold">
                                <span class="material-symbols-outlined text-base text-emerald-600" aria-hidden="true">verified</span>
                                Mã băm SHA-256 (PDF):
                            </span>
                            <span class="doc-mono-stamp text-xs text-slate-500 dark:text-slate-300 truncate max-w-sm" title="<?= htmlspecialchars($frozenDigest, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <?= htmlspecialchars($frozenDigest, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RIGHT COLUMN: SIGNATURES & ED25519 (4 COLS) -->
            <div class="lg:col-span-4 space-y-6">
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">
                    <div class="flex items-center justify-between pb-3.5 border-b border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-blue-700 dark:text-blue-400 flex items-center justify-center border border-slate-200 dark:border-slate-700 shrink-0">
                                <span class="material-symbols-outlined text-xl" aria-hidden="true">draw</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100 font-headline">Chữ ký số Ed25519</h3>
                                    <span class="doc-mono-stamp px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-semibold text-xs border border-blue-200">
                                        <?= count($doc['signatures']) ?>/<?= count($doc['payload']['template']['signature_slots'] ?? []) ?>
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Lưu vết mật mã RFC 8785</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <?php if (empty($doc['payload']['template']['signature_slots'])): ?>
                            <p class="text-xs text-slate-500 dark:text-slate-400 p-4 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">Biểu mẫu này không yêu cầu chữ ký số.</p>
                        <?php else: ?>
                            <?php foreach ($doc['payload']['template']['signature_slots'] as $slot): ?>
                                <?php
                                    $signedEntry = null;
                                    foreach ($doc['signatures'] as $sig) {
                                        if ($sig['slot'] === $slot) {
                                            $signedEntry = $sig;
                                            break;
                                        }
                                    }
                                    $assigned = $slot === 'assessor' ? (int)$doc['payload']['created_by'] : ($context['slots'][$slot] ?? null);
                                    $isCurrentActorAssigned = ($assigned === $actor || ($slot === 'delegated' && in_array($user_role, ['admin', 'dean', 'secretary'], true)));
                                    $keyReady = false;
                                    if ($isCurrentActorAssigned && !$signedEntry) {
                                        try {
                                            Bridge::signer($actor, $doc['payload']['template']['code'], $scope, $slot);
                                            $keyReady = true;
                                        } catch (\Throwable) {
                                            $keyReady = false;
                                        }
                                    }
                                ?>
                                <div class="p-4 rounded-xl border <?= $signedEntry ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/20 dark:border-emerald-800' : 'bg-slate-50 border-slate-200 dark:bg-slate-800 dark:border-slate-700' ?>">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="material-symbols-outlined text-base <?= $signedEntry ? 'text-emerald-600' : 'text-slate-400' ?>" aria-hidden="true">
                                                <?= $signedEntry ? 'verified' : 'pending' ?>
                                            </span>
                                            <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                <?= htmlspecialchars($slotLabels[$slot] ?? $slot, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </span>
                                        </div>
                                        <?php if ($signedEntry): ?>
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-md border border-emerald-200 shrink-0">
                                                <span class="material-symbols-outlined text-[12px]" aria-hidden="true">check</span>
                                                Đã ký
                                            </span>
                                        <?php else: ?>
                                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shrink-0">
                                                Chờ ký
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($signedEntry): ?>
                                        <div class="doc-mono-stamp text-xs text-slate-500 dark:text-slate-400 mt-2 flex items-center justify-between border-t border-emerald-200 dark:border-emerald-800 pt-2">
                                            <span>Tài khoản #<?= (int)$signedEntry['assertion']['actor_id'] ?></span>
                                            <span><?= htmlspecialchars((string)substr((string)$signedEntry['assertion']['signed_at'], 0, 16), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="mt-3">
                                            <?php if ($isCurrentActorAssigned): ?>
                                                <?php if ($keyReady): ?>
                                                    <form method="post" onsubmit="return confirm('Xác nhận ký số Ed25519 cho biểu mẫu này? Chữ ký sẽ được đóng băng vào tệp bằng chứng.');">
                                                        <?php $hidden('sign'); ?>
                                                        <input type="hidden" name="slot" value="<?= htmlspecialchars((string)$slot, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                                        <button type="submit" class="w-full py-2.5 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 cursor-pointer border-0">
                                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">fingerprint</span>
                                                            <span>Ký xác nhận (Ed25519)</span>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <p class="text-xs text-amber-700 bg-amber-50 p-2.5 rounded-lg border border-amber-200">
                                                        Tài khoản chưa có khóa Ed25519 cho vai trò này.
                                                    </p>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <p class="text-xs text-slate-500 dark:text-slate-400">Chờ người được phân công hoàn tất ký.</p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php $canReviseDoc = in_array($user_role, (array)($doc['payload']['template']['creator_roles'] ?? []), true); ?>
                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800">
                        <?php if ($canReviseDoc): ?>
                            <form method="post" onsubmit="return confirm('Tạo bản nháp kế tiếp dựa trên văn bản này? Văn bản hiện tại và lịch sử chữ ký được lưu vết vĩnh viễn.');">
                                <?php $hidden('revise'); ?>
                                <button type="submit" class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">content_copy</span>
                                    <span>Tạo bản nháp mới (Lập phiên bản mới)</span>
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="p-3 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-900/60 flex items-center gap-2 text-xs text-blue-800 dark:text-blue-300">
                                <span class="material-symbols-outlined text-base shrink-0" aria-hidden="true">visibility</span>
                                <span>Chế độ chỉ đọc — Văn bản chính thức do Khoa / Hội đồng phát hành.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    <?php endif; ?>

    <!-- ===================================================================== -->
    <!-- 6. DOCUMENT HISTORY IN SCOPE TABLE                                    -->
    <!-- ===================================================================== -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-7 border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-blue-700 dark:text-blue-400 flex items-center justify-center border border-slate-200 dark:border-slate-700 shrink-0">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">folder_shared</span>
                </div>
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100 font-headline">Văn bản đã tạo trong hồ sơ</h3>
                        <span class="doc-mono-stamp px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-medium text-xs border border-slate-200 dark:border-slate-700">
                            <?= count($rows) ?> văn bản
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Lịch sử biểu mẫu điện tử và bản ghi lưu vết mật mã Ed25519</p>
                </div>
            </div>
            <?php if (!$doc): ?>
                <div class="flex items-center gap-2">
                    <a href="#draft-section" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-xs font-semibold transition-colors no-underline">
                        <span class="material-symbols-outlined text-base" aria-hidden="true">post_add</span>
                        <span>Soạn biểu mẫu mới</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($rows)): ?>
            <div class="text-center py-12 bg-slate-50 dark:bg-slate-800 rounded-xl border border-dashed border-slate-200 dark:border-slate-700">
                <span class="material-symbols-outlined text-slate-400 text-4xl mb-2" aria-hidden="true">description</span>
                <p class="text-sm text-slate-700 dark:text-slate-300 font-semibold">Chưa có văn bản nào được khởi tạo trong phạm vi này.</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Chọn một biểu mẫu từ danh mục bên dưới để bắt đầu soạn thảo.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-xs font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800">
                            <th class="py-3 px-4">Tên biểu mẫu và hồ sơ</th>
                            <th class="py-3 px-4">Trạng thái</th>
                            <th class="py-3 px-4 hidden sm:table-cell">Người tạo</th>
                            <th class="py-3 px-4 hidden md:table-cell">Cập nhật gần nhất</th>
                            <th class="py-3 px-4 text-center">Phiên bản</th>
                            <th class="py-3 px-4 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800" id="docTableBody">
                        <?php foreach ($rows as $item): ?>
                            <?php
                                $sBadge = $statusBadges[$item['app_status']] ?? ['label' => $item['app_status'], 'class' => 'bg-slate-100 text-slate-700 border border-slate-200', 'icon' => 'info'];
                                $viewUrl = $base.'?action=view&id='.$item['id'];
                                $creatorName = !empty($item['creator_name']) ? $item['creator_name'] : 'Hệ thống';
                                $updatedTime = !empty($item['updated_at']) ? date('H:i - d/m/Y', strtotime($item['updated_at'])) : '—';
                                $searchHaystack = mb_strtolower(($item['template_code'] ?? '').' '.($item['title'] ?? '').' '.$creatorName);
                            ?>
                            <tr class="doc-table-row hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors" data-status="<?= htmlspecialchars((string)($item['app_status'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-search="<?= htmlspecialchars($searchHaystack, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <td class="py-3.5 px-4 font-semibold text-slate-800 dark:text-slate-200">
                                    <a href="<?= htmlspecialchars($viewUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="doc-table-link flex items-center gap-3 no-underline">
                                        <span class="doc-mono-stamp px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 shrink-0">
                                            <?= htmlspecialchars((string)($item['template_code'] ?? 'DOC'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </span>
                                        <div class="min-w-0">
                                            <span class="doc-table-title text-sm font-semibold text-slate-900 dark:text-slate-100 line-clamp-1 transition-colors">
                                                <?= htmlspecialchars((string)$item['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </span>
                                            <span class="doc-mono-stamp block text-xs font-normal text-slate-500 dark:text-slate-400 mt-0.5">
                                                Văn bản #<?= (int)$item['id'] ?>
                                            </span>
                                        </div>
                                    </a>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium <?= $sBadge['class'] ?>">
                                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true"><?= $sBadge['icon'] ?></span>
                                        <?= htmlspecialchars($sBadge['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-slate-700 dark:text-slate-300 hidden sm:table-cell whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center font-semibold text-xs border border-slate-200 dark:border-slate-700">
                                            <?= htmlspecialchars(mb_substr($creatorName, 0, 1, 'UTF-8'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </div>
                                        <span class="text-xs font-medium text-slate-800 dark:text-slate-200">
                                            <?= htmlspecialchars($creatorName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </span>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400 doc-mono-stamp text-xs hidden md:table-cell whitespace-nowrap">
                                    <?= htmlspecialchars($updatedTime, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span class="doc-mono-stamp px-2 py-0.5 rounded-md text-xs font-medium text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                        v<?= (int)$item['revision'] ?>
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="<?= htmlspecialchars($viewUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white font-medium text-xs transition-colors no-underline border border-slate-900 dark:border-slate-700">
                                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">visibility</span>
                                            <span>Xem</span>
                                        </a>
                                        <a href="<?= htmlspecialchars($base.'?action=pdf&id='.$item['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" target="_blank" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 transition-colors inline-flex items-center justify-center" title="Tải PDF" aria-label="Tải PDF">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">picture_as_pdf</span>
                                        </a>
                                        <a href="<?= htmlspecialchars($base.'?action=proof&id='.$item['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" target="_blank" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 transition-colors inline-flex items-center justify-center" title="Bằng chứng JSON RFC 8785" aria-label="Bằng chứng JSON RFC 8785">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">fingerprint</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div id="doc-empty-state" class="hidden text-center py-10 bg-slate-50 dark:bg-slate-800 rounded-xl border border-dashed border-slate-200 dark:border-slate-700">
                <span class="material-symbols-outlined text-slate-400 text-3xl mb-1" aria-hidden="true">search_off</span>
                <p class="text-sm text-slate-700 dark:text-slate-300 font-semibold">Không tìm thấy văn bản phù hợp với bộ lọc hiện tại.</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Thử đổi từ khóa tìm kiếm hoặc chọn trạng thái khác.</p>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$doc): ?>
        <!-- ===================================================================== -->
        <!-- 7. DRAFT COMPOSER & TEMPLATE DIRECTORY (7 / 5 COLS)                   -->
        <!-- ===================================================================== -->
        <div id="draft-section" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start pt-2">

            <!-- LEFT: SOẠN THẢO BIỂU MẪU MỚI (7 COLS) -->
            <div class="lg:col-span-7 space-y-6">
                <?php
                    $scopeMatch = (isset($scope['registration_id']) && $template['scope'] === 'registration') || (isset($scope['round_id']) && $template['scope'] === 'round');
                    $roleEligible = !empty($user_role) && in_array($user_role, $template['creator_roles'], true);
                ?>
                <?php if ($scopeMatch && $roleEligible): ?>
                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-7 border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">
                        <div class="flex items-center justify-between pb-4 border-b border-slate-200 dark:border-slate-800">
                            <div>
                                <div class="flex items-center gap-2 mb-1.5">
                                    <span class="doc-mono-stamp px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700">
                                        Mẫu <?= htmlspecialchars((string)$template['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    </span>
                                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Khởi tạo bản nháp mới</span>
                                </div>
                                <h3 class="text-xl font-semibold text-slate-900 dark:text-slate-100 font-headline">
                                    Soạn thảo: <?= htmlspecialchars((string)$template['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </h3>
                            </div>
                        </div>

                        <form method="post" class="editor space-y-4">
                            <?php $hidden('create'); ?>
                            <input type="hidden" name="template" value="<?= htmlspecialchars((string)$template['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

                            <?php
                                $editFields = $template['fields'];
                                if ($template['code'] === 'BM26A') {
                                    foreach (Catalog::enterpriseCriteria() as $i => $label) {
                                        $editFields['criterion_'.($i + 1)] = $label;
                                    }
                                }
                                foreach ($editFields as $key => $label):
                            ?>
                                <div class="space-y-1.5">
                                    <label for="f_<?= htmlspecialchars((string)$key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                        <?= htmlspecialchars((string)$label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        <?= in_array($key, $template['required_fields'], true) ? '<span class="text-rose-600">*</span>' : '' ?>
                                    </label>

                                    <?php if (str_starts_with($key, 'criterion_')): ?>
                                        <select id="f_<?= htmlspecialchars((string)$key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="fields[<?= htmlspecialchars((string)$key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>]" class="w-full text-sm font-medium rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 py-2.5 px-3 focus:border-blue-500 focus:bg-white dark:focus:bg-slate-900 transition-colors text-slate-800 dark:text-slate-200">
                                            <?php foreach (['' => 'Chưa đánh giá', 'GIOI' => 'Giỏi', 'KHA' => 'Khá', 'TRUNG_BINH' => 'Trung bình', 'KEM' => 'Kém'] as $v => $l): ?>
                                                <option value="<?= htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars((string)$l, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <textarea id="f_<?= htmlspecialchars((string)$key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="fields[<?= htmlspecialchars((string)$key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>]" maxlength="10000" rows="3" class="w-full text-sm rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 py-2.5 px-3 focus:border-blue-500 focus:bg-white dark:focus:bg-slate-900 leading-relaxed resize-y transition-colors text-slate-800 dark:text-slate-200" placeholder="Nhập nội dung"><?= htmlspecialchars((string)($_POST['fields'][$key] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>

                            <div class="pt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-slate-200 dark:border-slate-800">
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Hoàn thiện đầy đủ các trường thông tin trước khi chuyển sang ký số.
                                </p>
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="px-5 py-2.5 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-xs font-semibold transition-colors flex items-center gap-1.5 cursor-pointer border-0">
                                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">post_add</span>
                                        <span>Tạo bản nháp mới</span>
                                    </button>
                                    <span class="submit-state text-xs font-semibold text-blue-700 dark:text-blue-400" role="status"></span>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-7 border border-slate-200 dark:border-slate-800 shadow-sm space-y-3">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-2xl" aria-hidden="true">info</span>
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100 font-headline">Chọn biểu mẫu để soạn thảo</h3>
                        </div>
                        <?php
                            $roleLabelsVi = [
                                'admin' => 'Quản trị viên',
                                'dean' => 'Trưởng khoa',
                                'secretary' => 'Giáo vụ khoa',
                                'lecturer' => 'Giảng viên',
                                'student' => 'Sinh viên',
                                'enterprise' => 'Doanh nghiệp',
                                'it_admin' => 'Quản trị kỹ thuật',
                            ];
                            $creatorRoleNames = array_map(
                                static fn (string $r): string => $roleLabelsVi[$r] ?? $r,
                                $template['creator_roles']
                            );
                        ?>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            Biểu mẫu đang chọn <strong class="doc-mono-stamp text-slate-900 dark:text-slate-100">[<?= htmlspecialchars($template['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>]</strong> thuộc phạm vi <span class="font-semibold text-blue-700 dark:text-blue-400"><?= $template['scope'] === 'registration' ? 'Hồ sơ đề tài cá nhân' : 'Đợt xét duyệt học vụ' ?></span> và dành cho vai trò: <span class="text-xs font-medium"><?= htmlspecialchars(implode(', ', $creatorRoleNames), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>.
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Duyệt danh mục biểu mẫu bên cạnh để chọn mẫu tương thích với phạm vi và vai trò hiện tại.
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- RIGHT: DANH MỤC BIỂU MẪU CTUT (5 COLS) -->
            <div class="lg:col-span-5 space-y-5">
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3.5 border-b border-slate-200 dark:border-slate-800">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100 font-headline flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-blue-700 dark:text-blue-400 text-xl" aria-hidden="true">menu_book</span>
                                    <span>Danh mục biểu mẫu CTUT</span>
                                </h3>
                                <span class="doc-mono-stamp px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold text-xs border border-slate-200 dark:border-slate-700">
                                    <?= count(Catalog::all()) ?>
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Quy chuẩn học vụ CTUT 339</p>
                        </div>
                    </div>

                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base pointer-events-none" aria-hidden="true">search</span>
                        <input type="search" id="catalogSearchInput" aria-label="Tìm theo mã hoặc tên biểu mẫu" oninput="applyCatalogFilters()" placeholder="Tìm theo mã hoặc tên biểu mẫu" class="w-full pl-9 pr-3 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-200 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 transition-colors outline-none">
                    </div>

                    <div class="flex items-center gap-1 p-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 overflow-x-auto max-w-full">
                        <button type="button" onclick="filterCatalog('all', this)" data-cat="all" class="catalog-filter-btn text-xs font-semibold text-slate-900 dark:text-slate-100 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm transition-colors whitespace-nowrap outline-none flex items-center gap-1 cursor-pointer">
                            <span>Tất cả</span>
                            <span class="doc-mono-stamp opacity-75 tabular-nums">(<?= $catalogCategories['all'] ?>)</span>
                        </button>
                        <button type="button" onclick="filterCatalog('bm1', this)" data-cat="bm1" class="catalog-filter-btn text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 py-1.5 px-2.5 rounded-lg border border-transparent transition-colors whitespace-nowrap outline-none flex items-center gap-1 cursor-pointer bg-transparent">
                            <span>BM1x</span>
                            <span class="doc-mono-stamp opacity-75 tabular-nums">(<?= $catalogCategories['bm1'] ?>)</span>
                        </button>
                        <button type="button" onclick="filterCatalog('bm2', this)" data-cat="bm2" class="catalog-filter-btn text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 py-1.5 px-2.5 rounded-lg border border-transparent transition-colors whitespace-nowrap outline-none flex items-center gap-1 cursor-pointer bg-transparent">
                            <span>BM2x</span>
                            <span class="doc-mono-stamp opacity-75 tabular-nums">(<?= $catalogCategories['bm2'] ?>)</span>
                        </button>
                        <button type="button" onclick="filterCatalog('bm3', this)" data-cat="bm3" class="catalog-filter-btn text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 py-1.5 px-2.5 rounded-lg border border-transparent transition-colors whitespace-nowrap outline-none flex items-center gap-1 cursor-pointer bg-transparent">
                            <span>BM3x</span>
                            <span class="doc-mono-stamp opacity-75 tabular-nums">(<?= $catalogCategories['bm3'] ?>)</span>
                        </button>
                    </div>

                    <div class="space-y-2 max-h-[440px] overflow-y-auto pr-1" id="catalog-list">
                        <?php
                            $allTemplates = Catalog::all();
                            foreach ($allTemplates as $code => $tpl):
                                $scopeMatch = (isset($scope['registration_id']) && $tpl['scope'] === 'registration') || (isset($scope['round_id']) && $tpl['scope'] === 'round');
                                $isCurrentTemplate = $template['code'] === $code;
                                $roleEligible = !empty($user_role) && in_array($user_role, $tpl['creator_roles'], true);

                                $linkParams = [];
                                if (isset($scope['registration_id'])) $linkParams['registration_id'] = (int)$scope['registration_id'];
                                elseif (isset($scope['round_id'])) $linkParams['round_id'] = (int)$scope['round_id'];
                                $linkParams['template'] = $code;
                                $linkUrl = $base.'?'.http_build_query($linkParams).'#draft-section';

                                $catClass = 'cat-bm1';
                                if (str_starts_with($code, 'BM2')) $catClass = 'cat-bm2';
                                elseif (str_starts_with($code, 'BM3')) $catClass = 'cat-bm3';

                                $searchData = mb_strtolower($code.' '.$tpl['title']);
                        ?>
                            <div class="catalog-item <?= $catClass ?> p-3 rounded-xl border transition-colors <?= $isCurrentTemplate ? 'border-blue-600 bg-blue-50 dark:bg-slate-800' : 'border-slate-200 dark:border-slate-700 hover:border-slate-300 bg-slate-50 dark:bg-slate-800' ?>" data-search="<?= htmlspecialchars($searchData, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <div class="flex items-center justify-between gap-2.5">
                                    <div class="min-w-0 flex items-center gap-2.5">
                                        <span class="doc-mono-stamp px-2 py-0.5 rounded-md text-xs font-semibold shrink-0 <?= $isCurrentTemplate ? 'bg-blue-700 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-200' ?>">
                                            <?= htmlspecialchars((string)$tpl['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </span>
                                        <h4 class="text-xs font-semibold text-slate-800 dark:text-slate-200 truncate font-sans" title="<?= htmlspecialchars((string)$tpl['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                            <?= htmlspecialchars((string)$tpl['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </h4>
                                    </div>

                                    <div class="shrink-0">
                                        <?php if ($code === 'BM13'): ?>
                                            <span class="text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-md inline-block" title="Chưa có nguồn quyết định Hội đồng cấp khoa">Thiếu nguồn HĐ Khoa</span>
                                        <?php elseif ($scopeMatch && $roleEligible): ?>
                                            <a href="<?= htmlspecialchars($linkUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="px-3 py-1 rounded-lg bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 text-white text-xs font-semibold transition-colors no-underline inline-block">
                                                Chọn
                                            </a>
                                        <?php else: ?>
                                            <span class="text-xs text-slate-500 dark:text-slate-400 px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                                <?= !$scopeMatch ? 'Khác phạm vi' : 'Chỉ xem' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="catalog-empty-state" class="hidden text-center py-8 bg-slate-50 dark:bg-slate-800 rounded-xl border border-dashed border-slate-200 dark:border-slate-700">
                        <span class="material-symbols-outlined text-slate-400 text-2xl mb-1" aria-hidden="true">search_off</span>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-semibold">Không tìm thấy biểu mẫu phù hợp.</p>
                    </div>

                </div>

                <div class="p-5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-400 space-y-2">
                    <div class="flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-200 text-xs">
                        <span class="material-symbols-outlined text-base text-blue-700 dark:text-blue-400" aria-hidden="true">gavel</span>
                        <span>Chữ ký số Ed25519 và lưu vết mật mã</span>
                    </div>
                    <p class="leading-relaxed">
                        Xác thực nội bộ qua cặp khóa mật mã phi đối xứng Ed25519 cho từng vị trí phân công theo chuẩn CTUT. Mọi giao dịch lưu vết qua chuẩn JSON Canonicalization RFC 8785.
                    </p>
                </div>
            </div>

        </div>
    <?php endif; ?>

</div>

<script>
    // --- FORM DIRTY PROTECTION ---
    let dirty = false;
    document.querySelectorAll('.editor').forEach(f => {
        f.addEventListener('input', () => dirty = true);
        f.addEventListener('submit', () => {
            dirty = false;
            const state = f.querySelector('.submit-state');
            if (state) state.textContent = 'Đang lưu…';
        });
    });
    window.addEventListener('beforeunload', e => {
        if (dirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // =========================================================================
    // ZERO-RELOAD DOCUMENT FILTERING CONTROLLER
    // =========================================================================
    let currentDocTab = 'all';

    function filterDocs(tab, btn) {
        currentDocTab = tab;

        document.querySelectorAll('.doc-filter-btn').forEach(b => {
            b.className = "doc-filter-btn text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 px-3.5 py-2 rounded-lg border border-transparent transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer bg-transparent";
        });

        if (btn) {
            btn.className = "doc-filter-btn text-xs font-semibold text-slate-900 dark:text-slate-100 bg-white dark:bg-slate-900 px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm transition-colors whitespace-nowrap outline-none flex items-center gap-1.5 cursor-pointer";
        }

        applyDocFilters();

        const url = new URL(window.location.href);
        if (tab === 'all') {
            url.searchParams.delete('tab');
        } else {
            url.searchParams.set('tab', tab);
        }
        window.history.pushState({}, '', url.toString());
    }

    function applyDocFilters() {
        const q = (document.getElementById('docSearchInput')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('.doc-table-row');
        let visibleCount = 0;

        rows.forEach(r => {
            const st = r.getAttribute('data-status') || '';
            const search = r.getAttribute('data-search') || '';

            const matchStatus = (currentDocTab === 'all' || st === currentDocTab);
            const matchSearch = (!q || search.includes(q));

            if (matchStatus && matchSearch) {
                r.classList.remove('hidden');
                visibleCount++;
            } else {
                r.classList.add('hidden');
            }
        });

        const emptyMsg = document.getElementById('doc-empty-state');
        if (emptyMsg) {
            emptyMsg.classList.toggle('hidden', visibleCount > 0);
        }
    }

    function clearAllDocFilters() {
        const searchInput = document.getElementById('docSearchInput');
        if (searchInput) searchInput.value = '';
        const allBtn = document.querySelector('.doc-filter-btn[data-tab="all"]');
        if (allBtn) {
            filterDocs('all', allBtn);
        } else {
            currentDocTab = 'all';
            applyDocFilters();
        }
    }

    // =========================================================================
    // ZERO-RELOAD CATALOG FILTERING CONTROLLER
    // =========================================================================
    let currentCatalogTab = 'all';

    function filterCatalog(cat, btn) {
        currentCatalogTab = cat;

        document.querySelectorAll('.catalog-filter-btn').forEach(b => {
            b.className = "catalog-filter-btn text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 py-1.5 px-2.5 rounded-lg border border-transparent transition-colors whitespace-nowrap outline-none flex items-center gap-1 cursor-pointer bg-transparent";
        });

        if (btn) {
            btn.className = "catalog-filter-btn text-xs font-semibold text-slate-900 dark:text-slate-100 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm transition-colors whitespace-nowrap outline-none flex items-center gap-1 cursor-pointer";
        }

        applyCatalogFilters();
    }

    function applyCatalogFilters() {
        const q = (document.getElementById('catalogSearchInput')?.value || '').toLowerCase().trim();
        const items = document.querySelectorAll('.catalog-item');
        let visibleCount = 0;

        items.forEach(it => {
            const isCat = (currentCatalogTab === 'all' || it.classList.contains('cat-' + currentCatalogTab));
            const search = (it.getAttribute('data-search') || '').toLowerCase();
            const matchSearch = (!q || search.includes(q));

            if (isCat && matchSearch) {
                it.classList.remove('hidden');
                visibleCount++;
            } else {
                it.classList.add('hidden');
            }
        });

        const emptyCat = document.getElementById('catalog-empty-state');
        if (emptyCat) {
            emptyCat.classList.toggle('hidden', visibleCount > 0);
        }
    }

    // =========================================================================
    // KHỞI TẠO TỰ ĐỘNG THEO THAM SỐ URL (HISTORY API)
    // =========================================================================
    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const initialTab = urlParams.get('tab');
        if (initialTab && ['all', 'SIGNED_APP_DOCUMENT', 'PARTIALLY_SIGNED', 'DRAFT'].includes(initialTab)) {
            const targetBtn = document.querySelector(`.doc-filter-btn[data-tab="${initialTab}"]`);
            if (targetBtn) {
                filterDocs(initialTab, targetBtn);
            } else {
                currentDocTab = initialTab;
                applyDocFilters();
            }
        }
    });
</script>

<?php if ($isStudentShell): ?>
</main>
<?php include __DIR__ . '/includes/student_footer.php'; ?>
</body>
</html>
<?php else: ?>
<?php include __DIR__.'/includes/footer.php'; ?>
<?php endif; ?>
