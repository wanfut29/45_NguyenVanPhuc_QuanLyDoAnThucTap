<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../services/NotificationService.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

checkRole('lecturer');
$lid = currentUser();
$page_title = 'Trợ lý Gợi ý & Tuyển chọn Sinh viên';

// 1. LẤY THÔNG TIN GIẢNG VIÊN VÀ PHẠM VI KHOA (DEPARTMENT BOUNDARY)
$lecturer = fetchOne("SELECT id, full_name, username, department, academic_rank, expertise, expertise_vector FROM users WHERE id = ?", [$lid]);
$lecDept = trim((string)($lecturer['department'] ?? ''));

// 2. XỬ LÝ GỬI THƯ MỜI THỰC HIỆN ĐỀ TÀI (POST with CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!\SmartThesis\Shared\Infrastructure\Security\CsrfManager::validateToken($csrfToken)) {
        http_response_code(403);
        exit('CSRF_REQUIRED');
    }

    if (isset($_POST['invite_student'])) {
        $student_id = (int)$_POST['invite_student'];
        // Xác minh sinh viên: Phải thuộc cùng Khoa và đã chủ động bật quyền chia sẻ hồ sơ (Opt-in)
        $st_data = fetchOne("
            SELECT u.id, u.full_name, u.department 
            FROM users u
            JOIN system_settings s ON s.setting_key = CONCAT('optin_candidate_', u.id) AND s.setting_value = '1'
            WHERE u.id = ? AND u.role = 'student' AND u.department = ?
        ", [$student_id, $lecDept]);

        if ($st_data) {
            $lecName = formatAcademicName($lecturer['academic_rank'] ?? null, $lecturer['full_name'] ?? '');
            $msg = "Giảng viên " . $lecName . " (" . ($lecDept ?: 'Khoa') . ") đã gửi lời mời bạn tham gia đề tài khóa luận / đồ án. Hãy xem danh sách đề tài của Giảng viên và đăng ký ngay!";
            NotificationService::send($student_id, 'info', 'Thư mời tham gia đề tài từ Giảng viên', $msg, 'student/topics.php', true);
            setFlash('success', "Đã gửi thư mời thực hiện đề tài đến sinh viên " . htmlspecialchars($st_data['full_name']) . " thành công!");
        } else {
            setFlash('error', "Không thể gửi lời mời: Sinh viên không thuộc Khoa hoặc chưa bật quyền chia sẻ hồ sơ công khai.");
        }
        header('Location: recommendations.php');
        exit;
    }
}

// Helper trích xuất mảng số thực từ vector (hỗ trợ cả raw array và Gemini metadata object {values: [...]})
function parseVectorValues(mixed $raw): ?array {
    if (empty($raw)) return null;
    $v = is_string($raw) ? json_decode($raw, true) : $raw;
    if (!is_array($v)) return null;
    if (isset($v['values']) && is_array($v['values'])) {
        $v = $v['values'];
    }
    $floats = [];
    foreach ($v as $val) {
        if (is_numeric($val)) {
            $floats[] = (float)$val;
        }
    }
    return !empty($floats) ? $floats : null;
}

/**
 * Pure local cosine similarity calculation so /lecturer/recommendations.php
 * degrades safely without requiring external AI API keys.
 *
 * @param array<int, float> $sourceVector
 * @param array<int|string, array<int, float>|null> $targetMatrix
 * @return array<int|string, float>
 */
