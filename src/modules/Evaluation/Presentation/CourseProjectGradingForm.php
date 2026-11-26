<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Presentation;

/**
 * CourseProjectGradingForm — Giao diện chấm điểm Đồ án học phần tín chỉ (Executive Bento).
 */
final class CourseProjectGradingForm
{
    /**
     * @param array<string, mixed> $view
     */
    public static function html(array $view, string $csrfToken = ''): string
    {
        $reg = $view['registration'] ?? [];
        $members = is_array($view['members'] ?? null) ? $view['members'] : [];
        $perms = is_array($view['permissions'] ?? null) ? $view['permissions'] : [];
        $mode = (string)($view['grading_mode'] ?? 'SUPERVISOR_ONLY');
        $isDual = ($mode === 'DUAL_EXAMINER');
        $isFlagged = !empty($view['is_flagged']);
        $isFinalized = !empty($view['is_finalized']);

        $regId = (int)($reg['registration_id'] ?? 0);
        $sectionId = (int)($reg['section_id'] ?? 0);
        $supWeight = (float)($reg['supervisor_weight'] ?? 1.00);
        $examWeight = (float)($reg['examiner_weight'] ?? 0.00);
        $supScore = $reg['supervisor_score'] !== null ? number_format((float)$reg['supervisor_score'], 2, '.', '') : '';
        $examScore = $reg['examiner_score'] !== null ? number_format((float)$reg['examiner_score'], 2, '.', '') : '';
        $baseScore = $reg['group_base_score'] !== null ? number_format((float)$reg['group_base_score'], 2, '.', '') : 'Chưa tính';

        $canEditSup = !empty($perms['can_edit_supervisor_score']) && !$isFinalized;
        $canEditExam = $isDual && !empty($perms['can_edit_examiner_score']) && !$isFinalized;
        $canEditAdj = !empty($perms['can_adjust_individuals']) && !$isFinalized;
        $canFinalize = !empty($perms['can_finalize']) && !$isFinalized;
        $canEditRemark = ($canEditSup || $canEditExam) && !$isFinalized;

        $statusLabel = $isFinalized
            ? 'Đã chốt điểm (FINALIZED)'
            : ($isFlagged ? 'Cảnh báo lệch điểm (> 2.0)' : 'Đang mở chấm điểm');
        $statusClass = $isFinalized
            ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400/30'
            : ($isFlagged ? 'bg-rose-500/20 text-rose-200 border-rose-400/30' : 'bg-indigo-500/20 text-indigo-200 border-indigo-400/30');

        $modeLabel = $isDual
            ? '2 Giảng viên Độc lập (DUAL_EXAMINER)'
            : '1 Giảng viên Phụ trách (SUPERVISOR_ONLY)';

        $configJson = json_encode([
            'regId' => $regId,
            'mode' => $mode,
            'supWeight' => $supWeight,
            'examWeight' => $examWeight,
            'canEditSup' => $canEditSup,
            'canEditExam' => $canEditExam,
            'canEditAdj' => $canEditAdj,
            'canFinalize' => $canFinalize,
            'isFinalized' => $isFinalized,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);

        $baseUrl = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
        $tailwindHref = htmlspecialchars($baseUrl . '/assets/css/tailwind-compiled.css', ENT_QUOTES, 'UTF-8');
        $fontsHref = htmlspecialchars($baseUrl . '/assets/css/fonts.css', ENT_QUOTES, 'UTF-8');

        ob_start();
        ?>
<!doctype html>
<html lang="vi" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chấm điểm Đồ án Học phần #<?= $regId ?> — Smart-Thesis</title>
    <link rel="stylesheet" href="<?= $tailwindHref ?>">
    <link rel="stylesheet" href="<?= $fontsHref ?>">
    <style>
        body { font-family: "Inter", system-ui, -apple-system, sans-serif; }
        h1, h2, h3, .font-headline { font-family: "Plus Jakarta Sans", "Inter", system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-full text-slate-800 antialiased">
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <nav class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-slate-400">
            <a href="course_sections.php?section_id=<?= $sectionId ?>&amp;tab=grading" class="hover:text-indigo-600 flex items-center gap-1.5 no-underline text-slate-600">
                <span class="material-symbols-outlined text-[18px]">layers</span>
                <span>Lớp Đồ án Học phần</span>
            </a>
            <span>/</span>
            <span class="text-slate-800">Phiếu chấm #<?= $regId ?></span>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="course_sections.php?section_id=<?= $sectionId ?>&amp;tab=grading" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold uppercase tracking-wider no-underline flex items-center gap-1.5 shadow-sm">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Về Bảng điểm Lớp HP</span>
            </a>
            <a href="students.php?track=course_project" class="px-4 py-2 rounded-xl bg-slate-900 text-white hover:bg-indigo-600 text-xs font-bold uppercase tracking-wider no-underline flex items-center gap-1.5 shadow-sm">
                <span class="material-symbols-outlined text-[16px]">groups</span>
                <span>Danh sách SV</span>
            </a>
        </div>
    </nav>

    <!-- North Star Dark Card -->
    <section class="bg-slate-900 text-white rounded-[2.5rem] p-7 sm:p-10 shadow-2xl relative overflow-hidden border border-slate-800">
        <div class="absolute -right-16 -top-16 w-64 h-64 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-white/10 text-indigo-200 border border-white/15">
                        <?= htmlspecialchars((string)($reg['course_code'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> · <?= htmlspecialchars((string)($reg['section_code'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </span>
                    <?php if (!empty($reg['group_code'])): ?>
                        <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-indigo-500/20 text-indigo-200 border border-indigo-400/30">
                            Nhóm <?= htmlspecialchars((string)$reg['group_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= !empty($reg['group_name']) ? ' — ' . htmlspecialchars((string)$reg['group_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '' ?>
                        </span>
                    <?php else: ?>
                        <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-slate-800 text-slate-300 border border-slate-700">
                            Cá nhân
                        </span>
                    <?php endif; ?>
                    <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider border <?= $statusClass ?>">
                        <?= htmlspecialchars($statusLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight leading-snug font-headline m-0">
                    <?= htmlspecialchars((string)($reg['topic_title'] ?? 'Đồ án học phần'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </h1>
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-300 font-medium">
                    <span><strong>Học phần:</strong> <?= htmlspecialchars((string)($reg['course_name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                    <span><strong>Chế độ chấm:</strong> <?= htmlspecialchars($modeLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                    <span><strong>Tỷ trọng:</strong> GVHD <?= number_format($supWeight * 100, 0) ?>%<?= $isDual ? ' · GVPB ' . number_format($examWeight * 100, 0) . '%' : '' ?></span>
                </div>
            </div>
            <div class="bg-white/5 border border-white/10 rounded-3xl px-7 py-5 text-center shrink-0 min-w-[190px]">
                <p class="text-[10px] font-black uppercase tracking-[0.2em] text-indigo-300 mb-1">Điểm nền nhóm</p>
                <div id="cp-group-base-preview" class="text-4xl font-black tracking-tight tabular-nums text-white"><?= htmlspecialchars($baseScore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                <p class="text-[11px] text-slate-400 mt-1">Thang điểm 0.00 – 10.00</p>
            </div>
        </div>
    </section>

    <div id="cp-discrepancy-banner" class="<?= $isFlagged ? '' : 'hidden ' ?>bg-rose-50 border border-rose-200 rounded-2xl p-4 sm:p-5 flex items-start gap-3 text-rose-900 text-xs sm:text-sm">
        <span class="material-symbols-outlined text-rose-600 text-2xl shrink-0">warning</span>
        <div>
            <p class="font-black uppercase tracking-wide mb-1">Cảnh báo chênh lệch điểm vượt quá 2.00 điểm (FLAGGED)</p>
            <p class="text-rose-800 m-0">Điểm GV hướng dẫn và GV vấn đáp đang lệch nhau hơn 2.00 điểm. Cần nhập ghi chú giải trình trước khi chốt điểm chính thức.</p>
        </div>
    </div>

    <form id="cp-grading-form" class="space-y-6">
        <input type="hidden" name="csrf_token" id="cp-csrf-token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <input type="hidden" name="registration_id" id="cp-registration-id" value="<?= $regId ?>">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Component Scores & Remarks -->
            <div class="lg:col-span-5 bg-white rounded-[2.5rem] p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-black text-slate-900 font-headline m-0">Điểm thành phần</h2>
                        <p class="text-xs text-slate-400 mt-0.5 m-0">Phân tách thẩm quyền GVHD / GVPB</p>
                    </div>
                    <span class="material-symbols-outlined text-indigo-600">grading</span>
                </div>

                <div class="space-y-4">
                    <label class="block">
                        <span class="text-xs font-black uppercase tracking-wider text-slate-600 block mb-1.5">
                            Điểm GV Hướng dẫn (<?= number_format($supWeight * 100, 0) ?>%)
                        </span>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            max="10"
                            id="cp-supervisor-score"
                            name="supervisor_score"
                            value="<?= htmlspecialchars($supScore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            <?= $canEditSup ? '' : 'disabled' ?>
                            placeholder="0.00 - 10.00"
                            class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm font-bold tabular-nums focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none disabled:bg-slate-100 disabled:text-slate-500"
                        >
                        <span class="text-[11px] text-slate-400 mt-1 block">GVHD: <?= htmlspecialchars((string)($reg['lecturer_name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                    </label>

                    <?php if ($isDual): ?>
                        <label class="block">
                            <span class="text-xs font-black uppercase tracking-wider text-slate-600 block mb-1.5">
                                Điểm GV Vấn đáp / Phản biện (<?= number_format($examWeight * 100, 0) ?>%)
                            </span>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                max="10"
                                id="cp-examiner-score"
                                name="examiner_score"
                                value="<?= htmlspecialchars($examScore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                <?= $canEditExam ? '' : 'disabled' ?>
                                placeholder="0.00 - 10.00"
                                class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm font-bold tabular-nums focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none disabled:bg-slate-100 disabled:text-slate-500"
                            >
                            <span class="text-[11px] text-slate-400 mt-1 block">GVPB: <?= htmlspecialchars((string)($reg['examiner_name'] ?? 'Chưa phân công'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                        </label>
                    <?php endif; ?>

                    <label class="block">
                        <span class="text-xs font-black uppercase tracking-wider text-slate-600 block mb-1.5">
                            Nhận xét chuyên môn
                        </span>
                        <textarea
                            id="cp-remark"
                            name="remark"
                            rows="3"
                            maxlength="5000"
                            <?= $canEditRemark ? '' : 'disabled' ?>
                            placeholder="Nhận xét về kết quả thực hiện của nhóm / sinh viên..."
                            class="w-full rounded-2xl border border-slate-200 p-3.5 text-xs font-medium leading-relaxed focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none disabled:bg-slate-100 disabled:text-slate-500"
                        ><?= htmlspecialchars((string)($reg['council_remark'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                    </label>

                    <?php if ($isDual): ?>
                        <label class="block">
                            <span class="text-xs font-black uppercase tracking-wider text-rose-600 block mb-1.5">
                                Giải trình chênh lệch (bắt buộc nếu lệch &gt; 2.0 khi chốt)
                            </span>
                            <textarea
                                id="cp-discrepancy-note"
                                name="discrepancy_note"
                                rows="2"
                                maxlength="2000"
                                <?= $canEditSup ? '' : 'disabled' ?>
                                placeholder="Nhập lý do thống nhất điểm khi chênh lệch > 2.00..."
                                class="w-full rounded-2xl border border-slate-200 p-3.5 text-xs font-medium leading-relaxed focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 outline-none disabled:bg-slate-100 disabled:text-slate-500"
                            ></textarea>
                        </label>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Individual Member Adjustments -->
            <div class="lg:col-span-7 bg-white rounded-[2.5rem] p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-black text-slate-900 font-headline m-0">Phân hóa điểm thành viên</h2>
                        <p class="text-xs text-slate-400 mt-0.5 m-0">Điều chỉnh cá nhân trong khoảng [-3.00, +3.00]; điểm cuối được kẹp [0.00, 10.00]</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">
                        <?= count($members) ?> thành viên
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <th class="py-3 pr-3">Sinh viên</th>
                                <th class="py-3 px-2 text-center">Vai trò</th>
                                <th class="py-3 px-2 text-center">Điều chỉnh (+/-)</th>
                                <th class="py-3 pl-2 text-right">Điểm tổng kết</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($members as $m):
                                $mRegId = (int)($m['registration_id'] ?? 0);
                                $mAdj = $m['individual_adjustment'] !== null ? number_format((float)$m['individual_adjustment'], 2, '.', '') : '0.00';
                                $mFinal = $m['final_score'] !== null ? number_format((float)$m['final_score'], 2, '.', '') : '---';
                                $mRole = (string)($m['group_role'] ?? 'member');
                            ?>
                                <tr>
                                    <td class="py-4 pr-3">
                                        <div class="font-bold text-slate-900"><?= htmlspecialchars((string)($m['student_name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                                        <div class="text-[11px] text-slate-400 tabular-nums"><?= htmlspecialchars((string)($m['student_code'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> · #<?= $mRegId ?></div>
                                    </td>
                                    <td class="py-4 px-2 text-center">
                                        <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase <?= $mRole === 'leader' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' ?>">
                                            <?= $mRole === 'leader' ? 'Nhóm trưởng' : 'Thành viên' ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-2 text-center">
                                        <input
                                            type="number"
                                            step="0.25"
                                            min="-3"
                                            max="3"
                                            data-reg-id="<?= $mRegId ?>"
                                            class="cp-adj-input w-24 text-center rounded-xl border border-slate-200 px-2.5 py-2 font-bold tabular-nums focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none disabled:bg-slate-100"
                                            value="<?= htmlspecialchars($mAdj, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                            <?= $canEditAdj ? '' : 'disabled' ?>
                                        >
                                    </td>
                                    <td class="py-4 pl-2 text-right">
                                        <span data-final-for="<?= $mRegId ?>" class="cp-member-final inline-flex items-center justify-center min-w-[3.5rem] px-3 py-1.5 rounded-xl bg-slate-900 text-white font-black tabular-nums">
                                            <?= htmlspecialchars($mFinal, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <p id="cp-status-message" role="status" class="text-xs font-bold text-slate-500 m-0"></p>
                    <div class="flex flex-wrap items-center gap-3">
                        <?php if (!$isFinalized && ($canEditSup || $canEditExam)): ?>
                            <button type="button" id="cp-save-draft-btn" class="px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black uppercase tracking-wider shadow-md transition-all cursor-pointer border-none">
                                Lưu điểm nháp
                            </button>
                        <?php endif; ?>
                        <?php if ($canFinalize): ?>
                            <button type="button" id="cp-finalize-btn" class="px-5 py-3 rounded-2xl bg-slate-900 hover:bg-emerald-600 text-white text-xs font-black uppercase tracking-wider shadow-md transition-all cursor-pointer border-none">
                                Chốt điểm &amp; Hoàn tất học phần
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script id="cp-grading-config" type="application/json"><?= $configJson ?></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const cfgNode = document.getElementById('cp-grading-config');
    if (!cfgNode) return;
    const cfg = JSON.parse(cfgNode.textContent || '{}');

    const supInput = document.getElementById('cp-supervisor-score');
    const examInput = document.getElementById('cp-examiner-score');
    const remarkInput = document.getElementById('cp-remark');
    const noteInput = document.getElementById('cp-discrepancy-note');
    const basePreview = document.getElementById('cp-group-base-preview');
    const discrepancyBanner = document.getElementById('cp-discrepancy-banner');
    const statusMsg = document.getElementById('cp-status-message');
    const saveDraftBtn = document.getElementById('cp-save-draft-btn');
    const finalizeBtn = document.getElementById('cp-finalize-btn');
    const adjInputs = Array.from(document.querySelectorAll('.cp-adj-input'));

    function computePreview() {
        const supRaw = supInput ? supInput.value.trim() : '';
        const examRaw = examInput ? examInput.value.trim() : '';
        const supVal = supRaw === '' ? null : Number(supRaw);
        const examVal = examRaw === '' ? null : Number(examRaw);

        let base = null;
        if (cfg.mode === 'SUPERVISOR_ONLY') {
            if (supVal !== null && Number.isFinite(supVal)) {
                base = Math.round(supVal * 100) / 100;
            }
        } else {
            if (supVal !== null && examVal !== null && Number.isFinite(supVal) && Number.isFinite(examVal)) {
                base = Math.round((supVal * cfg.supWeight + examVal * cfg.examWeight) * 100) / 100;
            }
        }

        if (basePreview) {
            basePreview.textContent = base === null ? 'Chưa tính' : base.toFixed(2);
        }
        if (discrepancyBanner) {
            const flagged = cfg.mode === 'DUAL_EXAMINER' && supVal !== null && examVal !== null && Math.abs(supVal - examVal) > 2.0;
            discrepancyBanner.classList.toggle('hidden', !flagged);
        }

        adjInputs.forEach(function (inp) {
            const regId = inp.getAttribute('data-reg-id');
            const outEl = document.querySelector('[data-final-for="' + regId + '"]');
            if (!outEl) return;
            if (base === null) {
                outEl.textContent = '---';
                return;
            }
            const adj = Number(inp.value || 0);
            const clamped = Math.max(0, Math.min(10, Math.round((base + (Number.isFinite(adj) ? adj : 0)) * 100) / 100));
            outEl.textContent = clamped.toFixed(2);
        });
    }

    if (supInput) supInput.addEventListener('input', computePreview);
    if (examInput) examInput.addEventListener('input', computePreview);
    adjInputs.forEach(function (inp) { inp.addEventListener('input', computePreview); });

    async function submitGrade(finalize) {
        if (finalize && !window.confirm('Xác nhận chốt điểm chính thức cho nhóm/sinh viên này? Sau khi chốt sẽ không thể chỉnh sửa.')) {
            return;
        }

        const payload = {
            csrf_token: document.getElementById('cp-csrf-token')?.value || '',
            registration_id: cfg.regId,
            finalize: Boolean(finalize)
        };

        if (cfg.canEditSup && supInput && supInput.value.trim() !== '') {
            payload.supervisor_score = Number(supInput.value.trim());
        }
        if (cfg.canEditExam && examInput && examInput.value.trim() !== '') {
            payload.examiner_score = Number(examInput.value.trim());
        }
        if (cfg.canEditAdj) {
            payload.individual_adjustments = {};
            adjInputs.forEach(function (inp) {
                const rid = inp.getAttribute('data-reg-id');
                if (rid) {
                    payload.individual_adjustments[rid] = Number(inp.value || 0);
                }
            });
        }
        if (remarkInput && !remarkInput.disabled) {
            payload.remark = remarkInput.value;
        }
        if (noteInput && !noteInput.disabled && noteInput.value.trim() !== '') {
            payload.discrepancy_note = noteInput.value.trim();
        }

        if (statusMsg) {
            statusMsg.textContent = 'Đang lưu điểm...';
            statusMsg.className = 'text-xs font-bold text-indigo-600 m-0';
        }
        if (saveDraftBtn) saveDraftBtn.disabled = true;
        if (finalizeBtn) finalizeBtn.disabled = true;

        try {
            const response = await fetch('../api/lecturer/course_grade.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            if (response.ok && data.ok) {
                if (statusMsg) {
                    statusMsg.textContent = data.message || 'Đã lưu điểm thành công.';
                    statusMsg.className = 'text-xs font-bold text-emerald-600 m-0';
                }
                window.location.reload();
            } else {
                if (statusMsg) {
                    statusMsg.textContent = data.message || data.code || 'Không thể lưu điểm.';
                    statusMsg.className = 'text-xs font-bold text-rose-600 m-0';
                }
            }
        } catch (err) {
            if (statusMsg) {
                statusMsg.textContent = 'Lỗi kết nối máy chủ khi lưu điểm.';
                statusMsg.className = 'text-xs font-bold text-rose-600 m-0';
            }
        } finally {
            if (saveDraftBtn) saveDraftBtn.disabled = false;
            if (finalizeBtn) finalizeBtn.disabled = false;
        }
    }

    if (saveDraftBtn) {
        saveDraftBtn.addEventListener('click', function () { submitGrade(false); });
    }
    if (finalizeBtn) {
        finalizeBtn.addEventListener('click', function () { submitGrade(true); });
    }
});
</script>
</body>
</html>
        <?php
        return (string)ob_get_clean();
    }
}
