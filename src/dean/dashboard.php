<?php

declare(strict_types=1);

/**
 * src/dean/dashboard.php — Academic Decision Intelligence Workspace (DDSS)
 *
 * Unified System Design Language:
 * - Design System v3 (Institutional Ink & Crisp Slate): flat rounded-xl surfaces, Cobalt #1d4ed8 accent, hairline borders.
 * - Typography: Plus Jakarta Sans (font-headline, font-semibold, tracking-tight) + Inter.
 * - Strict Invariants: Role Authorization (Dean), zero mock PRNG calls, CSRF validation, non-authoritative advisory.
 * - Preserves all 6 canonical tab identifiers: funnel, workload, skill_gap, simulation, trust, research.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
use SmartThesis\Modules\Ddss\Presentation\DdssPresentationBridge;

checkRoles(['dean']);

$page_title = 'Trung tâm Điều hành & Hỗ trợ Ra Quyết định Học vụ (DDSS)';
$csrfToken = CsrfManager::generateToken();
$isFixture = DdssPresentationBridge::isFixtureActive();
$currentRoundRow = function_exists('getCurrentRound') ? getCurrentRound() : null;
$active_round_id = (int)($currentRoundRow['id'] ?? 0);
if ($active_round_id <= 0 && isset($conn) && $conn instanceof PDO) {
    $latestRound = $conn->query("SELECT id FROM registration_rounds ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $active_round_id = (int)($latestRound['id'] ?? 0);
}

$lecturerMap = [];
$lecturerMeta = [];
try {
    if (isset($conn) && $conn instanceof PDO) {
        $stmt = $conn->query("SELECT id, full_name, academic_rank, department FROM users WHERE role = 'lecturer' OR (id BETWEEN 100 AND 299)");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $id = (int)($row['id'] ?? 0);
                $name = trim((string)($row['full_name'] ?? ''));
                $rank = trim((string)($row['academic_rank'] ?? ''));
                $dept = trim((string)($row['department'] ?? ''));
                if ($id > 0 && $name !== '') {
                    $lecturerMap[$id] = $name;
                    $lecturerMeta[$id] = [
                        'name' => $name,
                        'rank' => $rank,
                        'department' => $dept,
                    ];
                }
            }
        }
    }
} catch (\Throwable) {
    $lecturerMap = [];
    $lecturerMeta = [];
}

$supSupportMetrics = [];
try {
    $supDashboard = \SmartThesis\Modules\SupervisionSupport\Presentation\SupervisionSupportBridge::managementDashboard($active_round_id > 0 ? $active_round_id : null);
    $supSupportMetrics = $supDashboard['metrics'] ?? [];
} catch (\Throwable) {
    $supSupportMetrics = [];
}

$cpHealthReport = ['sections' => [], 'summary' => []];
try {
    $deanActorId = (int)currentUser();
    if ($deanActorId > 0) {
        $cpHealthReport = DdssPresentationBridge::courseSectionHealthReport($deanActorId, $active_round_id > 0 ? $active_round_id : null);
    }
} catch (\Throwable) {
    $cpHealthReport = ['sections' => [], 'summary' => []];
}
$cpSections = is_array($cpHealthReport['sections'] ?? null) ? $cpHealthReport['sections'] : [];
$cpSummary = is_array($cpHealthReport['summary'] ?? null) ? $cpHealthReport['summary'] : [];

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<style>
:root {
    --dss-bg-canvas: #f8f9fb;
    --dss-bg-surface: #ffffff;
    --dss-bg-subtle: #f1f4f9;
    --dss-border: rgba(15, 23, 42, 0.08);
    --dss-border-subtle: rgba(15, 23, 42, 0.06);
    --dss-text-primary: #0f172a;
    --dss-text-secondary: #334155;
    --dss-text-muted: #64748b;
    --dss-accent: #1d4ed8;
    --dss-accent-hover: #1e40af;
}
html.dark {
    --dss-bg-canvas: #0f1117;
    --dss-bg-surface: #151922;
    --dss-bg-subtle: #1d2330;
    --dss-border: rgba(241, 245, 249, 0.08);
    --dss-border-subtle: rgba(241, 245, 249, 0.06);
    --dss-text-primary: #f8fafc;
    --dss-text-secondary: #cbd5e1;
    --dss-text-muted: #94a3b8;
    --dss-accent: #60a5fa;
    --dss-accent-hover: #3b82f6;
}

#ddssMain .hidden { display: none !important; }
#ddssMain {
    color: var(--dss-text-primary);
    max-width: 100%;
}

#ddssMain h1,
#ddssMain h2,
#ddssMain h3,
#ddssMain h4 {
    font-family: var(--font-headline);
    font-weight: 600;
    letter-spacing: -0.02em;
    font-synthesis-weight: none;
}

/* Dynamic DDSS Cards & Tiles */
.ddss-card {
    padding: 1.25rem;
    border: 1px solid var(--dss-border);
    border-radius: 12px;
    background: var(--dss-bg-surface);
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    transition: border-color 0.18s cubic-bezier(0.22, 1, 0.36, 1);
}
.ddss-card:hover {
    border-color: rgba(15, 23, 42, 0.16);
}
html.dark .ddss-card:hover {
    border-color: rgba(241, 245, 249, 0.16);
}
.ddss-card h3,
.ddss-card h4,
.ddss-card h5 {
    color: var(--dss-text-primary);
    font-weight: 600;
}
.ddss-card p {
    color: var(--dss-text-secondary);
}

/* Dynamic Metrics & Notes */
.ddss-metric {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    padding: 0.85rem 1rem;
    border-radius: 8px;
    background: var(--dss-bg-subtle);
    border: 1px solid var(--dss-border);
}
.ddss-label {
    font-size: 0.75rem;
    font-weight: 500;
    text-transform: none;
    letter-spacing: 0;
    color: var(--dss-text-muted);
}
.ddss-metric strong {
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--dss-text-primary);
    font-variant-numeric: tabular-nums;
}
.ddss-metric strong[data-state="unknown"] {
    font-size: 0.875rem;
    font-weight: 500;
    font-style: normal;
    color: var(--dss-text-muted);
}
.ddss-note {
    font-size: 0.8125rem;
    line-height: 1.55;
    color: var(--dss-text-secondary);
    font-weight: 400;
    margin: 0;
    overflow-wrap: anywhere;
}
.ddss-note-advisory,
.ddss-note-warn {
    padding: 0.75rem 1rem;
    border-radius: 8px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #92400e;
    font-weight: 500;
}
.ddss-note-ok {
    padding: 0.75rem 1rem;
    border-radius: 8px;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #065f46;
    font-weight: 500;
}
.ddss-note-info {
    padding: 0.75rem 1rem;
    border-radius: 8px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1d4ed8;
    font-weight: 500;
}
.ddss-note-danger {
    padding: 0.75rem 1rem;
    border-radius: 8px;
    background: #fff1f2;
    border: 1px solid #fecdd3;
    color: #9f1239;
    font-weight: 500;
}
html.dark .ddss-note-advisory,
html.dark .ddss-note-warn {
    background: rgba(245, 158, 11, 0.14);
    border-color: rgba(245, 158, 11, 0.32);
    color: #fcd34d;
}
html.dark .ddss-note-ok {
    background: rgba(16, 185, 129, 0.14);
    border-color: rgba(16, 185, 129, 0.32);
    color: #6ee7b7;
}
html.dark .ddss-note-info {
    background: rgba(59, 130, 246, 0.14);
    border-color: rgba(96, 165, 250, 0.32);
    color: #93c5fd;
}
html.dark .ddss-note-danger {
    background: rgba(244, 63, 94, 0.14);
    border-color: rgba(244, 63, 94, 0.32);
    color: #fda4af;
}