function computeCosineSimilarityMatrix(array $sourceVector, array $targetMatrix): array {
    if ($sourceVector === [] || $targetMatrix === []) {
        return [];
    }

    $normA = 0.0;
    foreach ($sourceVector as $val) {
        $f = (float)$val;
        $normA += $f * $f;
    }
    $sqrtNormA = sqrt($normA);
    if ($sqrtNormA == 0.0) {
        return array_fill_keys(array_keys($targetMatrix), 0.0);
    }

    $results = [];
    foreach ($targetMatrix as $idx => $vecB) {
        if (!is_array($vecB) || $vecB === []) {
            $results[$idx] = 0.0;
            continue;
        }
        $dotProduct = 0.0;
        $normB = 0.0;
        $count = min(count($sourceVector), count($vecB));
        for ($i = 0; $i < $count; $i++) {
            $vA = (float)($sourceVector[$i] ?? 0.0);
            $vB = (float)($vecB[$i] ?? 0.0);
            $dotProduct += $vA * $vB;
            $normB += $vB * $vB;
        }
        $denom = $sqrtNormA * sqrt($normB);
        $results[$idx] = $denom > 0.0 ? ($dotProduct / $denom) : 0.0;
    }

    return $results;
}

// 3. LẤY DANH SÁCH ĐỀ TÀI ĐANG MỞ CỦA GIẢNG VIÊN ĐỂ SO KHỚP VECTOR
$lecturer_topics = fetchAll("SELECT id, title, description, description_vector FROM topics WHERE lecturer_id = ? AND status = 'open' AND approval_status = 'approved'", [$lid]);

$lec_vectors = [];
if (!empty($lecturer['expertise_vector'])) {
    $parsed = parseVectorValues($lecturer['expertise_vector']);
    if ($parsed) $lec_vectors[] = $parsed;
}
foreach ($lecturer_topics as $t) {
    if (!empty($t['description_vector'])) {
        $parsed = parseVectorValues($t['description_vector']);
        if ($parsed) $lec_vectors[] = $parsed;
    }
}

