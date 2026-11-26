<?php

declare(strict_types=1);

/**
 * src/dean/ddss-report.php — Printable A4 Executive Briefing Report (DDSS)
 *
 * Strictly read-only, advisory-only briefing derived from authorized DDSS snapshots.
 * Not an institutional accreditation certificate or blockchain proof.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Ddss\Domain\DdssException;
use SmartThesis\Modules\Ddss\Presentation\DdssPresentationBridge;

checkRoles(['dean', 'admin']);

header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

function ddssReportPct(mixed $v): string
{
    return is_int($v) || is_float($v) ? number_format((float)$v * 100, 1) . '%' : 'Chưa có dữ liệu';
}

function ddssReportLabel(mixed $code): string
{
    if ($code === null || $code === '') {
        return 'Chưa có dữ liệu';
    }
    $s = trim((string)$code);
    $map = [
        'VERIFIED_SYNTHETIC' => 'Dữ liệu mô phỏng kiểm định',
        'VERIFIED_INSTITUTIONAL' => 'Dữ liệu chính thức của nhà trường',
        'SYNTHETIC_FIXTURE' => 'Dữ liệu mẫu kiểm thử',
        'INSTITUTIONALLY_APPROVED' => 'Đã phê duyệt cấp nhà trường',
        'PROJECT_APPROVED' => 'Mức dự án (chưa phê duyệt cấp trường)',
        'TEST_ONLY' => 'Cấu hình thử nghiệm',
        'NOT_CLAIMED' => 'Không phải chứng nhận kiểm định',
        'NOT_PERFORMED' => 'Chưa thực hiện xác thực tại bước này',
        'NOT_ASSERTED' => 'Không xác nhận neo chuỗi khối',
        'AUTHORIZED_AGGREGATES_ONLY' => 'Chỉ tổng hợp số liệu được phân quyền',
        'SCOPE_NOT_CONFIGURED' => 'Chưa cấu hình phạm vi khoa và đợt học vụ',
        'INVALID_INPUT' => 'Tham số phạm vi không hợp lệ',
        'ACCESS_DENIED' => 'Không có quyền truy cập phạm vi này',
        'DDSS_UNAVAILABLE' => 'Hệ thống hỗ trợ quyết định tạm gián đoạn',
        'POLICY_REQUIRED' => 'Thiếu quy định học vụ bắt buộc',
        'POLICY_EXPIRED' => 'Quy định học vụ đã hết hiệu lực',
        'POLICY_CONFLICTING' => 'Quy định học vụ bị mâu thuẫn',
        'POLICY_INVALID' => 'Quy định học vụ không hợp lệ',
        'POLICY_NOT_EFFECTIVE' => 'Quy định học vụ chưa đến ngày hiệu lực',
        'INSTITUTIONAL_VERIFICATION_REQUIRED' => 'Cần xác minh cấp nhà trường',
        'READY' => 'Sẵn sàng',
        'PARTIAL' => 'Dữ liệu từng phần',
    ];
    if (isset($map[$s])) {
        return $map[$s];
    }
    if (preg_match('/^[A-Z][A-Z0-9_]{2,}$/', $s) === 1) {
        return 'Trạng thái cần rà soát kỹ thuật';
    }
    return $s;
}

function ddssReportDuration(mixed $seconds): string
{
    if (!is_int($seconds) && !is_float($seconds)) {
        return 'Chưa có mốc duyệt';
    }
    $s = (int)round((float)$seconds);
    if ($s < 60) {
        return "{$s} giây";
    }
    if ($s < 3600) {
        return round($s / 60, 1) . ' phút';
    }
    if ($s < 86400) {
        return round($s / 3600, 1) . ' giờ';
    }
    return round($s / 86400, 2) . ' ngày';
}

$actorId = (int)currentUser();
$errorCode = null;
$httpStatus = 200;
$facultyId = null;
$roundId = null;
$exportDto = null;
$funnelDto = null;
$workloadDto = null;
$skillGapDto = null;
$lecturerMeta = [];

try {
    $rawFaculty = $_GET['faculty_id'] ?? null;
    $rawRound = $_GET['round_id'] ?? null;
    if ($rawFaculty === null && $rawRound === null) {
        $ctxResp = DdssPresentationBridge::contexts($actorId);
        $first = $ctxResp['contexts'][0] ?? null;
        if (!$first) {
            throw new DdssException('SCOPE_NOT_CONFIGURED');
        }
        $facultyId = (int)$first['faculty_id'];
        $roundId = (int)$first['round_id'];
    } else {
        if (
            !is_string($rawFaculty) || !preg_match('/^[1-9][0-9]{0,9}$/D', $rawFaculty)
            || !is_string($rawRound) || !preg_match('/^[1-9][0-9]{0,9}$/D', $rawRound)
        ) {
            throw new DdssException('INVALID_INPUT');
        }
        $facultyId = (int)$rawFaculty;
        $roundId = (int)$rawRound;
    }

    $scope = ['faculty_id' => $facultyId, 'round_id' => $roundId];
    $exportDto = DdssPresentationBridge::execute($actorId, 'export', $scope);
    $funnelDto = DdssPresentationBridge::execute($actorId, 'funnel', $scope);
    $workloadDto = DdssPresentationBridge::execute($actorId, 'workload', $scope);
    $skillGapErrorCode = null;
    try {
        $skillGapDto = DdssPresentationBridge::execute($actorId, 'skill_gap', $scope);
    } catch (DdssException $e) {
        $skillGapDto = null;
        $skillGapErrorCode = $e->errorCode;
    }

    if (isset($conn) && $conn instanceof PDO) {
        $lecIds = array_values(array_unique(array_filter(array_map(
            static fn(array $l): int => (int)($l['lecturer_id'] ?? 0),
            is_array($workloadDto['data']['lecturers'] ?? null) ? $workloadDto['data']['lecturers'] : []
        ), static fn(int $id): bool => $id > 0)));
        if (!empty($lecIds)) {
            $placeholders = implode(',', array_fill(0, count($lecIds), '?'));
            $stmt = $conn->prepare("SELECT id, full_name, academic_rank FROM users WHERE id IN ({$placeholders})");
            $stmt->execute($lecIds);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $id = (int)($row['id'] ?? 0);
                if ($id > 0) {
                    $rank = trim((string)($row['academic_rank'] ?? ''));
                    $name = trim((string)($row['full_name'] ?? ''));
                    $lecturerMeta[$id] = ($rank !== '' ? "{$rank}. " : '') . ($name !== '' ? $name : "GV {$id}") . " (GV {$id})";
                }
            }
        }
    }
} catch (DdssException $e) {
    $errorCode = $e->errorCode;
    $httpStatus = match ($errorCode) {
        'INVALID_INPUT' => 422,
        'ACCESS_DENIED' => 403,
        default => 503,
    };
} catch (\Throwable) {
    $errorCode = 'DDSS_UNAVAILABLE';
    $httpStatus = 503;
}

if ($httpStatus !== 200) {
    http_response_code($httpStatus);
}

$snap = $exportDto['snapshot'] ?? ($funnelDto['snapshot'] ?? []);
$funnel = $funnelDto['data'] ?? [];
$workload = $workloadDto['data'] ?? [];
$skills = $skillGapDto['data'] ?? [];
$gates = $funnel['gates'] ?? [];
$phases = $funnel['milestone_phases'] ?? [];
$lecs = $workload['lecturers'] ?? [];
$supStats = $workload['load_distribution']['supervision'] ?? [];
$missingSkills = $skills['aggregate_missing_self_declarations'] ?? [];
arsort($missingSkills);

$gateLabels = [
    'topic_approval' => '1. Duyệt đề tài',
    'student_topic_matching' => '2. Đăng ký & ghép cặp',
    'proposal_submission' => '3. Đề cương học thuật',
    'enterprise_internship' => '4. Thực tập doanh nghiệp',
    'pre_defense_eligibility' => '5. Xét điều kiện bảo vệ',
    'defense_completion' => '6. Bảo vệ & chốt điểm',
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Báo cáo Điều hành Học vụ DDSS — Khoa <?= htmlE($facultyId ?? '-') ?> / Đợt <?= htmlE($roundId ?? '-') ?></title>
    <script>
        (function () {
            try {
                if (localStorage.getItem('st-theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        :root {
            --ddss-bg: #f1f5f9;
            --ddss-ink: #0f172a;
            --ddss-muted: #64748b;
            --ddss-sheet-bg: #ffffff;
            --ddss-border: #e2e8f0;
            --ddss-box-bg: #f8fafc;
            --ddss-th-ink: #475569;
            --ddss-btn-bg: #ffffff;
            --ddss-btn-border: #cbd5e1;
            --ddss-banner-bg: #fffbeb;
            --ddss-banner-border: #fde68a;
            --ddss-banner-ink: #92400e;
            --ddss-kicker: #4f46e5;
            --ddss-ok-text: #065f46;
        }
        html.dark {
            --ddss-bg: #020617;
            --ddss-ink: #f8fafc;
            --ddss-muted: #94a3b8;
            --ddss-sheet-bg: #0f172a;
            --ddss-border: #1e293b;
            --ddss-box-bg: #1e293b;
            --ddss-th-ink: #cbd5e1;
            --ddss-btn-bg: #1e293b;
            --ddss-btn-border: #334155;
            --ddss-banner-bg: rgba(245, 158, 11, 0.12);
            --ddss-banner-border: rgba(245, 158, 11, 0.35);
            --ddss-banner-ink: #fcd34d;
            --ddss-kicker: #818cf8;
            --ddss-ok-text: #34d399;
        }
        body {
            margin: 0;
            padding: 24px;
            background: var(--ddss-bg);
            color: var(--ddss-ink);
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 13px;
            line-height: 1.5;
            font-synthesis-weight: none;
        }
        .sheet {
            max-width: 960px;
            margin: 0 auto;
            background: var(--ddss-sheet-bg);
            border: 1px solid var(--ddss-border);
            border-radius: 20px;
            padding: 32px;
            box-shadow: 0 12px 32px -12px rgba(15, 23, 42, 0.08);
        }
        h1, h2, h3 { font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif; margin: 0; color: var(--ddss-ink); font-synthesis-weight: none; }
        h1 { font-size: 22px; font-weight: 800; letter-spacing: -0.02em; }
        h2 { font-size: 15px; font-weight: 800; margin-bottom: 10px; border-left: 4px solid #4f46e5; padding-left: 10px; }
        .toolbar {
            max-width: 960px;
            margin: 0 auto 16px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 12px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid var(--ddss-btn-border);
            background: var(--ddss-btn-bg);
            color: var(--ddss-ink);
        }
        .btn-dark { background: #0f172a; color: #ffffff; border-color: #334155; }
        .btn-dark:hover { background: #4f46e5; border-color: #4f46e5; }
        .banner {
            padding: 12px 16px;
            border-radius: 12px;
            background: var(--ddss-banner-bg);
            border: 1px solid var(--ddss-banner-border);
            color: var(--ddss-banner-ink);
            font-weight: 700;
            font-size: 12px;
            margin: 16px 0 22px;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 10px;
            margin-bottom: 24px;
        }
        .meta-box {
            padding: 10px 14px;
            background: var(--ddss-box-bg);
            border: 1px solid var(--ddss-border);
            border-radius: 12px;
        }
        .meta-label {
            display: block;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--ddss-muted);
        }
        .meta-value {
            font-weight: 700;
            color: var(--ddss-ink);
            word-break: break-all;
            font-size: 12px;
        }
        .brand-kicker { color: var(--ddss-kicker); margin-bottom: 4px; }
        .text-muted { color: var(--ddss-muted); }
        .text-ok { color: var(--ddss-ok-text); }
        section { margin-bottom: 24px; page-break-inside: avoid; }
        .table-wrap {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        table {
            width: 100%;
            min-width: 540px;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 12px;
        }
        th, td {
            border-bottom: 1px solid var(--ddss-border);
            padding: 8px 10px;
            text-align: left;
            font-variant-numeric: tabular-nums;
        }
        th {
            background: var(--ddss-box-bg);
            color: var(--ddss-th-ink);
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        .pill {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 10px;
            font-weight: 800;
            background: #eef2ff;
            color: #3730a3;
        }
        .pill-ok { background: #ecfdf5; color: #065f46; }
        .pill-danger { background: #fff1f2; color: #9f1239; }
        html.dark .pill { background: rgba(99, 102, 241, 0.2); color: #c7d2fe; }
        html.dark .pill-ok { background: rgba(16, 185, 129, 0.2); color: #6ee7b7; }
        html.dark .pill-danger { background: rgba(244, 63, 94, 0.2); color: #fda4af; }
        @media (max-width: 640px) {
            body { padding: 12px; }
            .sheet { padding: 18px; border-radius: 16px; }
        }
        @media print {
            :root, html.dark {
                --ddss-bg: #ffffff;
                --ddss-ink: #0f172a;
                --ddss-muted: #64748b;
                --ddss-sheet-bg: #ffffff;
                --ddss-border: #e2e8f0;
                --ddss-box-bg: #f8fafc;
                --ddss-th-ink: #475569;
                --ddss-banner-bg: #fffbeb;
                --ddss-banner-border: #fde68a;
                --ddss-banner-ink: #92400e;
                --ddss-kicker: #4f46e5;
                --ddss-ok-text: #065f46;
            }
            body { background: #ffffff; padding: 0; color: #0f172a; }
            .no-print { display: none !important; }
            .sheet { border: none; box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; background: #ffffff; }
            .table-wrap { overflow-x: visible; }
            table { min-width: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <a class="btn" href="<?= htmlE(BASE_URL . '/dean/dashboard.php?tab=trust') ?>">Quay lại Trung tâm DDSS</a>
        <button class="btn btn-dark" type="button" onclick="window.print()">In / Lưu PDF (A4)</button>
    </div>

    <main class="sheet">
        <?php if ($errorCode !== null): ?>
            <h1>Không thể tạo báo cáo điều hành học vụ</h1>
            <div class="banner">Trạng thái: <?= htmlE(ddssReportLabel($errorCode)) ?> (HTTP <?= (int)$httpStatus ?>). Hệ thống từ chối cấp dữ liệu khi chưa đủ phạm vi hoặc quyền truy cập.</div>
        <?php else: ?>
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
                <div>
                    <div class="meta-label brand-kicker">Smart-Thesis · Hệ thống Hỗ trợ Ra Quyết định Học vụ (DDSS)</div>
                    <h1>Báo cáo Tổng hợp Điều hành Học vụ</h1>
                </div>
                <span class="pill">Khoa <?= htmlE($facultyId) ?> · Đợt <?= htmlE($roundId) ?></span>
            </div>

            <div class="banner">
                BÁO CÁO TỔNG HỢP ĐIỀU HÀNH HỌC VỤ (CHỈ MANG TÍNH THAM KHẢO) · KHÔNG PHẢI CHỨNG NHẬN KIỂM ĐỊNH · KHÔNG XÁC NHẬN NEO CHUỖI KHỐI
                (Chứng nhận: <?= htmlE(ddssReportLabel($exportDto['report']['certification'] ?? 'NOT_CLAIMED')) ?> ·
                Xác thực tin cậy: <?= htmlE(ddssReportLabel($exportDto['report']['trust_verification'] ?? 'NOT_PERFORMED')) ?> ·
                Chuỗi khối: <?= htmlE(ddssReportLabel($exportDto['report']['blockchain'] ?? 'NOT_ASSERTED')) ?>)
            </div>

            <div class="meta-grid">
                <div class="meta-box">
                    <span class="meta-label">Phân loại nguồn dữ liệu</span>
                    <span class="meta-value"><?= htmlE(ddssReportLabel($snap['data_class'] ?? null)) ?></span>
                </div>
                <div class="meta-box">
                    <span class="meta-label">Nguồn cung cấp dữ liệu</span>
                    <?php
                        $sourceOriginText = match ($snap['data_class'] ?? '') {
                            'VERIFIED_SYNTHETIC' => 'Bộ dữ liệu tổng hợp kiểm định (Môi trường QA)',
                            'VERIFIED_INSTITUTIONAL' => 'Cơ sở dữ liệu vận hành chính thức cấp trường',
                            default => 'Nguồn dữ liệu học vụ cần xác minh phạm vi',
                        };
                    ?>
                    <span class="meta-value"><?= htmlE($sourceOriginText) ?></span>
                </div>
                <div class="meta-box">
                    <span class="meta-label">Thời điểm tổng hợp dữ liệu</span>
                    <span class="meta-value"><?= htmlE($snap['as_of'] ?? 'Chưa có dữ liệu') ?></span>
                </div>
                <div class="meta-box">
                    <span class="meta-label">Trạng thái Chính sách</span>
                    <span class="meta-value"><?= htmlE(ddssReportLabel($funnelDto['policy_status'] ?? null)) ?></span>
                </div>
                <div class="meta-box">
                    <span class="meta-label">Mã bản chụp dữ liệu (SHA-256)</span>
                    <span class="meta-value"><?= htmlE($snap['id'] ?? 'Chưa có dữ liệu') ?></span>
                </div>
            </div>

            <section>
                <h2>1. Tiến độ Học vụ 6 Giai đoạn (Sinh viên quan sát: <?= (int)($funnel['observed_unique_students'] ?? 0) ?>)</h2>
                <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Giai đoạn</th>
                            <th>Hoàn tất</th>
                            <th>Phạm vi hợp lệ</th>
                            <th>Thiếu liên kết</th>
                            <th>Tỷ lệ quan sát</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gates as $key => $g): ?>
                            <tr>
                                <td><?= htmlE($gateLabels[$key] ?? $key) ?></td>
                                <td><?= (int)($g['completed'] ?? 0) ?></td>
                                <td><?= (int)($g['eligible'] ?? 0) ?></td>
                                <td><?= (int)($g['missing'] ?? 0) ?></td>
                                <td><?= htmlE(ddssReportPct($g['rate'] ?? null)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </section>

            <?php if ($phases): ?>
                <section>
                    <h2>2. Theo dõi Mốc Khóa luận Đa giai đoạn &amp; Thời gian Duyệt Đo được</h2>
                    <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Mốc</th>
                                <th>Tên giai đoạn</th>
                                <th>Tổng bản ghi</th>
                                <th>Đã nộp / Duyệt</th>
                                <th>Quá hạn / Trễ</th>
                                <th>Trung vị thời gian duyệt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($phases as $ph): ?>
                                <tr>
                                    <td>#<?= (int)$ph['phase_order'] ?></td>
                                    <td><?= htmlE($ph['phase_name'] ?? '') ?></td>
                                    <td><?= (int)($ph['total'] ?? 0) ?></td>
                                    <td><?= (int)($ph['submitted'] ?? 0) ?> / <?= (int)($ph['approved'] ?? 0) ?></td>
                                    <td><?= (int)($ph['overdue'] ?? 0) ?> quá hạn · <?= (int)($ph['submitted_late'] ?? 0) ?> trễ</td>
                                    <td><?= htmlE(ddssReportDuration($ph['median_review_turnaround_seconds'] ?? null)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                </section>
            <?php endif; ?>

            <section>
                <h2>3. Phân bổ Tải Hướng dẫn &amp; Hội đồng (<?= count($lecs) ?> Giảng viên)</h2>
                <div class="meta-grid" style="margin-top:8px;margin-bottom:12px;">
                    <div class="meta-box">
                        <span class="meta-label">Tổng Khóa luận / Thực tập</span>
                        <span class="meta-value"><?= (int)($workload['aggregate']['thesis'] ?? 0) ?> KL · <?= (int)($workload['aggregate']['internship'] ?? 0) ?> TT</span>
                    </div>
                    <div class="meta-box">
                        <span class="meta-label">Trung bình lượt hướng dẫn</span>
                        <span class="meta-value"><?= isset($supStats['mean']) && is_numeric($supStats['mean']) ? number_format((float)$supStats['mean'], 2) . ' SV/GV' : 'Chưa có dữ liệu' ?></span>
                    </div>
                    <div class="meta-box">
                        <span class="meta-label">Phương sai tải hướng dẫn</span>
                        <span class="meta-value"><?= isset($supStats['population_variance']) && is_numeric($supStats['population_variance']) ? number_format((float)$supStats['population_variance'], 3) : 'Chưa có dữ liệu' ?></span>
                    </div>
                </div>
                <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Giảng viên</th>
                            <th>Khóa luận</th>
                            <th>Thực tập</th>
                            <th>Hội đồng</th>
                            <th>Tải trọng số</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lecs as $l): ?>
                            <?php
                                $lid = (int)$l['lecturer_id'];
                                $label = $lecturerMeta[$lid] ?? "GV {$lid}";
                                $over = $l['overloaded'] ?? null;
                                $badgeClass = $over === true ? 'pill pill-danger' : ($over === false ? 'pill pill-ok' : 'pill');
                                $badgeText = $over === true ? 'Vượt quota' : ($over === false ? 'Trong định mức' : 'Chưa xác minh');
                            ?>
                            <tr>
                                <td><?= htmlE($label) ?></td>
                                <td><?= (int)$l['thesis'] ?> / <?= htmlE($l['quotas']['thesis'] ?? '—') ?></td>
                                <td><?= (int)$l['internship'] ?> / <?= htmlE($l['quotas']['internship'] ?? '—') ?></td>
                                <td><?= (int)$l['council'] ?> / <?= htmlE($l['quotas']['council'] ?? '—') ?></td>
                                <td><?= isset($l['weighted_load']) && is_numeric($l['weighted_load']) ? number_format((float)$l['weighted_load'], 3) : 'Chưa có dữ liệu' ?></td>
                                <td><span class="<?= htmlE($badgeClass) ?>"><?= htmlE($badgeText) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </section>

            <section>
                <h2>4. Tổng hợp Khoảng trống Tự khai Kỹ năng (Sinh viên tự khai · Không thay thế đánh giá năng lực)</h2>
                <?php if (!$skills): ?>
                    <?php
                    $skillGapMsg = match ($skillGapErrorCode) {
                        'ACCESS_DENIED', 'SCOPE_NOT_CONFIGURED' => 'Phạm vi truy cập hiện tại chưa được cấp quyền đọc dữ liệu phân tích khoảng trống kỹ năng.',
                        'POLICY_REQUIRED', 'POLICY_NOT_CONFIGURED' => 'Chưa cấu hình bản đồ kỹ năng (skill_map) cho phạm vi này.',
                        default => ($skillGapErrorCode !== null
                            ? ('Không thể tải phân tích khoảng trống kỹ năng: ' . ddssReportLabel($skillGapErrorCode) . '.')
                            : 'Chưa cấu hình bản đồ kỹ năng (skill_map) cho phạm vi này.'),
                    };
                    ?>
                    <p class="text-muted"><?= htmlE($skillGapMsg) ?></p>
                <?php elseif (!$missingSkills): ?>
                    <p class="text-ok">Không ghi nhận thiếu hụt nhãn tự khai trong phạm vi quan sát.</p>
                <?php else: ?>
                    <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nhãn kỹ năng yêu cầu</th>
                                <th>Số hồ sơ chưa tự khai tương ứng</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($missingSkills as $skill => $cnt): ?>
                                <tr>
                                    <td><?= htmlE(strtoupper((string)$skill)) ?></td>
                                    <td><?= (int)$cnt ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
