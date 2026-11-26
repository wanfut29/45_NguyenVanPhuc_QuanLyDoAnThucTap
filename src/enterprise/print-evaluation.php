<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

checkRole(['enterprise']);

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
$enterpriseContext = EnterpriseResourceAuthorization::context($conn);

$id = (int)($_GET['id'] ?? 0);
EnterpriseResourceAuthorization::ownedInternship($conn, $id);
$data = fetchOne("
    SELECT ev.*, i.student_id, i.is_locked, i.signed_at, i.score, i.digital_signature, i.digital_signature_hash,
           u.full_name, u.username as student_code,
           COALESCE(t.title, rt.title, 'Thực tập doanh nghiệp') as topic_title, e.name as enterprise_name
    FROM enterprise_evaluations ev
    JOIN enterprise_internships i ON ev.internship_id = i.id
    JOIN users u ON i.student_id = u.id
    LEFT JOIN enterprise_topics t ON i.topic_id = t.id
    LEFT JOIN registrations r ON i.registration_id = r.id
    LEFT JOIN topics rt ON r.topic_id = rt.id
    JOIN enterprises e ON i.enterprise_id = e.id
    WHERE i.id = ? AND i.enterprise_id = ?
    ORDER BY ev.id DESC
    LIMIT 1
", [$id, $enterpriseContext->enterpriseId]);

if (!$data) {
    // Nếu chưa có bảng điểm, lấy thông tin cơ bản
    $data = fetchOne("
        SELECT i.id as internship_id, i.student_id, i.is_locked, i.signed_at, i.score, i.digital_signature, i.digital_signature_hash,
               u.full_name, u.username as student_code,
               COALESCE(t.title, rt.title, 'Thực tập doanh nghiệp') as topic_title, e.name as enterprise_name
        FROM enterprise_internships i
        JOIN users u ON i.student_id = u.id
        LEFT JOIN enterprise_topics t ON i.topic_id = t.id
        LEFT JOIN registrations r ON i.registration_id = r.id
        LEFT JOIN topics rt ON r.topic_id = rt.id
        JOIN enterprises e ON i.enterprise_id = e.id
        WHERE i.id = ? AND i.enterprise_id = ?
    ", [$id, $enterpriseContext->enterpriseId]);
    
    if (!$data) {
        if (file_exists(__DIR__ . '/../includes/error_page.php')) {
            require_once __DIR__ . '/../includes/error_page.php';
            render_error_page(404, 'Không tìm thấy hồ sơ', 'Không tìm thấy thông tin thực tập thuộc quyền quản lý của doanh nghiệp.', 'evaluations.php');
        }
        http_response_code(404);
        exit('Không tìm thấy thông tin thực tập.');
    }
    $is_draft = true;
} else {
    $is_draft = false;
}
$pkiInspection = \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::inspectEnterpriseEvaluationStatus($data);

$criteria = array_values(\SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature::CRITERIA_LABELS);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phiếu đánh giá thực tập - <?= htmlE($data['full_name']) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/responsive.css">
    <style>
        body { font-family: 'Times New Roman', Times, serif; padding: 40px; color: #333; line-height: 1.4; }
        @media (max-width: 575.98px) { body { padding: 15px; } }
        .header { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .header-left { text-align: center; width: 40%; }
        .header-right { text-align: center; width: 50%; }
        .title { text-align: center; font-size: 22px; font-weight: bold; margin: 30px 0; text-transform: uppercase; }
        .info-table { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        .info-table td { padding: 5px; vertical-align: top; }
        .main-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .main-table th, .main-table td { border: 1px solid #000; padding: 8px; text-align: center; }
        .main-table th { background: #f2f2f2; font-weight: bold; }
        .main-table td.criteria-name { text-align: left; }
        .total-row { font-weight: bold; background: #f9f9f9; }
        .footer { margin-top: 40px; display: flex; justify-content: space-between; }
        .signature { text-align: center; width: 250px; }
        .pki-badge { border: 2px solid #000; padding: 10px; display: inline-block; margin-top: 20px; font-family: monospace; font-size: 10px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="header">
        <div class="header-left">
            <p>TRƯỜNG ĐH KỸ THUẬT - CÔNG NGHỆ CẦN THƠ</p>
            <p><strong>KHOA CÔNG NGHỆ THÔNG TIN</strong></p>
            <p>---------</p>
        </div>
        <div class="header-right">
            <p><strong>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</strong></p>
            <p><strong>Độc lập - Tự do - Hạnh phúc</strong></p>
            <p>---------</p>
        </div>
    </div>

    <p style="text-align: right; font-style: italic;">BM 2.6.a (Ban hành kèm theo QĐ số 339/QĐ-ĐHKTCN)</p>

    <div class="title">PHIẾU ĐÁNH GIÁ KẾT QUẢ THỰC TẬP TỐT NGHIỆP</div>

    <table class="info-table">
        <tr>
            <td width="25%">Họ và tên sinh viên:</td>
            <td><strong><?= htmlE($data['full_name']) ?></strong></td>
            <td width="15%">MSV:</td>
            <td><strong><?= htmlE($data['student_code']) ?></strong></td>
        </tr>
        <tr>
            <td>Tên đề tài:</td>
            <td colspan="3"><strong><?= htmlE($data['topic_title']) ?></strong></td>
        </tr>
        <tr>
            <td>Cơ quan thực tập:</td>
            <td colspan="3"><strong><?= htmlE($data['enterprise_name']) ?></strong></td>
        </tr>
    </table>

    <table class="main-table">
        <thead>
            <tr>
                <th width="5%">STT</th>
                <th class="criteria-name">Nội dung đánh giá (Các tiêu chí e-Rubric)</th>
                <th width="15%">Điểm tối đa</th>
                <th width="15%">Điểm đạt được</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $decodedJsonScores = (!empty($data['score_json']) && is_string($data['score_json']))
                ? json_decode($data['score_json'], true)
                : null;
            $hasJsonScores = is_array($decodedJsonScores) && count($decodedJsonScores) === 13;
            $jsonScoreVals = $hasJsonScores ? array_values($decodedJsonScores) : [];
            $rawScores = [];
            foreach ($criteria as $i => $name):
                $score = ($hasJsonScores && is_numeric($jsonScoreVals[$i] ?? null))
                    ? (float)$jsonScoreVals[$i]
                    : (float)($data['criteria_' . ($i + 1)] ?? 0);
                $rawScores[] = $score;
            ?>
            <tr>
                <td><?= ($i + 1) ?></td>
                <td class="criteria-name"><?= htmlE($name) ?></td>
                <td>10</td>
                <td><?= $is_draft ? '...' : number_format($score, 2) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php
            $computedTotal = \SmartThesis\Modules\Evaluation\Domain\OfficialGradingPolicyQd369::convertEnterpriseBm26b($rawScores);
            $displayTotal = ($data['total_score'] !== null && $data['total_score'] !== '') ? (float)$data['total_score'] : $computedTotal;
            ?>
            <tr class="total-row">
                <td colspan="2">TỔNG CỘNG (Quy đổi hệ 10 - BM 2.6.b)</td>
                <td>10.00</td>
                <td><?= $is_draft ? '...' : number_format($displayTotal, 2) ?></td>
            </tr>
        </tbody>
    </table>

    <div style="margin-top: 20px;">
        <p><strong>Nhận xét chung của đơn vị thực tập:</strong></p>
        <div style="border: 1px solid #000; min-height: 80px; padding: 10px; margin-top: 5px;">
            <?= htmlE($data['comment'] ?? 'Chưa có nhận xét') ?>
        </div>
    </div>

    <div class="footer">
        <div class="signature">
            <p><strong>SINH VIÊN</strong></p>
            <br><br><br><br>
            <p><?= htmlE($data['full_name']) ?></p>
        </div>
        <div class="signature">
            <p>TP. Cần Thơ, ngày <?= date('d') ?> tháng <?= date('m') ?> năm <?= date('Y') ?></p>
            <p><strong>XÁC NHẬN CỦA ĐƠN VỊ THỰC TẬP</strong></p>
            <p style="font-size: 10px; font-style: italic;">(Ký tên và đóng dấu)</p>
            <br><br><br>
            <?php if (!$is_draft): ?>
                <div class="pki-badge">
                    <div>Trạng thái khóa phiếu: <strong><?= htmlE($pkiInspection['lock_label']) ?></strong></div>
                    <div>Xác minh PKI: <strong><?= htmlE($pkiInspection['pki_label']) ?></strong></div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="no-print" style="margin-top: 50px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 25px; cursor: pointer; background: #004ac6; color: #ffffff; border: none; border-radius: 5px; font-weight: bold;">IN PHIẾU ĐÁNH GIÁ</button>
        <button onclick="window.history.back()" style="padding: 10px 25px; cursor: pointer; border: 1px solid #ccc; border-radius: 5px; margin-left: 10px;">QUAY LẠI</button>
    </div>
</body>
</html>