// 4. TRUY VẤN DANH SÁCH ỨNG VIÊN (Strict Boundary: Cùng Khoa + Đã Bật Opt-in + Đủ ĐK Khóa Luận + Chưa Duyệt Đề Tài)
$students = [];
if ($lecDept !== '') {
    $students = fetchAll("
        SELECT u.id, u.full_name, u.username as code, u.gpa, COALESCE(NULLIF(u.skills, ''), u.expertise) as skills, u.expertise_vector, u.department 
        FROM users u
        JOIN system_settings s ON s.setting_key = CONCAT('optin_candidate_', u.id) AND s.setting_value = '1'
        WHERE u.role = 'student' 
          AND u.thesis_eligible = 1 
          AND u.is_active = 1
          AND COALESCE(u.is_deleted, 0) = 0
          AND u.deleted_at IS NULL
          AND u.department = ?
          AND u.id NOT IN (SELECT student_id FROM registrations WHERE status = 'approved')
        ORDER BY u.gpa DESC
        LIMIT 200
    ", [$lecDept]);
}

$recommended_students = [];

if (!empty($students)) {
    // Ma trận vector sinh viên
    $studentMatrix = [];
    foreach ($students as $idx => $st) {
        $studentMatrix[$idx] = parseVectorValues($st['expertise_vector'] ?? null);
    }

    $maxSims = array_fill(0, count($students), 0.0);
    $matchReasons = array_fill(0, count($students), '');

    if (!empty($lec_vectors)) {
        $hasExpertiseVec = !empty($lecturer['expertise_vector']);
        
        foreach ($lec_vectors as $v_idx => $l_vec) {
            $similarities = computeCosineSimilarityMatrix($l_vec, $studentMatrix);
            foreach ($similarities as $s_idx => $sim) {
                if ($sim > $maxSims[$s_idx]) {
                    $maxSims[$s_idx] = $sim;
                    
                    if ($v_idx === 0 && $hasExpertiseVec) {
                        $matchReasons[$s_idx] = "Phù hợp hướng nghiên cứu: " . ($lecturer['expertise'] ?: 'Chuyên môn của Giảng viên');
                    } else {
                        $topicIdx = $hasExpertiseVec ? $v_idx - 1 : $v_idx;
                        if (isset($lecturer_topics[$topicIdx])) {
                            $matchReasons[$s_idx] = "Tiềm năng cho đề tài: " . $lecturer_topics[$topicIdx]['title'];
                        }
                    }
                }
            }
        }
    }

    foreach ($students as $idx => $st) {
        $match_score = round($maxSims[$idx] * 100, 1);
        $tags = [];
        $reason = $matchReasons[$idx];

        if ($match_score > 50) {
            $tags[] = 'ai_match';
        } else {
            // Heuristic fallback dựa trên điểm GPA học thuật
            $match_score = round(($st['gpa'] / 4.0) * 85, 1);
            $tags[] = 'merit_based';
            $reason = "Năng lực học tập ấn tượng (GPA " . number_format((float)$st['gpa'], 2) . ")";
        }

        $recommended_students[] = [
            'id' => (int)$st['id'],
            'name' => (string)$st['full_name'],
            'code' => (string)$st['code'],
            'match' => $match_score,
            'skills' => $st['skills'] ?: 'Chưa cập nhật kỹ năng',
            'gpa' => (float)$st['gpa'],
            'department' => (string)$st['department'],
            'tags' => $tags,
            'reason' => $reason
        ];
    }

    // Sắp xếp theo Match Score giảm dần và lấy top 18 kết quả
    usort($recommended_students, fn($a, $b) => $b['match'] <=> $a['match']);
    $recommended_students = array_slice($recommended_students, 0, 18);
}

// Thống kê phục vụ Bento Cards
$totalDeptCandidates = count($students);
$aiMatchCount = 0;
foreach ($recommended_students as $st) {
    if (in_array('ai_match', $st['tags'], true)) {
        $aiMatchCount++;
    }
}
$openTopicsCount = count($lecturer_topics);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 font-body">
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1 border-b border-slate-200 dark:border-slate-800 pb-5">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">auto_awesome</span>
                <span>Giảng viên · Trợ lý gợi ý và tuyển chọn sinh viên</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Gợi ý và tuyển chọn sinh viên</h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0 text-pretty">
                Hệ thống hỗ trợ tìm kiếm và kết nối sinh viên tiềm năng cho đề tài nghiên cứu trong Khoa <strong class="text-slate-900 dark:text-white font-semibold"><?= htmlE($lecDept ?: 'Chưa phân khoa') ?></strong>.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="topics.php" class="bg-blue-700 hover:bg-blue-600 text-white px-4 py-2 min-h-[2.5rem] rounded-lg inline-flex items-center gap-2 transition-colors shadow-sm no-underline text-xs font-medium border border-blue-700">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">post_add</span>
                <span>Quản lý đề tài</span>
            </a>
        </div>
    </header>

    <!-- STATS BENTO -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">Ứng viên cùng khoa</span>
                <span class="st-kpi-icon bg-white/10 text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                </span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= $totalDeptCandidates ?></div>
            <p class="st-kpi-sub text-slate-400">Hồ sơ sinh viên cùng chuyên ngành</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Tương đồng cao (AI)</span>
                <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">auto_awesome</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $aiMatchCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Sinh viên có mức khớp kỹ năng cao</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đề tài đang mở</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= $openTopicsCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Đề tài sẵn sàng tiếp nhận đăng ký</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Bảo mật dữ liệu</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                </span>
            </div>
            <div class="text-base font-semibold text-emerald-700 dark:text-emerald-400 flex items-center gap-1.5 mt-2">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span>
                <span>100% Đã Opt-in</span>
            </div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Sinh viên chủ động chia sẻ hồ sơ</p>
        </div>
    </div>

<?php if (hasFlash('success')): ?>
    <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 rounded-lg p-4 flex items-center gap-3 shadow-sm font-body">
        <span class="material-symbols-outlined text-emerald-600" aria-hidden="true">check_circle</span>
        <span class="font-medium text-sm"><?= htmlE(getFlash('success')) ?></span>
    </div>
<?php elseif (hasFlash('error')): ?>
    <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-400 rounded-lg p-4 flex items-center gap-3 shadow-sm font-body">
        <span class="material-symbols-outlined text-rose-600" aria-hidden="true">error</span>
        <span class="font-medium text-sm"><?= htmlE(getFlash('error')) ?></span>
    </div>
<?php endif; ?>

<!-- NGUYÊN TẮC HỌC THUẬT & PHẠM VI DỮ LIỆU -->
<div class="bg-blue-50 dark:bg-slate-900 border border-blue-200 dark:border-slate-800 rounded-xl p-5 shadow-sm flex items-start gap-4 font-body">
    <div class="w-10 h-10 rounded-lg bg-white dark:bg-slate-800 border border-blue-200 dark:border-slate-700 text-blue-700 dark:text-blue-400 flex items-center justify-center shrink-0">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">policy</span>
    </div>
    <div class="space-y-1">
        <h2 class="font-headline font-semibold text-slate-900 dark:text-white text-sm flex flex-wrap items-center gap-2 m-0">
            <span>Phạm vi dữ liệu và nguyên tắc tuyển chọn</span>
            <span class="text-xs font-medium px-2 py-0.5 rounded-md bg-white dark:bg-slate-800 border border-blue-200 dark:border-slate-700 text-blue-700 dark:text-blue-400">Hỗ trợ ra quyết định</span>
        </h2>
        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed text-pretty m-0">
            Danh sách chỉ hiển thị sinh viên cùng Khoa <strong class="text-slate-900 dark:text-white"><?= htmlE($lecDept ?: 'Chưa phân khoa') ?></strong>, đủ điều kiện làm khóa luận, chưa được duyệt đề tài và <strong class="text-emerald-700 dark:text-emerald-400 font-semibold">đã chủ động bật quyền chia sẻ hồ sơ (Opt-in)</strong>. Kỹ năng do sinh viên tự khai báo. Mức độ tương đồng hoặc xếp hạng GPA chỉ mang tính chất tham khảo; việc phân công và bảo vệ đề tài chính thức tuân thủ quy chế đào tạo của Nhà trường.
        </p>
    </div>
</div>

<!-- CANDIDATE LIST GRID -->
<div class="font-body">
    <div class="flex items-center justify-between mb-4">
        <h2 class="font-headline text-lg font-semibold text-slate-900 dark:text-white flex items-center gap-2 m-0">
            <span>Danh sách ứng viên tiềm năng</span>
            <span class="text-xs font-mono font-medium text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-2.5 py-0.5 rounded-md tabular-nums"><?= count($recommended_students) ?> hồ sơ</span>
        </h2>
    </div>

    <?php if (empty($recommended_students)): ?>
        <div class="text-center py-14 bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 shadow-sm p-8">
            <div class="w-16 h-16 bg-slate-100 dark:bg-slate-800 rounded-xl flex items-center justify-center mx-auto mb-4 text-slate-400 border border-slate-200 dark:border-slate-700">
                <span class="material-symbols-outlined text-3xl" aria-hidden="true">person_search</span>
            </div>
            <h3 class="font-headline text-lg font-semibold text-slate-900 dark:text-white mb-2">Chưa có ứng viên phù hợp</h3>
            <p class="text-slate-600 dark:text-slate-400 max-w-md mx-auto text-sm leading-relaxed text-pretty mb-5">
                Hiện chưa có sinh viên nào cùng Khoa <?= htmlE($lecDept ?: 'của bạn') ?> bật quyền chia sẻ hồ sơ hoặc tất cả sinh viên đủ điều kiện đã được phân công đề tài chính thức.
            </p>
            <a href="topics.php" class="inline-flex items-center gap-2 px-4 py-2 min-h-[2.5rem] bg-blue-700 hover:bg-blue-600 text-white rounded-lg text-xs font-medium shadow-sm transition-colors no-underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">list_alt</span>
                <span>Xem đề tài của tôi</span>
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <?php foreach ($recommended_students as $st): ?>
                <?php
                $isAiMatch = in_array('ai_match', $st['tags'], true);
                $initial = mb_substr(trim($st['name']), 0, 1, 'UTF-8');
                $rawSkills = trim((string)$st['skills']);
                $skillsList = ($rawSkills !== '' && $rawSkills !== 'Chưa cập nhật kỹ năng')
                    ? array_filter(array_map('trim', explode(',', $rawSkills)))
                    : [];
                ?>
                <div class="bg-white dark:bg-slate-900 rounded-xl p-5 shadow-sm border border-slate-200 dark:border-slate-800 hover:border-slate-300 dark:hover:border-slate-700 transition-colors flex flex-col relative overflow-hidden">
                    <!-- Top subtle accent bar -->
                    <div class="absolute top-0 left-0 w-full h-1 <?= $isAiMatch ? 'bg-blue-700' : 'bg-amber-500' ?>"></div>

                    <!-- Header: Avatar, Name, Code, Opt-in Badge -->
                    <div class="flex items-start justify-between gap-3 mb-4 mt-1">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-lg bg-slate-900 dark:bg-slate-800 text-white font-semibold text-sm flex items-center justify-center shrink-0">
                                <?= htmlE(mb_strtoupper($initial, 'UTF-8')) ?>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-semibold text-slate-900 dark:text-white font-headline text-sm leading-snug truncate" title="<?= htmlE($st['name']) ?>">
                                    <?= htmlE($st['name']) ?>
                                </h3>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="text-xs font-mono font-medium text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-700 tabular-nums">
                                        <?= htmlE($st['code']) ?>
                                    </span>
                                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400 tabular-nums">
                                        GPA <strong class="font-mono text-slate-900 dark:text-white"><?= number_format($st['gpa'], 2) ?></strong>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <!-- Opt-in Badge (Needle required for automated testing) -->
                        <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                            Đã Opt-in
                        </span>
                    </div>

                    <!-- Match Metric Indicator -->
                    <div class="mb-3">
                        <?php if ($isAiMatch): ?>
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-slate-700 text-blue-700 dark:text-blue-400 text-xs font-medium">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">auto_awesome</span>
                                <span class="font-mono tabular-nums"><?= number_format($st['match'], 1, ',', '') ?>% tương đồng AI</span>
                            </div>
                        <?php else: ?>
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-400 text-xs font-medium">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">grade</span>
                                <span>Xếp hạng theo GPA</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Advisory Reason Box -->
                    <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300 leading-relaxed text-pretty flex items-start gap-2 mb-4">
                        <span class="material-symbols-outlined text-[16px] text-blue-700 dark:text-blue-400 shrink-0 mt-0.5" aria-hidden="true">tips_and_updates</span>
                        <span class="font-normal"><?= htmlE($st['reason']) ?></span>
                    </div>

                    <!-- Self-declared Skills (Domain Invariant: User-managed) -->
                    <div class="mb-5 flex-1">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-2 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">psychology</span>
                            Kỹ năng tự khai
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <?php if (!empty($skillsList)): ?>
                                <?php foreach ($skillsList as $sk): ?>
                                    <span class="text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 px-2.5 py-0.5 rounded-md border border-slate-200 dark:border-slate-700">
                                        <?= htmlE($sk) ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="text-xs text-slate-400">Chưa cập nhật kỹ năng</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Action Footer: Invite Student Form -->
                    <form method="POST" action="recommendations.php" class="mt-auto pt-4 border-t border-slate-200 dark:border-slate-800">
                        <?= \SmartThesis\Shared\Infrastructure\Security\CsrfManager::getFieldHtml() ?>
                        <input type="hidden" name="invite_student" value="<?= (int)$st['id'] ?>">
                        <button type="submit" class="min-h-[2.5rem] w-full py-2 px-4 rounded-lg bg-blue-700 hover:bg-blue-600 text-white text-xs font-medium flex items-center justify-center gap-2 shadow-sm transition-colors border border-blue-700 cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">forward_to_inbox</span>
                            <span>Mời làm đề tài</span>
                            <span class="sr-only">: <?= htmlE($st['name']) ?></span>
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</div>

<?php include '../includes/footer.php'; ?>
