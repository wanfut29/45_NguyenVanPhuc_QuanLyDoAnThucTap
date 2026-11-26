<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

checkRole(['enterprise']);

require_once __DIR__ . '/../services/EnterpriseResourceAuthorization.php';
$enterpriseContext = EnterpriseResourceAuthorization::context($conn);
$enterpriseId = $enterpriseContext->enterpriseId;

$id = (int)($_GET['id'] ?? 0);
$intern = fetchOne("
    SELECT i.*, u.full_name, u.username as student_code, t.title as topic_title, e.name as enterprise_name,
           il.id as letter_id, il.batch_number, il.issued_at, il.onboarded_status
    FROM enterprise_internships i
    JOIN users u ON i.student_id = u.id
    JOIN enterprises e ON i.enterprise_id = e.id
    LEFT JOIN enterprise_topics t ON i.topic_id = t.id
    LEFT JOIN introduction_letters il
      ON il.student_id = i.student_id
     AND il.enterprise_id = i.enterprise_id
     AND il.status = 'issued'
     AND (
         (i.registration_id IS NOT NULL AND il.registration_id = i.registration_id)
         OR (i.application_id IS NOT NULL AND il.topic_application_id = i.application_id)
     )
    WHERE i.id = ? AND i.enterprise_id = ?
      AND i.status IN ('approved', 'ongoing', 'completed')
    ORDER BY il.id DESC
    LIMIT 1
", [$id, $enterpriseId]);

if (!$intern || empty($intern['letter_id'])) {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page(403, 'Chưa đủ điều kiện in giấy giới thiệu', 'Chỉ được phép in giấy giới thiệu khi có giấy giới thiệu chính thức đã cấp (issued) còn hiệu lực.', 'dashboard.php');
    }
    http_response_code(403);
    exit('Chỉ được phép in giấy giới thiệu khi có giấy giới thiệu chính thức đã cấp (issued) còn hiệu lực.');
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giấy giới thiệu thực tập - <?= htmlE($intern['full_name']) ?></title>
    <style>
        body { font-family: 'Times New Roman', serif; padding: 50px; line-height: 1.6; }
        .header { text-align: center; margin-bottom: 50px; }
        .title { text-align: center; font-size: 20px; font-weight: bold; text-transform: uppercase; margin-bottom: 30px; }
        .content { margin-bottom: 30px; }
        .footer { margin-top: 50px; display: flex; justify-content: space-between; }
        .signature { text-align: center; width: 250px; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="header">
        <p>BỘ GIÁO DỤC VÀ ĐÀO TẠO</p>
        <p><strong>TRƯỜNG ĐẠI HỌC KỸ THUẬT - CÔNG NGHỆ CẦN THƠ</strong></p>
        <hr style="width: 200px;">
    </div>

    <div class="title">GIẤY GIỚI THIỆU THỰC TẬP</div>

    <div class="content">
        <p>Kính gửi: Ban Lãnh đạo <strong><?= htmlE($intern['enterprise_name']) ?></strong></p>
        <p>Trường Đại học Kỹ thuật - Công nghệ Cần Thơ trân trọng giới thiệu sinh viên:</p>
        <ul>
            <li>Họ và tên: <strong><?= htmlE($intern['full_name']) ?></strong></li>
            <li>Mã số sinh viên: <strong><?= htmlE($intern['student_code']) ?></strong></li>
            <li>Ngành đào tạo: Công nghệ thông tin</li>
        </ul>
        <p>Đến thực tập tại quý đơn vị với đề tài: <strong><?= htmlE($intern['topic_title'] ?: 'Đề tài thực tập doanh nghiệp') ?></strong></p>
        <?php
            $letterFrom = !empty($intern['start_date'])
                ? date('d/m/Y', strtotime((string)$intern['start_date']))
                : (!empty($intern['issued_at']) ? date('d/m/Y', strtotime((string)$intern['issued_at'])) : date('d/m/Y', strtotime((string)$intern['created_at'])));
            $letterTo = !empty($intern['end_date']) ? (' đến ngày ' . date('d/m/Y', strtotime((string)$intern['end_date']))) : ' đến khi hoàn thành đề tài';
        ?>
        <p>Thời gian thực tập: Từ ngày <?= $letterFrom ?><?= $letterTo ?>.</p>
        <p>Rất mong quý đơn vị tạo điều kiện giúp đỡ sinh viên hoàn thành tốt đợt thực tập.</p>
        <p>Trân trọng cảm ơn./.</p>
    </div>

    <div class="footer">
        <div class="signature">
            <p><strong>SINH VIÊN</strong></p>
            <br><br><br>
            <p><?= htmlE($intern['full_name']) ?></p>
        </div>
        <div class="signature">
            <p>TP. Cần Thơ, ngày <?= date('d') ?> tháng <?= date('m') ?> năm <?= date('Y') ?></p>
            <p><strong>XÁC NHẬN CỦA KHOA/TRƯỜNG</strong></p>
            <br><br><br>
            <p>(Ký tên và đóng dấu)</p>
        </div>
    </div>

    <div class="no-print" style="margin-top: 50px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 20px; cursor: pointer;">IN GIẤY NÀY</button>
        <button onclick="window.history.back()" style="padding: 10px 20px; cursor: pointer;">QUAY LẠI</button>
    </div>
</body>
</html>