/* Progress Charts & Skill Bars */
.ddss-chart {
    width: 100%;
    display: flex;
    align-items: center;
}
.ddss-chart progress {
    width: 100%;
    height: 0.5rem;
    appearance: none;
    -webkit-appearance: none;
    border: none;
    border-radius: 6px;
    background: var(--dss-bg-subtle);
    overflow: hidden;
}
.ddss-chart progress::-webkit-progress-bar {
    background: var(--dss-bg-subtle);
    border-radius: 6px;
}
html.dark .ddss-chart progress,
html.dark .ddss-chart progress::-webkit-progress-bar {
    background: #1d2330;
}
.ddss-chart progress::-webkit-progress-value {
    background: var(--dss-accent);
    border-radius: 6px;
    transition: width 0.25s cubic-bezier(0.22, 1, 0.36, 1);
}
.ddss-chart progress::-moz-progress-bar {
    background: var(--dss-accent);
    border-radius: 6px;
}
.ddss-chart.ddss-progress-ok progress::-webkit-progress-value { background: #10b981; }
.ddss-chart.ddss-progress-ok progress::-moz-progress-bar { background: #10b981; }
.ddss-chart.ddss-progress-warn progress::-webkit-progress-value { background: #f59e0b; }
.ddss-chart.ddss-progress-warn progress::-moz-progress-bar { background: #f59e0b; }
.ddss-chart.ddss-progress-danger progress::-webkit-progress-value { background: #ef4444; }
.ddss-chart.ddss-progress-danger progress::-moz-progress-bar { background: #ef4444; }

.ddss-bar-track {
    width: 100%;
    height: 0.5rem;
    border-radius: 6px;
    background: var(--dss-bg-subtle);
    overflow: hidden;
}
.ddss-bar-fill {
    height: 100%;
    border-radius: 6px;
    background: var(--dss-accent);
    transition: width 0.25s cubic-bezier(0.22, 1, 0.36, 1);
}

/* Comparison Grid & Primary Action */
.ddss-comparison {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1.25rem;
    align-items: stretch;
}
.ddss-action {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.625rem 1.125rem;
    border-radius: 8px;
    background: #1d4ed8;
    color: #ffffff !important;
    font-size: 0.75rem;
    font-weight: 500;
    text-transform: none;
    letter-spacing: 0;
    text-decoration: none !important;
    border: none;
    cursor: pointer;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
    transition: background-color 0.18s cubic-bezier(0.22, 1, 0.36, 1);
}
html.dark .ddss-action {
    background: #1d4ed8;
}
.ddss-action:hover {
    background: #1e40af;
}

/* Raw JSON Evidence Accordion */
#ddssMain details.ddss-raw {
    margin-top: 0.75rem;
    border: 1px solid var(--dss-border);
    border-radius: 10px;
    background: var(--dss-bg-subtle);
    padding: 0.65rem 1rem;
}
#ddssMain details.ddss-raw > summary {
    cursor: pointer;
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--dss-text-secondary);
    text-transform: none;
    letter-spacing: 0;
}
#ddssMain details > pre {
    margin-top: 0.75rem;
    padding: 1rem;
    max-height: 20rem;
    overflow: auto;
    border-radius: 8px;
    background: #0f172a;
    color: #e2e8f0;
    font-size: 0.75rem;
    line-height: 1.5;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}

/* Executive Segmented Tab Bar */
#ddssMain [role=tablist] {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    max-width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    padding: 0.25rem;
    background: var(--dss-bg-subtle);
    border: 1px solid var(--dss-border);
    border-radius: 10px;
    box-shadow: none;
}
html.dark #ddssMain [role=tablist] {
    background: #151922;
    box-shadow: none;
}
#ddssMain [role=tab] {
    flex: 0 0 auto;
    white-space: nowrap;
    padding: 0.5rem 0.9rem;
    min-height: 36px;
    border-radius: 8px;
    font-size: 0.8125rem;
    font-weight: 500;
    letter-spacing: 0;
    cursor: pointer;
    transition: background-color 0.18s cubic-bezier(0.22, 1, 0.36, 1), color 0.18s cubic-bezier(0.22, 1, 0.36, 1);
    color: var(--dss-text-muted);
    background: transparent;
    border: none;
    outline: none;
}
#ddssMain [role=tab][aria-selected=true] {
    background: var(--dss-bg-surface);
    color: var(--dss-accent);
    font-weight: 600;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
}
html.dark #ddssMain [role=tab][aria-selected=true] {
    background: #1d2330;
    color: #60a5fa;
}
#ddssMain [role=tab][aria-selected=false]:hover {
    color: var(--dss-text-primary);
    background: rgba(15, 23, 42, 0.04);
}
html.dark #ddssMain [role=tab][aria-selected=false]:hover {
    background: rgba(241, 245, 249, 0.06);
}
#ddssMain [role=tab]:focus-visible {
    box-shadow: 0 0 0 2px rgba(29, 78, 216, 0.35);
}

/* Sub-filter pills */
.ddss-filter-pill {
    padding: 0.45rem 0.85rem;
    min-height: 36px;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 500;
    text-transform: none;
    letter-spacing: 0;
    color: var(--dss-text-secondary);
    background: var(--dss-bg-subtle);
    border: 1px solid var(--dss-border);
    cursor: pointer;
    transition: border-color 0.18s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.18s cubic-bezier(0.22, 1, 0.36, 1);
    white-space: nowrap;
}
.ddss-filter-pill:hover {
    color: var(--dss-text-primary);
    border-color: rgba(15, 23, 42, 0.18);
}
.ddss-filter-pill[data-active="true"] {
    background: var(--dss-bg-surface);
    color: var(--dss-accent);
    font-weight: 600;
    border-color: var(--dss-accent);
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
}
html.dark .ddss-filter-pill[data-active="true"] {
    background: #1d2330;
    color: #60a5fa;
    border-color: #60a5fa;
}

