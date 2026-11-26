<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../services/DocumentGeneratorService.php';

use App\Services\DocumentGeneratorService;

checkRoles(['dean', 'secretary', 'admin']);

$renderExportError = static function (int $statusCode, string $title, string $message): never {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        render_error_page($statusCode, $title, $message, 'internship_monitor.php');
    }
    http_response_code($statusCode);
    exit($message);
};

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    $renderExportError(400, 'Thiếu mã hồ sơ thực tập', 'Thiếu ID thực tập để kết xuất hồ sơ sinh viên.');
}

try {
    // 1. Fetch Internship & Student Info
    $internship = fetchOne("
        SELECT i.*, u.full_name as student_name, u.username as student_code, u.class_name,
               e.name as enterprise_name, t.title as topic_title,
               ta.co_mentor_name
        FROM enterprise_internships i
        JOIN users u ON i.student_id = u.id
        JOIN enterprises e ON i.enterprise_id = e.id
        LEFT JOIN enterprise_topics t ON i.topic_id = t.id
        LEFT JOIN topic_applications ta ON i.application_id = ta.id AND ta.status = 'accepted'
        WHERE i.id = ?
    ", [$id]);

    if (!$internship) {
        $renderExportError(404, 'Không tìm thấy hồ sơ', 'Không tìm thấy dữ liệu thực tập theo mã yêu cầu.');
    }

    // 2. Fetch Weekly Reports
    $reports = fetchAll("
        SELECT * FROM enterprise_weekly_reports 
        WHERE internship_id = ? 
        ORDER BY week_number ASC
    ", [$id]);

    // 3. Generate HTML Template
    $html = "
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #1e293b; padding: 20px; }
        .header { text-align: center; margin-bottom: 40px; border-bottom: 2px solid #0f172a; padding-bottom: 20px; }
        .title { font-size: 24px; font-weight: bold; color: #0f172a; margin-bottom: 5px; }
        .subtitle { font-size: 10px; font-weight: bold; color: #64748b; text-transform: uppercase; letter-spacing: 2px; }
        
        .info-grid { width: 100%; margin-bottom: 40px; border-collapse: collapse; }
        .info-box { background: #f8fafc; border: 1px solid #e2e8f0; padding: 20px; border-radius: 15px; }
        .label { font-size: 9px; font-weight: bold; color: #94a3b8; text-transform: uppercase; margin-bottom: 5px; }
        .value { font-size: 14px; font-weight: bold; color: #0f172a; }

        .section-title { font-size: 14px; font-weight: bold; color: #0f172a; border-left: 4px solid #2563eb; padding-left: 10px; margin: 30px 0 20px 0; }
        
        .report-card { border: 1px solid #e2e8f0; border-radius: 12px; padding: 15px; margin-bottom: 15px; page-break-inside: avoid; }
        .report-header { display: table; width: 100%; margin-bottom: 10px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; }
        .week-num { display: table-cell; font-weight: bold; color: #2563eb; }
        .report-date { display: table-cell; text-align: right; color: #94a3b8; font-size: 10px; }
        .report-content { font-style: italic; color: #475569; line-height: 1.6; margin-top: 10px; }
        
        .footer { margin-top: 50px; text-align: center; font-size: 10px; color: #94a3b8; }
    </style>

    <div class='header'>
        <div class='subtitle'>Smart-Thesis B2B Ecosystem</div>
        <div class='title'>HỒ SƠ THEO DÕI THỰC TẬP</div>
        <div style='font-size: 12px; color: #64748b; margin-top: 10px;'>Mã hồ sơ: #INT-" . str_pad($id, 5, '0', STR_PAD_LEFT) . "</div>
    </div>

    <table class='info-grid'>
        <tr>
            <td width='50%' style='padding-right: 10px;'>
                <div class='info-box'>
                    <div class='label'>Thực tập sinh</div>
                    <div class='value'>" . htmlspecialchars($internship['student_name']) . "</div>
                    <div style='font-size: 11px; color: #64748b; margin-top: 5px;'>MSSV: " . htmlspecialchars((string)$internship['student_code'], ENT_QUOTES, 'UTF-8') . " | Lớp: " . htmlspecialchars((string)($internship['class_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') . "</div>
                </div>
            </td>
            <td width='50%' style='padding-left: 10px;'>
                <div class='info-box'>
                    <div class='label'>Đơn vị tiếp nhận</div>
                    <div class='value'>" . htmlspecialchars($internship['enterprise_name']) . "</div>
                    <div style='font-size: 11px; color: #64748b; margin-top: 5px;'>Mentor: " . htmlspecialchars((string)($internship['co_mentor_name'] ?? 'Chưa phân công'), ENT_QUOTES, 'UTF-8') . "</div>
                </div>
            </td>
        </tr>
    </table>

    <div class='info-box' style='margin-bottom: 40px;'>
        <div class='label'>Đề tài thực hiện</div>
        <div class='value'>" . htmlspecialchars((string)($internship['topic_title'] ?? 'Chưa gắn đề tài doanh nghiệp'), ENT_QUOTES, 'UTF-8') . "</div>
    </div>

    <div class='section-title'>NHẬT KÝ TIẾN ĐỘ THỰC TẬP (LOGBOOK)</div>
    ";

    if (empty($reports)) {
        $html .= "<div style='text-align: center; color: #94a3b8; padding: 40px;'>Chưa có báo cáo nào được ghi nhận.</div>";
    } else {
        foreach ($reports as $r) {
            $status = htmlspecialchars(strtoupper((string)($r['status'] ?? 'pending')));
            $statusCol = ($r['status'] === 'approved') ? '#10b981' : (($r['status'] === 'revision_required') ? '#f43f5e' : '#f59e0b');
            $paper = trim((string)($r['report_paper'] ?? ''));
            $product = trim((string)($r['report_product'] ?? ''));
            $bodyParts = [];
            if ($paper !== '') {
                $bodyParts[] = "<strong>Báo cáo học thuật:</strong> " . nl2br(htmlspecialchars($paper));
            }
            if ($product !== '') {
                $bodyParts[] = "<strong>Tiến độ sản phẩm:</strong> " . nl2br(htmlspecialchars($product));
            }
            $reportHtml = !empty($bodyParts) ? implode('<br>', $bodyParts) : '<em>Chưa ghi nhận nội dung chi tiết.</em>';

            $html .= "
            <div class='report-card'>
                <div class='report-header'>
                    <div class='week-num'>TUẦN " . (int)$r['week_number'] . "</div>
                    <div class='report-date'>" . date('d/m/Y H:i', strtotime((string)$r['created_at'])) . " | <span style='color: $statusCol'>$status</span></div>
                </div>
                <div class='report-content'>" . $reportHtml . "</div>
            </div>
            ";
        }
    }

    $html .= "
    <div class='footer'>
        <p>Báo cáo được trích xuất tự động từ hệ thống Smart-Thesis vào lúc " . date('d/m/Y H:i:s') . "</p>
        <p>Tài liệu trích xuất từ nhật ký thực tập chính thức trên hệ thống Smart-Thesis (chưa gắn chứng thực TSA cho bản xuất PDF này).</p>
    </div>
    ";

    // 4. Render PDF
    $docService = new DocumentGeneratorService($conn);
    
    // We need to access the private renderPdf method, so we might need to modify the service 
    // or just use Dompdf directly here as the service already has it as a dependency.
    
    require_once '../vendor/autoload.php';
    $options = new \Dompdf\Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');
    $dompdf = new \Dompdf\Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $filename = "Profile_Thuc_tap_" . str_replace(' ', '_', $internship['student_name']) . ".pdf";
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $dompdf->output();

} catch (Throwable $e) {
    error_log("[Export Student Profile Error] " . $e->getMessage());
    $renderExportError(500, 'Lỗi kết xuất hồ sơ PDF', 'Không thể tạo tệp hồ sơ sinh viên. Vui lòng thử lại sau.');
}
