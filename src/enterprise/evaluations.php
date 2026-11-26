<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../services/EvaluationPKIService.php';

checkRole(['enterprise']);

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
$enterpriseContext = EnterpriseResourceAuthorization::context($conn);
$enterpriseId = $enterpriseContext->enterpriseId;
$pkiService = new EvaluationPKIService($conn);
$page_title = 'Chấm điểm & Ký số';

// Lấy danh sách thực tập sinh đang thực tập (bao gồm B2B và liên kết đăng ký học phần)
$interns = fetchAll("
    SELECT i.*, u.full_name as student_name, u.username as student_code,
           COALESCE(t.title, rt.title, 'Thực tập doanh nghiệp') as topic_title
    FROM enterprise_internships i
    JOIN users u ON i.student_id = u.id
    LEFT JOIN enterprise_topics t ON i.topic_id = t.id
    LEFT JOIN registrations r ON i.registration_id = r.id
    LEFT JOIN topics rt ON r.topic_id = rt.id
    WHERE i.enterprise_id = ?
    ORDER BY i.id DESC
", [$enterpriseId]);
$internMap = [];
$internUiList = [];
foreach ($interns as $row) {
    $iid = (int)$row['id'];
    $inspect = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::inspectEnterpriseEvaluationStatus($row);
    $item = [
        'id'                     => $iid,
        'student_name'           => (string)($row['student_name'] ?? ''),
        'topic_title'            => (string)($row['topic_title'] ?? ''),
        'is_locked'              => $inspect['is_locked'],
        'lock_label'             => $inspect['lock_label'],
        'score'                  => $row['score'] !== null ? (float)$row['score'] : null,
        'comment'                => (string)($row['comment'] ?? ''),
        'digital_signature_hash' => (string)($row['digital_signature_hash'] ?? ''),
        'digital_signature'      => (string)($row['digital_signature'] ?? ''),
        'signed_at'              => (string)($row['signed_at'] ?? ''),
        'grading_status'         => (string)($row['grading_status'] ?? ''),
        'pki_status'             => $inspect['pki_status'],
        'pki_verified'           => $inspect['pki_verified'],
        'pki_label'              => $inspect['pki_label'],
        'digest_preview'         => $inspect['digest_preview'],
    ];
    $internMap[$iid] = $item;
    $internUiList[$iid] = $item;
}

$totalInternsCount = count($internUiList);
$lockedEvalCount = 0;
$pkiVerifiedCount = 0;
foreach ($internUiList as $itItem) {
    if (!empty($itItem['is_locked'])) {
        $lockedEvalCount++;
    }
    if (!empty($itItem['pki_verified'])) {
        $pkiVerifiedCount++;
    }
}
$unlockedEvalCount = max(0, $totalInternsCount - $lockedEvalCount);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0">
    <!-- 1. Page Header -->
    <header class="flex flex-col lg:items-center justify-between gap-4 pt-1 lg:flex-row">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-medium text-blue-700 dark:text-blue-400 mb-1.5">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                <span>Chấm điểm và ký số PKI · BM 2.6.a</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Chấm điểm và ký số thực tập</h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-2xl mb-0">Đánh giá kết quả thực tập (BM 2.6.a) và xác thực hậu kiểm bằng chữ ký số PKI.</p>
        </div>
    </header>

    <!-- 2. 4-Column KPI Row -->
    <div class="st-kpi-grid st-kpi-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Thực tập sinh</span>
                <span class="st-kpi-icon bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">groups</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$totalInternsCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Tổng số hồ sơ thực tập tại đơn vị</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Đã khóa phiếu</span>
                <span class="st-kpi-icon bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                    <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$lockedEvalCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Phiếu đánh giá đã chốt điểm</p>
        </div>

        <div class="st-kpi-card bg-white dark:bg-slate-900 text-slate-900 dark:text-white border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-500 dark:text-slate-400">Chưa khóa</span>
                <span class="st-kpi-icon bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400">
                    <span class="material-symbols-outlined" aria-hidden="true">lock_open</span>
                </span>
            </div>
            <div class="st-kpi-value text-slate-900 dark:text-white font-headline tabular-nums"><?= (int)$unlockedEvalCount ?></div>
            <p class="st-kpi-sub text-slate-500 dark:text-slate-400">Hồ sơ đang mở để chấm điểm</p>
        </div>

        <div class="st-kpi-card bg-slate-900 text-white border border-slate-800 rounded-xl p-5 shadow-sm" data-kpi-card>
            <div class="st-kpi-head">
                <span class="st-kpi-label text-xs font-medium text-slate-400">PKI đã xác minh</span>
                <span class="st-kpi-icon bg-white/10 text-blue-400">
                    <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                </span>
            </div>
            <div class="st-kpi-value text-white font-headline tabular-nums"><?= (int)$pkiVerifiedCount ?></div>
            <p class="st-kpi-sub text-slate-400">Chữ ký số PKI SHA-256 hợp lệ</p>
        </div>
    </div>

    <div class="grid grid-cols-12 gap-6 min-w-0">
    <!-- Intern List -->
    <div class="col-span-12 lg:col-span-4">
        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-5">
            <h2 class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-4">Danh sách thực tập sinh</h2>
            <div class="space-y-3">
                <?php if (empty($interns)): ?>
                    <p class="text-slate-500 dark:text-slate-400 font-medium text-center py-8 text-sm">Chưa có sinh viên thực tập.</p>
                <?php else: ?>
                    <?php foreach($interns as $intern): ?>
                        <button type="button" onclick="loadEvaluation(<?= (int)$intern['id'] ?>)" class="min-h-[44px] w-full text-left p-4 rounded-xl border border-slate-200 dark:border-slate-700 transition-colors hover:border-slate-300 bg-slate-50 dark:bg-slate-800 group">
                            <p class="font-semibold text-sm text-slate-900 dark:text-white group-hover:text-blue-600 transition-colors"><?= htmlE($intern['student_name']) ?></p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 font-normal mt-1"><?= htmlE($intern['topic_title']) ?></p>
                            <?php $uiInfo = $internUiList[(int)$intern['id']]; ?>
                            <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-[11px] font-medium">
                                <?php if ($uiInfo['is_locked']): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-200">
                                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">lock</span> Đã khóa phiếu
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">lock_open</span> Chưa khóa
                                    </span>
                                <?php endif; ?>

                                <?php if ($uiInfo['pki_verified'] === true): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">verified</span> PKI: Đã xác minh
                                    </span>
                                <?php elseif ($uiInfo['pki_status'] === 'INVALID'): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800">
                                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">gpp_bad</span> PKI không hợp lệ
                                    </span>
                                <?php elseif ($uiInfo['pki_status'] === 'UNVERIFIED_DIGEST' || !empty($intern['digital_signature_hash'])): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-700">
                                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">fingerprint</span> Có mã băm — Chưa xác minh PKI
                                    </span>
                                <?php elseif ($uiInfo['is_locked']): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">info</span> LOCKED (CHƯA KÝ SỐ PKI)
                                    </span>
                                <?php endif; ?>
                            </div>
                        </button>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Evaluation Form Area -->
    <div class="col-span-12 lg:col-span-8 min-w-0" id="evaluationContainer">
        <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 p-12 text-center">
            <span class="material-symbols-outlined text-slate-300 dark:text-slate-600 text-6xl mb-3" aria-hidden="true">history_edu</span>
            <h2 class="text-base font-medium text-slate-500 dark:text-slate-400">Chọn sinh viên để bắt đầu đánh giá</h2>
        </div>
    </div>
    </div>
</div>

<script>
const ENTERPRISE_INTERNS = <?= json_encode($internMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

function loadEvaluation(internshipId) {
    const container = document.getElementById('evaluationContainer');
    const intern = ENTERPRISE_INTERNS[Number(internshipId)] || null;
    if (!intern) {
        container.innerHTML = '<div class="bg-white rounded-xl border border-rose-200 p-8 text-center text-rose-600 font-semibold">Không tìm thấy hồ sơ thực tập tương ứng.</div>';
        return;
    }

    if (intern.is_locked) {
        const scoreText = intern.score !== null ? Number(intern.score).toFixed(2) : 'Chưa ghi nhận';
        const sigShort = intern.digest_preview ? escapeHtml(intern.digest_preview) : 'Chưa có chữ ký mật mã';
        const signedAt = intern.signed_at ? escapeHtml(intern.signed_at) : 'Chưa ghi nhận';
        const pkiBadgeClass = intern.pki_verified
            ? 'bg-emerald-600 text-white'
            : (intern.pki_status === 'INVALID' ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white');
        const pkiBadgeText = intern.pki_verified
            ? 'Đã xác minh chữ ký PKI'
            : (intern.pki_status === 'INVALID'
                ? 'Chữ ký PKI không hợp lệ'
                : (intern.pki_status === 'UNVERIFIED_DIGEST' ? 'Có mã băm — Chưa xác minh PKI' : 'Đã khóa điểm (Chưa ký số PKI)'));
        container.innerHTML = `
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center gap-3 flex-wrap">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Phiếu đánh giá thực tập (BM 2.6.a)</h2>
                        <p class="text-xs text-slate-600 font-medium mt-0.5">${escapeHtml(intern.student_name)} · <span class="font-mono">#INT-${escapeHtml(String(internshipId))}</span></p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 bg-slate-900 text-white rounded-md text-xs font-medium" data-lock-status="locked">${escapeHtml(intern.lock_label || 'Đã khóa phiếu')}</span>
                        <span class="px-2.5 py-0.5 ${pkiBadgeClass} rounded-md text-xs font-medium" data-pki-status="${escapeHtml(intern.pki_status)}">${pkiBadgeText}</span>
                    </div>
                </div>
                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <p class="text-xs font-medium text-slate-500 mb-1">Điểm đã chốt</p>
                            <p class="text-3xl font-semibold text-emerald-700 font-mono tabular-nums">${escapeHtml(scoreText)}</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <p class="text-xs font-medium text-slate-500 mb-1">Trạng thái PKI và thời điểm khóa</p>
                            <p class="text-xs font-semibold text-slate-800">${escapeHtml(intern.pki_label)}</p>
                            <p class="text-xs text-slate-500 mt-0.5 font-mono tabular-nums">Khóa lúc: ${signedAt}</p>
                            <p class="text-xs font-mono text-slate-500 mt-1 break-all">Digest: ${sigShort}</p>
                        </div>
                    </div>
                    ${intern.comment ? `<div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-700"><strong>Nhận xét:</strong> ${escapeHtml(intern.comment)}</div>` : ''}
                    <div class="flex justify-end">
                        <a href="print-evaluation.php?id=${escapeHtml(String(internshipId))}" target="_blank" class="px-4 py-2 bg-slate-900 text-white rounded-lg font-medium text-xs flex items-center gap-2 hover:bg-blue-700 transition-colors no-underline">
                            <span class="material-symbols-outlined text-[18px]">print</span> Xuất phiếu đánh giá
                        </a>
                    </div>
                </div>
            </div>
        `;
        return;
    }

    container.innerHTML = `
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center gap-3 flex-wrap">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Phiếu đánh giá thực tập (BM 2.6.a)</h2>
                    <p class="text-xs text-slate-500 font-medium mt-0.5">${escapeHtml(intern.student_name)} · <span class="font-mono">#INT-${escapeHtml(String(internshipId))}</span></p>
                </div>
                <span class="px-2.5 py-0.5 bg-blue-50 text-blue-700 border border-blue-200 rounded-md text-xs font-medium">PKI SHA-256 Enabled</span>
            </div>

            <form id="pkiForm" class="p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <?php
                    $criteria = array_values(\SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature::CRITERIA_LABELS);
                    $weights = \SmartThesis\Modules\Evaluation\Domain\OfficialGradingPolicyQd369::BM26B_WEIGHTS;
                    foreach($criteria as $index => $c):
                        $wPct = (int)round(($weights[$index] ?? 0) * 100);
                    ?>
                    <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200">
                        <label for="pki-score-<?= (int)$index ?>" class="block text-xs font-medium text-slate-900 mb-2"><?= ($index+1) ?>. <?= htmlE($c) ?> <span class="text-slate-500 font-mono">(<?= $wPct ?>%)</span></label>
                        <div class="flex items-center gap-3">
                            <input id="pki-score-<?= (int)$index ?>" type="range" min="0" max="10" step="0.5" value="8" name="scores[]"
                                   data-weight="<?= number_format((float)($weights[$index] ?? 0), 2, '.', '') ?>"
                                   class="flex-1 h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-primary"
                                   oninput="this.nextElementSibling.innerText = Number(this.value).toFixed(1); updateWeightedScorePreview();">
                            <span class="w-10 h-8 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-xs font-mono font-semibold text-blue-700 shadow-sm tabular-nums">8.0</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                    <span class="text-xs font-medium text-slate-600">Điểm tổng hợp quy đổi (BM 2.6.b — thang 10):</span>
                    <span id="weightedPreviewScore" class="text-lg font-mono font-semibold text-blue-700 tabular-nums">8.00</span>
                </div>

                <div>
                    <label for="pkiCommentInput" class="block text-xs font-medium text-slate-700 mb-1.5">Nhận xét của đơn vị thực tập</label>
                    <textarea id="pkiCommentInput" name="comment" rows="3" class="w-full px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-xs text-slate-900 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none" placeholder="Nhập nhận xét về năng lực, ý thức và kết quả thực tập..."></textarea>
                </div>

                <div class="pt-4 border-t border-slate-200 space-y-4">
                    <div class="flex items-center gap-3 p-3.5 bg-amber-50 rounded-lg border border-amber-200">
                        <span class="material-symbols-outlined text-amber-600" aria-hidden="true">verified_user</span>
                        <p class="text-xs text-amber-800 font-medium leading-relaxed">Hệ thống sẽ tính điểm trọng số BM 2.6.b, tạo biên nhận xác thực nội bộ HMAC-SHA256 kèm khóa bí mật hệ thống và khóa phiếu đánh giá sau khi xác nhận.</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <button type="button" onclick="signEvaluation(${escapeHtml(String(internshipId))})" class="min-h-[2.5rem] inline-flex items-center gap-2 px-5 py-2 rounded-lg font-medium text-xs bg-blue-700 text-white hover:bg-blue-600 transition-colors border border-blue-700 cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">draw</span> Ký nhận và khóa điểm
                        </button>
                        <a href="print-evaluation.php?id=${escapeHtml(String(internshipId))}" target="_blank" class="min-h-[2.5rem] inline-flex items-center gap-2 px-4 py-2 rounded-lg font-medium text-xs bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 no-underline">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span> Xuất phiếu đánh giá
                        </a>
                    </div>
                </div>
            </form>
        </div>
    `;
    updateWeightedScorePreview();
}

function updateWeightedScorePreview() {
    const out = document.getElementById('weightedPreviewScore');
    if (!out) return;
    let total = 0;
    document.querySelectorAll('#pkiForm input[type="range"]').forEach((input) => {
        const val = parseFloat(input.value || '0');
        const weight = parseFloat(input.dataset.weight || '0');
        total += val * weight;
    });
    out.textContent = total.toFixed(2);
}

async function signEvaluation(id) {
    const { value: confirm } = await Swal.fire({
        title: 'Xác nhận Chấm điểm & Khóa phiếu',
        text: "Hệ thống sẽ tạo biên nhận HMAC-SHA256 cho bản đánh giá này và KHÓA dữ liệu.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#004ac6',
        confirmButtonText: 'Xác nhận & Khóa',
        cancelButtonText: 'Hủy'
    });

    if (confirm) {
        Swal.fire({
            title: 'Đang lưu và khóa điểm...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        try {
            const formData = new FormData();
            formData.append('internship_id', id);
            formData.append('csrf_token', <?= json_encode(CsrfManager::generateToken()) ?>);
            document.querySelectorAll('#pkiForm input[type="range"]').forEach((input, index) => {
                formData.append(`scores[${index}]`, input.value);
            });
            const commentEl = document.getElementById('pkiCommentInput');
            if (commentEl) {
                formData.append('comment', commentEl.value);
            }

            const response = await fetch('../api/enterprise/evaluate.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                Swal.fire('Thành công!', result.message || 'Đã lưu và khóa phiếu đánh giá.', 'success').then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Lỗi!', result.message || result.error || 'Không thể lưu phiếu đánh giá.', 'error');
            }
        } catch (error) {
            Swal.fire('Lỗi!', 'Lỗi kết nối hệ thống.', 'error');
        }
    }
}
</script>

<?php include '../includes/footer.php'; ?>