/* Table Formatting */
.ddss-table-wrapper {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: 12px;
    border: 1px solid var(--dss-border);
    background: var(--dss-bg-surface);
}
#ddssMain table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}
#ddssMain caption {
    text-align: left;
    font-weight: 600;
    font-size: 0.875rem;
    padding: 0.85rem 1.25rem;
    color: var(--dss-text-primary);
    background: var(--dss-bg-subtle);
    border-bottom: 1px solid var(--dss-border);
}
#ddssMain th,
#ddssMain td {
    padding: 0.75rem 0.9rem;
    border-bottom: 1px solid var(--dss-border-subtle);
    text-align: left;
    font-size: 0.8125rem;
    vertical-align: middle;
    color: var(--dss-text-primary);
}
#ddssMain th {
    font-size: 0.75rem;
    text-transform: none;
    letter-spacing: 0;
    font-weight: 600;
    color: var(--dss-text-muted);
    background-color: var(--dss-bg-subtle);
    white-space: nowrap;
}
#ddssMain tbody tr:hover td {
    background-color: var(--dss-bg-subtle);
}

/* System Badges */
.dss-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.2rem 0.6rem;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 500;
    letter-spacing: 0;
    text-transform: none;
    max-width: 100%;
    white-space: normal;
}
.dss-badge-neutral { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }
.dss-badge-info { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.dss-badge-warn { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
.dss-badge-danger { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
.dss-badge-ok { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
html.dark .dss-badge-neutral { background: #1d2330; color: #cbd5e1; border-color: rgba(241, 245, 249, 0.12); }
html.dark .dss-badge-info { background: rgba(59, 130, 246, 0.16); color: #93c5fd; border-color: rgba(96, 165, 250, 0.32); }
html.dark .dss-badge-warn { background: rgba(245, 158, 11, 0.16); color: #fcd34d; border-color: rgba(245, 158, 11, 0.32); }
html.dark .dss-badge-danger { background: rgba(244, 63, 94, 0.16); color: #fda4af; border-color: rgba(244, 63, 94, 0.32); }
html.dark .dss-badge-ok { background: rgba(16, 185, 129, 0.16); color: #6ee7b7; border-color: rgba(16, 185, 129, 0.32); }

/* Decision Queue & Balanced Inspector Grid */
.dss-decision-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
    gap: 1.25rem;
    align-items: start;
}
.dss-decision-item {
    padding: 1rem 1.125rem;
    border: 1px solid var(--dss-border);
    border-left: 3px solid var(--dss-text-muted);
    border-radius: 12px;
    background: var(--dss-bg-surface);
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
    transition: border-color 0.18s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.18s cubic-bezier(0.22, 1, 0.36, 1);
}
.dss-decision-item:hover {
    border-color: rgba(15, 23, 42, 0.18);
    border-left-color: var(--dss-accent);
}
.dss-decision-item[data-active="true"] {
    background: #eff6ff;
    border-color: #bfdbfe;
    border-left-color: #1d4ed8;
    box-shadow: none;
}
html.dark .dss-decision-item[data-active="true"] {
    background: rgba(59, 130, 246, 0.14);
    border-color: rgba(96, 165, 250, 0.35);
    border-left-color: #60a5fa;
}
.dss-explain-dl {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
    gap: 0.75rem;
    margin: 0;
}
.dss-explain-row {
    padding: 0.75rem 0.9rem;
    background: var(--dss-bg-surface);
    border: 1px solid var(--dss-border);
    border-radius: 8px;
}
.dss-explain-dt {
    font-size: 0.75rem;
    font-weight: 500;
    text-transform: none;
    letter-spacing: 0;
    color: var(--dss-text-muted);
}
.dss-explain-dd {
    font-size: 0.8125rem;
    color: var(--dss-text-primary);
    font-weight: 600;
    margin: 0.25rem 0 0;
    line-height: 1.45;
}

/* Workload & Simulation Grids */
#workloadSummaryCards {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}
#ddssMain .ddss-workload-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr);
    gap: 1.25rem;
    align-items: start;
}
.ddss-sim-quota-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 0.85rem;
    max-height: 430px;
    overflow-y: auto;
    padding: 0.25rem;
}

.animate-entrance { animation: entrance 0.18s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
@keyframes entrance { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

@media (prefers-reduced-motion: reduce) {
    .animate-entrance { animation: none !important; opacity: 1 !important; transform: none !important; }
    * { scroll-behavior: auto !important; }
}

@media (max-width: 1024px) {
    #ddssMain .ddss-workload-layout,
    .dss-decision-grid,
    .ddss-comparison {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>

<div id="ddssMain" class="max-w-[1440px] mx-auto w-full px-3 sm:px-5 lg:px-6 space-y-6 pb-12 min-w-0 animate-entrance">

    <!-- 1. EXECUTIVE HEADER & ACTION TOOLBAR -->
    <header class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 pt-1">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-primary dark:text-blue-400 mb-1">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">hub</span>
                <span>Hệ thống hỗ trợ ra quyết định học vụ (DDSS)</span>
                <span id="ddssSourceBadge" class="dss-badge dss-badge-neutral ml-1">Đang kết nối</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">Trung tâm điều hành học vụ</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-normal text-xs sm:text-sm max-w-3xl mb-0">
                Theo dõi 6 giai đoạn tiến độ, cân đối tải giảng viên &amp; hội đồng, rà soát kỹ năng và mô phỏng kịch bản chính sách (chỉ mang tính tham khảo điều hành).
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <button id="ddssResetFilters" type="button" class="px-3.5 py-2 min-h-[2.5rem] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors flex items-center gap-2 text-xs shadow-sm outline-none cursor-pointer">
                <span class="material-symbols-outlined text-[17px]">restart_alt</span>
                <span>Đặt lại</span>
            </button>
            <button id="ddssRefreshBtn" type="button" onclick="DDSSDashboard.loadCurrentTab()" class="st-btn-primary px-4 py-2 min-h-[2.5rem] bg-primary text-white font-medium rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2 text-xs shadow-sm border-none outline-none cursor-pointer">
                <span id="ddssRefreshIcon" class="material-symbols-outlined text-[17px]">refresh</span>
                <span>Làm mới</span>
            </button>
        </div>
    </header>

    <!-- 2. COMPACT SCOPE & FILTER CAPSULE -->
    <div id="ddssFilters" role="region" aria-label="Bộ lọc phạm vi học vụ" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 sm:p-5 rounded-xl shadow-sm space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="dss-filter-group">
                <label for="ddssContext" class="text-xs font-medium text-slate-600 dark:text-slate-300 block mb-1.5">Khoa / Đợt học vụ</label>
                <select id="ddssContext" aria-label="Khoa và đợt học vụ" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
                    <option value="">Đang tải danh sách đợt học vụ…</option>
                </select>
            </div>
            <div class="dss-filter-group">
                <label for="ddssWorkTypeFilter" class="text-xs font-medium text-slate-600 dark:text-slate-300 block mb-1.5">Loại hình học phần</label>
                <select id="ddssWorkTypeFilter" aria-label="Loại hình học vụ" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
                    <option value="ALL_SUPPORTED">Tất cả (Khóa luận &amp; Thực tập)</option>
                    <option value="GRADUATION_PROJECT">Khóa luận tốt nghiệp</option>
                    <option value="GRADUATION_INTERNSHIP">Thực tập doanh nghiệp</option>
                    <option value="COURSE_PROJECT">Đồ án môn học</option>
                </select>
            </div>
            <div class="dss-filter-group">
                <label for="ddssStageFilter" class="text-xs font-medium text-slate-600 dark:text-slate-300 block mb-1.5">Giai đoạn quy trình</label>
                <select id="ddssStageFilter" aria-label="Cửa quy trình học vụ" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors">
                    <option value="ALL">Tất cả 6 giai đoạn</option>
                    <option value="topic_approval">1. Duyệt đề tài</option>
                    <option value="student_topic_matching">2. Đăng ký &amp; phân công GVHD</option>
                    <option value="proposal_submission">3. Nộp đề cương</option>
                    <option value="enterprise_internship">4. Thực tập doanh nghiệp</option>
                    <option value="pre_defense_eligibility">5. Xét điều kiện bảo vệ</option>
                    <option value="defense_completion">6. Bảo vệ &amp; hoàn tất điểm</option>
                </select>
            </div>
            <div class="dss-filter-group">
                <label for="ddssSearchFilter" class="text-xs font-medium text-slate-600 dark:text-slate-300 block mb-1.5">Tìm kiếm nhanh</label>
                <input id="ddssSearchFilter" type="search" placeholder="Tên giảng viên, kỹ năng hoặc mã hồ sơ…" aria-label="Lọc nhanh giảng viên, kỹ năng hoặc hồ sơ" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-medium text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary transition-colors" />
            </div>
        </div>

        <!-- Live Status & Quick Verification Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500 pt-3 border-t border-slate-100 dark:border-slate-800">
            <div class="flex items-start sm:items-center gap-2 min-w-0 flex-1">
                <span aria-hidden="true" class="material-symbols-outlined text-primary text-[18px] shrink-0">sync_saved_locally</span>
                <span id="ddssStatus" role="status" aria-live="polite" class="font-medium text-slate-600 dark:text-slate-300 leading-relaxed break-words">Đang tải dữ liệu đợt học vụ...</span>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <div id="ddssWorkTypeBanner" class="text-xs font-medium text-primary"></div>
                <a href="<?= BASE_URL ?>/dean/support-cases.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 hover:text-primary text-xs font-medium transition-colors no-underline">
                    <span class="material-symbols-outlined text-[15px]">verified_user</span>
                    <span>Hỗ trợ SV: <?= (int)($supSupportMetrics['active_support_cases'] ?? 0) ?> đang mở · <?= (int)($supSupportMetrics['overdue_contact_requests'] ?? 0) ?> quá hạn</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 3. EXECUTIVE BENTO KPI METRICS (4 CARDS) -->
    <div class="st-kpi-grid st-kpi-grid-4" role="region" aria-label="Chỉ số vận hành trọng tâm">
        <!-- Card 1: Students -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 border-l-4 border-l-primary shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-lg bg-blue-50 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">school</span>
                </div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Sinh viên tham gia</p>
            </div>
            <div class="flex items-baseline gap-2">
                <span id="kpiTotalStudents" class="text-3xl font-semibold text-slate-900 dark:text-white tracking-tight tabular-nums font-sans">—</span>
                <span class="text-xs text-slate-400 font-medium">SV</span>
            </div>
            <p id="kpiRegistrationCount" class="text-xs text-primary font-medium mt-2 mb-0">Đang đồng bộ dữ liệu học vụ…</p>
        </div>

        <!-- Card 2: Topics -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">menu_book</span>
                </div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Đề tài trong đợt</p>
            </div>
            <div class="flex items-baseline gap-2">
                <span id="kpiTotalTopics" class="text-3xl font-semibold text-emerald-600 tracking-tight tabular-nums font-sans">—</span>
                <span class="text-xs text-slate-400 font-medium">Đề tài</span>
            </div>
            <p id="kpiTopicsMeta" class="text-xs text-emerald-700 font-medium mt-2 mb-0">Đang tải tỷ lệ xét duyệt…</p>
        </div>

        <!-- Card 3: Lecturers -->
        <div class="st-kpi-card bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm" data-kpi-card>
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">supervisor_account</span>
                </div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0">Giảng viên tham gia</p>
            </div>
            <div class="flex items-baseline gap-2">
                <span id="kpiTotalLecturers" class="text-3xl font-semibold text-slate-900 dark:text-white tracking-tight tabular-nums font-sans">—</span>
                <span class="text-xs text-slate-400 font-medium">GV</span>
            </div>
            <p id="kpiLecturersMeta" class="text-xs text-slate-500 font-normal mt-2 mb-0">Hướng dẫn &amp; hội đồng chấm</p>
        </div>

        <!-- Card 4: SLA / Deadline (North Star Dark Card) -->
        <div class="st-kpi-card bg-slate-900 p-5 rounded-xl border border-slate-800 text-white shadow-sm" data-kpi-card>
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-medium text-slate-400 m-0">Giám sát tiến độ hạn nộp</p>
                <span class="material-symbols-outlined text-blue-400 text-[20px]">schedule</span>
            </div>
            <div class="flex items-baseline gap-2 mb-2">
                <span id="kpiAvgSla" class="text-3xl font-semibold tracking-tight tabular-nums font-sans text-white">—</span>
            </div>
            <div class="flex items-center gap-2 text-xs font-normal text-slate-300">
                <span id="kpiSlaDot" class="w-2 h-2 rounded-md bg-emerald-400 shrink-0"></span>
                <span id="kpiSlaMeta">Theo dõi hạn mốc từ nguồn cấu hình</span>
            </div>
        </div>
    </div>

    <!-- 4. STICKY 6-TAB SEGMENTED CONTROL -->
    <div class="flex items-center justify-start sticky top-[4.75rem] lg:top-[5.25rem] z-20 max-w-full min-w-0">
        <div role="tablist" aria-label="Các phân hệ hỗ trợ ra quyết định DDSS" class="no-scrollbar max-w-full">
            <button data-ddss-tab="funnel" role="tab" aria-selected="true" class="flex items-center gap-1.5">
                <span aria-hidden="true" class="material-symbols-outlined text-[17px]">account_tree</span>
                <span>1. Tiến độ 6 bước</span>
            </button>
            <button data-ddss-tab="workload" role="tab" aria-selected="false" class="flex items-center gap-1.5">
                <span aria-hidden="true" class="material-symbols-outlined text-[17px]">badge</span>
                <span>2. Tải GV &amp; Hội đồng</span>
            </button>
            <button data-ddss-tab="skill_gap" role="tab" aria-selected="false" class="flex items-center gap-1.5">
                <span aria-hidden="true" class="material-symbols-outlined text-[17px]">hub</span>
                <span>3. Kỹ năng &amp; Đề tài</span>
            </button>
            <button data-ddss-tab="simulation" role="tab" aria-selected="false" class="flex items-center gap-1.5">
                <span aria-hidden="true" class="material-symbols-outlined text-[17px]">science</span>
                <span>4. Mô phỏng kịch bản</span>
            </button>
            <button data-ddss-tab="trust" role="tab" aria-selected="false" class="flex items-center gap-1.5">
                <span aria-hidden="true" class="material-symbols-outlined text-[17px]">verified</span>
                <span>5. Xuất báo cáo</span>
            </button>
            <button data-ddss-tab="research" role="tab" aria-selected="false" class="flex items-center gap-1.5">
                <span aria-hidden="true" class="material-symbols-outlined text-[17px]">analytics</span>
                <span>6. Đối sánh</span>
            </button>
        </div>
    </div>

    <!-- PANE 1: ACADEMIC PROGRESS, DECISION WORKSPACE & SLA ALERTS (funnel) -->
    <section data-ddss-pane="funnel" class="space-y-6">
        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white tracking-tight font-headline flex items-center gap-2.5 m-0">
                    <span aria-hidden="true" class="material-symbols-outlined text-primary text-[22px]">filter_alt</span>
                    <span>Tiến độ học vụ qua 6 giai đoạn</span>
                </h2>
                <span id="funnelProvenanceBadge" class="dss-badge dss-badge-neutral">
                    Đang cập nhật…
                </span>
            </div>
            <div id="funnelGatesContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <!-- Rendered dynamically via ddss-dashboard.js -->
            </div>
        </div>

        <!-- DECISION & ALERT WORKSPACE (Scoped within Pane 1 so Tab 2-6 appear immediately) -->
        <section id="ddssDecisionWorkspace" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 sm:p-6 shadow-sm space-y-6" aria-label="Danh mục vấn đề cần lưu ý">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
                <div>
                    <h2 class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                        Vấn đề cần lưu ý &amp; đề xuất điều hành
                    </h2>
                    <p class="text-xs sm:text-sm font-normal text-slate-500 dark:text-slate-400 mt-1 mb-0">
                        Tổng hợp trực tiếp từ số liệu các giai đoạn và phân bổ tải giảng viên (không thay thế thẩm quyền phê duyệt chính thức).
                    </p>
                </div>
                <span id="ddssDecisionCountBadge" class="dss-badge dss-badge-info shrink-0">Đang tổng hợp…</span>
            </div>

            <div class="dss-decision-grid">
                <div class="space-y-3">
                    <h3 class="text-xs font-semibold text-slate-600 dark:text-slate-300 m-0">
                        Hạng mục cần rà soát theo bản ghi hiện tại
                    </h3>
                    <div id="ddssDecisionQueue" class="space-y-3">
                        <p class="text-xs text-slate-400">Đang tải dữ liệu đợt học vụ…</p>
                    </div>
                </div>

                <aside id="ddssExplainabilityPanel" class="p-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-800 space-y-3" aria-live="polite">
                    <h3 class="text-xs font-semibold text-primary dark:text-blue-400 m-0">
                        Thông tin chi tiết &amp; hướng xử lý
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed font-normal m-0">
                        Chọn một hạng mục bên trái để xem số liệu cụ thể và đề xuất xử lý cho Ban Chủ nhiệm Khoa.
                    </p>
                </aside>
            </div>

            <details id="ddssSupervisionSupportSection" class="border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 p-4 sm:p-5">
                <summary class="text-xs font-semibold text-slate-900 dark:text-white flex flex-wrap items-center justify-between gap-2 cursor-pointer">
                    <span class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-[18px] text-primary">verified_user</span>
                        <span>Theo dõi hỗ trợ hướng dẫn &amp; phản hồi sinh viên (e-Profile)</span>
                    </span>
                    <span class="text-xs font-medium text-primary">
                        Cần xác minh: <?= (int)($supSupportMetrics['active_support_cases'] ?? 0) ?> &bull; Quá hạn: <?= (int)($supSupportMetrics['overdue_contact_requests'] ?? 0) ?>
                    </span>
                </summary>
                <div class="pt-4 pb-1 space-y-4 border-t border-slate-200 dark:border-slate-700 mt-3">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                            <span class="text-slate-500 block text-xs font-medium mb-1">Hồ sơ đang xử lý</span>
                            <strong class="text-slate-900 dark:text-white text-xl font-semibold tabular-nums"><?= (int)($supSupportMetrics['active_support_cases'] ?? 0) ?></strong>
                        </div>
                        <div class="p-3.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                            <span class="text-slate-500 block text-xs font-medium mb-1">Liên hệ quá hạn (3 ngày)</span>
                            <strong class="text-rose-600 text-xl font-semibold tabular-nums"><?= (int)($supSupportMetrics['overdue_contact_requests'] ?? 0) ?> / <?= (int)($supSupportMetrics['total_contact_requests'] ?? 0) ?></strong>
                        </div>
                        <div class="p-3.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                            <span class="text-slate-500 block text-xs font-medium mb-1">Hồ sơ đã giải quyết</span>
                            <strong class="text-emerald-600 text-xl font-semibold tabular-nums"><?= (int)($supSupportMetrics['resolved_support_cases'] ?? 0) ?></strong>
                        </div>
                        <div class="p-3.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                            <span class="text-slate-500 block text-xs font-medium mb-1">Phiếu đánh giá định kỳ</span>
                            <strong class="text-primary text-xl font-semibold tabular-nums"><?= (int)($supSupportMetrics['total_feedback_submissions'] ?? 0) ?></strong>
                        </div>
                    </div>
                    <div class="flex items-center justify-end pt-1">
                        <a href="<?= BASE_URL ?>/dean/support-cases.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary hover:bg-blue-700 text-white text-xs font-medium transition-colors shadow-sm no-underline">
                            <span>Mở hội đồng xác minh &amp; hỗ trợ sinh viên</span>
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </details>
        </section>

        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-4 shadow-sm">
            <h3 class="text-base font-semibold text-slate-900 dark:text-white tracking-tight font-headline flex items-center gap-2.5 m-0">
                <span aria-hidden="true" class="material-symbols-outlined text-rose-600 text-[20px]">warning</span>
                <span>Danh sách hồ sơ cần lưu ý về hạn nộp &amp; tiến độ</span>
            </h3>
            <div id="atRiskListContainer" class="space-y-4 table-responsive overflow-x-auto no-scrollbar">
                <!-- Rendered dynamically -->
            </div>
        </div>

        <!-- COURSE SECTION RISK MONITORING (ADVISORY) -->
        <div id="ddssCourseProjectRiskCard"
             data-endpoint="<?= htmlE(BASE_URL . '/api/dean/ddss_course_projects.php') ?>"
             data-round-id="<?= (int)$active_round_id ?>"
             class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-primary dark:text-blue-400">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">monitoring</span>
                        <span>Tín hiệu tham khảo · Đồ án học phần tín chỉ</span>
                    </div>
                    <h3 class="text-base sm:text-lg font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                        Giám sát rủi ro lớp đồ án học phần (Advisory)
                    </h3>
                    <p class="text-xs font-normal text-slate-500 dark:text-slate-400 m-0">
                        Tín hiệu vận hành chỉ đọc về sĩ số, đăng ký chờ duyệt, tiến độ báo cáo nhóm (&gt;14 ngày) và chấm điểm cuối kỳ.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <span class="dss-badge dss-badge-warn">Chỉ mang tính tham khảo</span>
                    <button id="ddssCpRefreshBtn" type="button" class="px-3.5 py-2 bg-slate-900 dark:bg-slate-800 hover:bg-primary text-white font-medium rounded-lg text-xs flex items-center gap-1.5 transition-colors border-none cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">refresh</span>
                        <span>Cập nhật lớp học phần</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                <div class="p-4 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-800">
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 block mb-1">Tổng lớp học phần</span>
                    <strong id="ddssCpSummaryTotal" class="text-2xl font-semibold text-slate-900 dark:text-white tabular-nums"><?= (int)($cpSummary['total_sections'] ?? 0) ?></strong>
                </div>
                <div class="p-4 rounded-lg bg-emerald-50/70 border border-emerald-200">
                    <span class="text-xs font-medium text-emerald-700 block mb-1">Ổn định</span>
                    <strong id="ddssCpSummaryOnTrack" class="text-2xl font-semibold text-emerald-700 tabular-nums"><?= (int)($cpSummary['on_track_count'] ?? 0) ?></strong>
                </div>
                <div class="p-4 rounded-lg bg-amber-50/70 border border-amber-200">
                    <span class="text-xs font-medium text-amber-700 block mb-1">Cần lưu ý</span>
                    <strong id="ddssCpSummaryAttention" class="text-2xl font-semibold text-amber-700 tabular-nums"><?= (int)($cpSummary['needs_attention_count'] ?? 0) ?></strong>
                </div>
                <div class="p-4 rounded-lg bg-rose-50/70 border border-rose-200">
                    <span class="text-xs font-medium text-rose-700 block mb-1">Rủi ro cao</span>
                    <strong id="ddssCpSummaryHighRisk" class="text-2xl font-semibold text-rose-700 tabular-nums"><?= (int)($cpSummary['high_risk_count'] ?? 0) ?></strong>
                </div>
            </div>

            <div class="ddss-table-wrapper no-scrollbar">
                <table class="min-w-[680px]">
                    <thead>
                        <tr>
                            <th>Lớp học phần</th>
                            <th>Giảng viên</th>
                            <th>Sĩ số / Nhóm</th>
                            <th>Chờ duyệt</th>
                            <th>Chưa BC / &gt;14 ngày</th>
                            <th>Chưa chấm điểm</th>
                            <th>Mức rủi ro</th>
                            <th>Tín hiệu ghi nhận</th>
                        </tr>
                    </thead>
                    <tbody id="ddssCpTableBody">
                        <?php if (empty($cpSections)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-xs text-slate-500 py-6">
                                    Chưa có lớp đồ án học phần nào trong đợt học vụ đang chọn.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($cpSections as $cpSec): ?>
                                <?php
                                $cpRisk = (string)($cpSec['risk_level'] ?? 'ON_TRACK');
                                $cpBadgeClass = match ($cpRisk) {
                                    'HIGH_RISK' => 'dss-badge dss-badge-danger',
                                    'NEEDS_ATTENTION' => 'dss-badge dss-badge-warn',
                                    default => 'dss-badge dss-badge-ok',
                                };
                                $cpRiskLabel = match ($cpRisk) {
                                    'HIGH_RISK' => 'Rủi ro cao',
                                    'NEEDS_ATTENTION' => 'Cần lưu ý',
                                    default => 'Ổn định',
                                };
                                $cpReasons = is_array($cpSec['reasons'] ?? null) ? $cpSec['reasons'] : [];
                                ?>
                                <tr>
                                    <td>
                                        <div class="font-semibold font-mono text-slate-900 dark:text-white"><?= htmlE((string)($cpSec['section_code'] ?? '')) ?></div>
                                        <div class="text-xs text-slate-500"><span class="font-mono"><?= htmlE((string)($cpSec['course_code'] ?? '')) ?></span> · <?= htmlE((string)($cpSec['course_name'] ?? '')) ?></div>
                                    </td>
                                    <td class="font-medium text-slate-700 dark:text-slate-300"><?= htmlE((string)($cpSec['lecturer_name'] ?? '') !== '' ? (string)$cpSec['lecturer_name'] : 'Chưa phân công') ?></td>
                                    <td class="tabular-nums font-medium">
                                        <?= (int)($cpSec['enrolled_count'] ?? 0) ?>/<?= (int)($cpSec['max_students'] ?? 0) ?> SV
                                        · <?= (int)($cpSec['active_group_count'] ?? 0) ?>/<?= (int)($cpSec['max_groups'] ?? 0) ?> nhóm
                                    </td>
                                    <td class="tabular-nums"><?= (int)($cpSec['pending_registrations'] ?? 0) ?>/<?= (int)($cpSec['total_registrations'] ?? 0) ?></td>
                                    <td class="tabular-nums"><?= (int)($cpSec['groups_without_reports'] ?? 0) ?> / <?= (int)($cpSec['inactive_14d_groups'] ?? 0) ?></td>
                                    <td class="tabular-nums"><?= (int)($cpSec['ungraded_students'] ?? 0) ?></td>
                                    <td><span class="<?= htmlE($cpBadgeClass) ?>"><?= htmlE($cpRiskLabel) ?></span></td>
                                    <td class="text-xs text-slate-600 dark:text-slate-300"><?= htmlE(implode(' ', $cpReasons)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- PANE 2: SUPERVISOR WORKLOAD & COUNCIL ALLOCATION (workload) -->
    <section data-ddss-pane="workload" class="space-y-6 hidden">
        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-4 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Tổng quan khối lượng hướng dẫn &amp; hội đồng
            </h2>
            <div id="workloadSummaryCards" class="space-y-4">
                <!-- Dynamic summary cards -->
            </div>
        </div>

        <div class="ddss-workload-layout">
            <div class="min-w-0 bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-4 shadow-sm">
                <h3 class="text-base font-semibold text-slate-900 dark:text-white tracking-tight font-headline flex items-center gap-2.5 m-0">
                    <span aria-hidden="true" class="material-symbols-outlined text-primary text-[20px]">balance</span>
                    <span>Bảng phân bổ khối lượng giảng viên</span>
                </h3>
                <div id="lecturerWorkloadList" class="space-y-4 table-responsive overflow-x-auto no-scrollbar">
                    <!-- Dynamic filter bar + table + collapsible per-lecturer cards -->
                </div>
            </div>

            <div class="min-w-0 bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-4 shadow-sm">
                <h3 class="text-base font-semibold text-slate-900 dark:text-white tracking-tight font-headline flex items-center gap-2.5 m-0">
                    <span aria-hidden="true" class="material-symbols-outlined text-primary text-[20px]">group_add</span>
                    <span>Gợi ý phân công hội đồng bảo vệ</span>
                </h3>

                <div class="space-y-3 bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                    <label for="councilRegistrationIds" class="text-xs font-medium text-slate-700 dark:text-slate-300 block">
                        Mã hồ sơ khóa luận cần xếp hội đồng (cách nhau bằng dấu phẩy)
                    </label>
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <input id="councilRegistrationIds" aria-label="Mã hồ sơ đề xuất hội đồng" placeholder="Ví dụ: 2 hoặc 2, 3, 4" class="flex-1 border border-slate-200 dark:border-slate-700 px-3.5 py-2.5 rounded-lg text-xs font-mono tabular-nums bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary" />
                        <button id="councilRecommend" type="button" class="px-4 py-2.5 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-medium flex items-center justify-center gap-2 cursor-pointer shrink-0 transition-colors shadow-sm border-none outline-none">
                            <span aria-hidden="true" class="material-symbols-outlined text-[16px]">assignment_turned_in</span>
                            <span>Đề xuất</span>
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="text-xs font-medium text-slate-500">Mẫu thử nhanh:</span>
                        <button type="button" class="ddss-filter-pill text-xs py-1 px-2.5" onclick="DDSSDashboard.fillInput('councilRegistrationIds', '2')">2</button>
                        <button type="button" class="ddss-filter-pill text-xs py-1 px-2.5" onclick="DDSSDashboard.fillInput('councilRegistrationIds', '2, 3, 4')">2, 3, 4</button>
                    </div>
                </div>

                <div id="councilCandidatesList" class="space-y-4">
                    <p class="text-xs text-slate-500 font-normal">Nhập mã hồ sơ khóa luận và nhấn "Đề xuất" để hệ thống kiểm tra xung đột lợi ích và định mức hướng dẫn.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- PANE 3: SKILL GAP & TOPIC CLUSTERS (skill_gap) -->
    <section data-ddss-pane="skill_gap" class="space-y-6 hidden">
        <div id="skillGapTopChart" class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-4 shadow-sm">
            <!-- Dynamic missing skills horizontal chart rendered via ddss-dashboard.js -->
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 min-w-0 bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-4 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white tracking-tight font-headline flex items-center gap-2.5 m-0">
                    <span aria-hidden="true" class="material-symbols-outlined text-primary text-[20px]">stacked_bar_chart</span>
                    <span>Mức độ đáp ứng kỹ năng theo hồ sơ</span>
                </h2>
                <div id="skillGapListContainer" class="space-y-4">
                    <!-- Dynamic filter pills + paginated skill gap cards -->
                </div>
            </div>

            <div class="min-w-0 bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-4 shadow-sm">
                <h3 class="text-base font-semibold text-slate-900 dark:text-white tracking-tight font-headline flex items-center gap-2.5 m-0">
                    <span aria-hidden="true" class="material-symbols-outlined text-primary text-[20px]">category</span>
                    <span>Nhóm đề tài &amp; kỹ năng còn thiếu</span>
                </h3>
                <div id="topicClustersContainer" class="space-y-4 table-responsive overflow-x-auto no-scrollbar">
                    <!-- Dynamic taxonomy cards & aggregate table -->
                </div>
            </div>
        </div>
    </section>

    <!-- PANE 4: DECISION LAB — INTERACTIVE WHAT-IF WORKSPACE (simulation) -->
    <section data-ddss-pane="simulation" class="space-y-6 hidden">
        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                        Mô phỏng &amp; dự báo tác động điều chỉnh chính sách
                    </h2>
                    <p class="text-xs font-normal text-slate-500 dark:text-slate-400 mt-1 mb-0">
                        Thử nghiệm kịch bản giả định trên bản sao dữ liệu chỉ đọc; không ghi đè dữ liệu học vụ chính thức.
                    </p>
                </div>
                <span class="dss-badge dss-badge-warn">Chỉ mang tính tham khảo · Môi trường thử nghiệm chỉ đọc</span>
            </div>

            <form id="whatIfSimulationForm" class="space-y-4 bg-slate-50 dark:bg-slate-800/60 p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-800">
                <div class="space-y-1.5">
                    <label for="simScenarioType" class="text-xs font-medium text-slate-700 dark:text-slate-200 block">Chọn kịch bản muốn thử nghiệm</label>
                    <select id="simScenarioType" aria-label="Loại kịch bản giả định" class="w-full border border-slate-200 dark:border-slate-700 rounded-lg px-3.5 py-2.5 text-xs font-medium bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-primary">
                        <option value="eligibility">1. Thay đổi ngưỡng điểm GPA tối thiểu làm khóa luận</option>
                        <option value="quota">2. Điều chỉnh định mức hướng dẫn &amp; hội đồng của giảng viên</option>
                        <option value="council_structure">3. Thử nghiệm phương án xếp hội đồng bảo vệ</option>
                        <option value="redistribution">4. Điều chuyển sinh viên khi có giảng viên nghỉ phép / công tác</option>
                    </select>
                </div>

                <div id="simFields" class="space-y-4 p-4 sm:p-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl"></div>

                <div class="flex items-center gap-2.5 flex-wrap">
                    <button type="submit" id="btnRunSimulation" class="px-4 py-2 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-medium flex items-center gap-2 cursor-pointer transition-colors shadow-sm border-none outline-none">
                        <span aria-hidden="true" class="material-symbols-outlined text-[17px]">play_arrow</span>
                        <span>Chạy thử nghiệm</span>
                    </button>
                    <button type="button" id="btnResetSimulation" class="px-4 py-2 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 rounded-lg text-xs font-medium hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer transition-colors shadow-sm outline-none">
                        Đặt lại thông số
                    </button>
                </div>
            </form>

            <div id="simulationResultContainer" class="space-y-4 table-responsive overflow-x-auto no-scrollbar">
                <div class="p-8 text-center bg-slate-50 dark:bg-slate-800/40 rounded-xl border border-dashed border-slate-200 dark:border-slate-700 text-xs text-slate-500 font-medium">
                    Nhập thông số và nhấn "Chạy thử nghiệm" để xem kết quả đối sánh.
                </div>
            </div>

            <div id="simulationHistoryPanel" class="border-t border-slate-200 dark:border-slate-800 pt-5 space-y-3">
                <h3 class="text-xs font-semibold text-slate-600 dark:text-slate-300 m-0">Các kịch bản đã thử trong phiên</h3>
                <div id="simulationHistoryContainer" class="space-y-2.5">
                    <p class="text-xs text-slate-400">Chưa có kịch bản nào được chạy trong phiên.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- PANE 5: REPORT EXPORT & DATA VERIFICATION (trust) -->
    <section data-ddss-pane="trust" class="space-y-6 hidden">
        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-5 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Tổng hợp hồ sơ &amp; xuất báo cáo tham khảo
            </h2>
            <div id="trustAuditContainer" class="space-y-5 table-responsive overflow-x-auto no-scrollbar">
                <!-- Dynamic export content rendered via ddss-dashboard.js -->
            </div>
        </div>
    </section>

    <!-- PANE 6: ALLOCATION BENCHMARK & EVALUATION (research) -->
    <section data-ddss-pane="research" class="space-y-6 hidden">
        <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-xl border border-slate-200 dark:border-slate-800 space-y-5 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white tracking-tight font-headline m-0">
                Đối sánh hiệu quả phân công hội đồng (dữ liệu mô phỏng chuẩn)
            </h2>
            <div id="ddssResearch" data-source="<?= BASE_URL ?>/assets/data/ddss-academic-benchmark.v1.json" class="space-y-5 table-responsive overflow-x-auto no-scrollbar"></div>
        </div>
    </section>
</div>

<script src="<?= BASE_URL ?>/assets/js/ddss-dashboard.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/ddss-dashboard.js') ?>"></script>
<script>
    window.__DDSS_LECTURERS = <?= json_encode($lecturerMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    window.__DDSS_LECTURER_META = <?= json_encode($lecturerMeta, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    (() => {
        const csrfToken = <?= json_encode($csrfToken) ?>;
        const boot = () => {
            if (window.DDSSDashboard && document.getElementById('ddssContext')) {
                DDSSDashboard.init(csrfToken);
            }
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', boot, { once: true });
        } else {
            boot();
        }
    })();

    (() => {
        const card = document.getElementById('ddssCourseProjectRiskCard');
        const btn = document.getElementById('ddssCpRefreshBtn');
        const tbody = document.getElementById('ddssCpTableBody');
        if (!card || !btn || !tbody) {
            return;
        }

        const setText = (id, value) => {
            const el = document.getElementById(id);
            if (el) {
                el.textContent = String(value ?? 0);
            }
        };

        const makeCell = (text, className) => {
            const td = document.createElement('td');
            if (className) {
                td.className = className;
            }
            td.textContent = text;
            return td;
        };

        const renderRows = (sections) => {
            while (tbody.firstChild) {
                tbody.removeChild(tbody.firstChild);
            }
            if (!Array.isArray(sections) || sections.length === 0) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 8;
                td.className = 'text-center text-xs text-slate-500 py-6';
                td.textContent = 'Chưa có lớp đồ án học phần nào trong đợt học vụ đang chọn.';
                tr.appendChild(td);
                tbody.appendChild(tr);
                return;
            }

            sections.forEach((sec) => {
                const tr = document.createElement('tr');

                const tdCode = document.createElement('td');
                const divSec = document.createElement('div');
                divSec.className = 'font-bold text-slate-900';
                divSec.textContent = String(sec.section_code || '');
                const divCourse = document.createElement('div');
                divCourse.className = 'text-[11px] text-slate-500';
                divCourse.textContent = String(sec.course_code || '') + ' · ' + String(sec.course_name || '');
                tdCode.appendChild(divSec);
                tdCode.appendChild(divCourse);
                tr.appendChild(tdCode);

                const lecturer = sec.lecturer_name ? String(sec.lecturer_name) : 'Chưa phân công';
                tr.appendChild(makeCell(lecturer, 'font-semibold text-slate-700'));

                const capText = Number(sec.enrolled_count || 0) + '/' + Number(sec.max_students || 0) + ' SV · '
                    + Number(sec.active_group_count || 0) + '/' + Number(sec.max_groups || 0) + ' nhóm';
                tr.appendChild(makeCell(capText, 'tabular-nums font-semibold'));

                tr.appendChild(makeCell(Number(sec.pending_registrations || 0) + '/' + Number(sec.total_registrations || 0), 'tabular-nums'));
                tr.appendChild(makeCell(Number(sec.groups_without_reports || 0) + ' / ' + Number(sec.inactive_14d_groups || 0), 'tabular-nums'));
                tr.appendChild(makeCell(String(Number(sec.ungraded_students || 0)), 'tabular-nums'));

                const tdRisk = document.createElement('td');
                const badge = document.createElement('span');
                const risk = String(sec.risk_level || 'ON_TRACK');
                if (risk === 'HIGH_RISK') {
                    badge.className = 'dss-badge dss-badge-danger';
                    badge.textContent = 'Rủi ro cao';
                } else if (risk === 'NEEDS_ATTENTION') {
                    badge.className = 'dss-badge dss-badge-warn';
                    badge.textContent = 'Cần lưu ý';
                } else {
                    badge.className = 'dss-badge dss-badge-ok';
                    badge.textContent = 'Ổn định';
                }
                tdRisk.appendChild(badge);
                tr.appendChild(tdRisk);

                const reasons = Array.isArray(sec.reasons) ? sec.reasons.join(' ') : '';
                tr.appendChild(makeCell(reasons, 'text-xs text-slate-600'));

                tbody.appendChild(tr);
            });
        };

        const resolveSelectedRoundId = () => {
            const ctxSelect = document.getElementById('ddssContext');
            if (ctxSelect && ctxSelect.value !== '') {
                const idx = parseInt(ctxSelect.value, 10);
                if (window.DDSS && Array.isArray(window.DDSS.contexts) && Number.isInteger(idx) && window.DDSS.contexts[idx] && Number(window.DDSS.contexts[idx].round_id) > 0) {
                    return Number(window.DDSS.contexts[idx].round_id);
                }
                if (ctxSelect.value.includes(':')) {
                    const parts = ctxSelect.value.split(':');
                    const parsed = parseInt(parts[1], 10);
                    if (Number.isInteger(parsed) && parsed > 0) {
                        return parsed;
                    }
                }
            }
            if (window.DDSS && window.DDSS.context && Number(window.DDSS.context.round_id) > 0) {
                return Number(window.DDSS.context.round_id);
            }
            const fallback = parseInt(card.dataset.roundId || '0', 10);
            return Number.isInteger(fallback) && fallback > 0 ? fallback : 0;
        };

        const refreshCourseProjectRisk = async () => {
            const baseEndpoint = card.dataset.endpoint || '';
            if (!baseEndpoint) {
                return;
            }
            const roundId = resolveSelectedRoundId();
            if (roundId > 0) {
                card.dataset.roundId = String(roundId);
            }
            const url = roundId > 0
                ? baseEndpoint + '?round_id=' + encodeURIComponent(String(roundId))
                : baseEndpoint;

            btn.disabled = true;
            try {
                const response = await fetch(url, { credentials: 'same-origin' });
                if (!response.ok) {
                    return;
                }
                const payload = await response.json();
                if (!payload || payload.success !== true) {
                    return;
                }
                const summary = payload.summary || {};
                setText('ddssCpSummaryTotal', Number(summary.total_sections || 0));
                setText('ddssCpSummaryOnTrack', Number(summary.on_track_count || 0));
                setText('ddssCpSummaryAttention', Number(summary.needs_attention_count || 0));
                setText('ddssCpSummaryHighRisk', Number(summary.high_risk_count || 0));
                renderRows(payload.sections || []);
            } catch (_) {
                // Keep existing server-rendered advisory state on transient failure
            } finally {
                btn.disabled = false;
            }
        };

        btn.addEventListener('click', refreshCourseProjectRisk);
        const ctxEl = document.getElementById('ddssContext');
        if (ctxEl) {
            ctxEl.addEventListener('change', refreshCourseProjectRisk);
            const syncObserver = new MutationObserver(() => {
                const resolved = resolveSelectedRoundId();
                const current = parseInt(card.dataset.roundId || '0', 10);
                if (resolved > 0 && resolved !== current) {
                    refreshCourseProjectRisk();
                }
            });
            syncObserver.observe(ctxEl, { childList: true });
        }
    })();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
