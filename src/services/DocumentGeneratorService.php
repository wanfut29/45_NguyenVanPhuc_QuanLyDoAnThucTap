<?php

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;
use PDO;

require_once __DIR__ . '/LocalQRGenerator.php';
require_once __DIR__ . '/DocumentVerificationReference.php';

/**
 * DocumentGeneratorService
 * 
 * Xuất các biểu mẫu văn bản (PDF) dựa trên template HTML.
 */
class DocumentGeneratorService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Xuất Giấy giới thiệu thực tập
     */
    public function generateIntroductionLetter(int $letterId): string
    {
        $sql = "SELECT il.*, u.full_name as student_name, u.username as student_code, u.class_name, 
                       u.department as major_name, u.email as student_email,
                       e.name as enterprise_name, e.address as enterprise_address,
                       COALESCE(t.title, et.title) as topic_title, 
                       COALESCE(t.type, 'internship') as topic_type,
                       ei.start_date as internship_start_date,
                       ei.end_date as internship_end_date
                FROM introduction_letters il
                JOIN users u ON il.student_id = u.id
                LEFT JOIN enterprises e ON il.enterprise_id = e.id
                LEFT JOIN registrations r ON il.registration_id = r.id
                LEFT JOIN topics t ON r.topic_id = t.id
                LEFT JOIN topic_applications ta ON il.topic_application_id = ta.id
                LEFT JOIN enterprise_topics et ON ta.topic_id = et.id
                LEFT JOIN enterprise_internships ei
                  ON ei.student_id = il.student_id AND ei.enterprise_id = il.enterprise_id
                 AND ei.status IN ('approved', 'ongoing', 'completed')
                 AND (
                   (il.registration_id IS NOT NULL AND il.topic_application_id IS NULL
                    AND ei.registration_id = il.registration_id AND r.student_id = il.student_id)
                   OR
                   (il.registration_id IS NULL AND il.topic_application_id IS NOT NULL
                    AND ei.application_id = il.topic_application_id AND ta.student_id = il.student_id
                    AND et.enterprise_id = il.enterprise_id)
                   OR
                   (il.registration_id IS NOT NULL AND il.topic_application_id IS NOT NULL
                    AND ei.registration_id = il.registration_id AND ei.application_id = il.topic_application_id
                    AND r.student_id = il.student_id AND ta.student_id = il.student_id
                    AND et.enterprise_id = il.enterprise_id)
                 )
                WHERE il.id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$letterId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) return "";

        // A letter does not establish an internship period. Only its explicitly
        // linked, identity-matched internship may supply dates.
        $internshipPeriod = 'Chưa có thời gian thực tập được xác nhận';
        $startRaw = $data['internship_start_date'] ?? '';
        $endRaw = $data['internship_end_date'] ?? '';
        $start = is_string($startRaw) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $startRaw) : false;
        $end = is_string($endRaw) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $endRaw) : false;
        if ($start !== false && $end !== false
            && $start->format('Y-m-d') === $startRaw && $end->format('Y-m-d') === $endRaw
            && $end >= $start) {
            $internshipPeriod = 'Từ ngày ' . $start->format('d/m/Y')
                . ' đến ngày ' . $end->format('d/m/Y');
        }

        $letterDateRaw = !empty($data['issued_at']) ? (string)$data['issued_at'] : (string)($data['created_at'] ?? '');
        $letterTs = $letterDateRaw !== '' ? strtotime($letterDateRaw) : false;
        $letterDate = ($letterTs !== false && $letterTs > 0)
            ? (new \DateTimeImmutable())->setTimestamp($letterTs)
            : new \DateTimeImmutable();
        $dateStr = $letterDate->format('d');
        $monthStr = $letterDate->format('m');
        $yearStr = $letterDate->format('Y');

        $deanName = 'Ban Chủ nhiệm Khoa';
        $deanStmt = $this->db->query("SELECT academic_rank, full_name FROM users WHERE role = 'dean' AND is_active = 1 ORDER BY id ASC LIMIT 1");
        $deanRow = $deanStmt ? $deanStmt->fetch(PDO::FETCH_ASSOC) : false;
        if (is_array($deanRow) && trim((string)($deanRow['full_name'] ?? '')) !== '') {
            $cleanName = trim((string)$deanRow['full_name']);
            $cleanRank = trim((string)($deanRow['academic_rank'] ?? ''));
            if ($cleanRank !== '') {
                $normRank = rtrim($cleanRank, '. ');
                if (
                    stripos($cleanName, $normRank) === 0
                    || preg_match('/^(GS(\.TS)?|PGS(\.TS)?|TS|ThS|CN|KS|GV)\.?\s/iu', $cleanName) === 1
                ) {
                    $deanName = $cleanName;
                } else {
                    $deanName = $normRank . '. ' . $cleanName;
                }
            } else {
                $deanName = $cleanName;
            }
        }

        $isIssued = ($data['status'] === 'issued');
        $watermark = match ($data['status']) {
            'pending' => 'BẢN NHÁP - CHƯA PHÊ DUYỆT',
            'canceled' => 'ĐÃ HỦY - KHÔNG CÒN HIỆU LỰC',
            'lost' => 'ĐÃ BÁO MẤT - KHÔNG CÒN HIỆU LỰC',
            default => '',
        };
        $verifyUrl = DocumentVerificationReference::letterUrl($data);
        $verifyBase64 = null;
        if ($verifyUrl !== null) {
            try {
                $verifyBase64 = LocalQRGenerator::generateBase64($verifyUrl);
            } catch (\Throwable $e) {
                error_log('DOCUMENT_QR_UNAVAILABLE');
            }
        }
        $publicReferenceCode = $isIssued ? DocumentVerificationReference::publicToken($data['qr_token'] ?? null) : null;
        $verificationBlock = $verifyBase64 !== null
            ? "<img src='{$verifyBase64}' alt='QR tra cứu trạng thái phát hành' style='width:110px;height:110px;'>"
            : "<span style='font-size:9px;'>QR: NOT_AVAILABLE</span>";
        $verificationText = $verifyBase64 !== null
            ? "Quét để tra cứu trạng thái phát hành giấy giới thiệu tại /verify-letter.php. Không xác nhận chữ ký số, tiếp nhận thực tập hoặc blockchain."
                . ($publicReferenceCode !== null ? "<br><span style='font-family:DejaVu Sans Mono,monospace;font-size:8px;color:#333;'>Mã tra cứu công khai: " . htmlspecialchars($publicReferenceCode, ENT_QUOTES, 'UTF-8') . "</span>" : "")
            : "Chưa có tham chiếu xác minh công khai hợp lệ; không xác nhận văn bản đã phát hành.";

        $batchHtml = ($isIssued && !empty($data['batch_number']))
            ? "<br><span style='font-size:11px;'>Đợt: " . htmlspecialchars((string)$data['batch_number'], ENT_QUOTES, 'UTF-8') . "</span>"
            : '';

        $html = "
        <style>
            body { font-family: 'DejaVu Sans', sans-serif; font-size: 13px; line-height: 1.5; color: #000; padding: 20px; }
            .header-table { width: 100%; border: none; margin-bottom: 20px; }
            .header-left { width: 45%; text-align: center; vertical-align: top; }
            .header-right { width: 55%; text-align: center; vertical-align: top; }
            .line { border-top: 1px solid #000; width: 120px; margin: 3px auto; }
            .line-long { border-top: 1px solid #000; width: 220px; margin: 3px auto; }
            .title { text-align: center; font-size: 16px; font-weight: bold; margin: 35px 0 25px 0; }
            .content { margin: 25px 0; text-align: justify; }
            .content p { margin: 8px 0; }
            .signature-table { width: 100%; border: none; margin-top: 30px; }
            .sig-col { width: 50%; text-align: center; vertical-align: top; }
            .bold { font-weight: bold; }
            .italic { font-style: italic; }
            .qr-container { position: absolute; right: 40px; top: 120px; text-align: center; width: 100px; }
            .qr-label { font-size: 7px; color: #666; font-weight: bold; margin-top: 5px; }
            .watermark { position: absolute; top: 40%; left: 15%; font-size: 40px; color: rgba(255,0,0,0.1); transform: rotate(-30deg); font-weight: bold; pointer-events: none; }
        </style>

        " . ($watermark !== '' ? "<div class='watermark'>$watermark</div>" : "") . "

        <table class='header-table'>
            <tr>
                <td class='header-left'>
                    UBND THÀNH PHỐ CẦN THƠ<br>
                    <span class='bold'>TRƯỜNG ĐẠI HỌC</span><br>
                    <span class='bold'>KỸ THUẬT - CÔNG NGHỆ CẦN THƠ</span>
                    <div class='line'></div>
                    Số: " . htmlspecialchars((string)($data['id'] ?? '.......'), ENT_QUOTES, 'UTF-8') . "/GGT-ĐHKTCN" . $batchHtml . "
                </td>
                <td class='header-right'>
                    <span class='bold'>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</span><br>
                    <span class='bold'>Độc lập - Tự do - Hạnh phúc</span>
                    <div class='line-long'></div>
                    <span class='italic'>Cần Thơ, ngày $dateStr tháng $monthStr năm $yearStr</span>
                </td>
            </tr>
        </table>

        <div class='title'>GIẤY GIỚI THIỆU</div>

        <div class='content'>
            <p><span class='bold'>Kính gửi:</span> " . htmlspecialchars((string)($data['enterprise_name'] ?? ''), ENT_QUOTES, 'UTF-8') . "</p>
            
            <p>Trường Đại học Kỹ thuật - Công nghệ Cần Thơ trân trọng giới thiệu:</p>
            <p>Sinh viên: <span class='bold'>" . htmlspecialchars((string)($data['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') . "</span>, MSSV: <span class='bold'>" . htmlspecialchars((string)($data['student_code'] ?? ''), ENT_QUOTES, 'UTF-8') . "</span></p>
            <p>Lớp: <span class='bold'>" . htmlspecialchars((string)($data['class_name'] ?? '.......'), ENT_QUOTES, 'UTF-8') . "</span>, Ngành: <span class='bold'>" . htmlspecialchars((string)($data['major_name'] ?? '.......'), ENT_QUOTES, 'UTF-8') . "</span></p>
            <p>Đến liên hệ thực tập tại Quý đơn vị về việc: <span class='bold'>" . ($data['topic_type'] === 'thesis' ? 'Thực hiện Đồ án/Khóa luận tốt nghiệp' : 'Thực tập tốt nghiệp') . "</span>.</p>
            <p>Thời gian thực tập: " . htmlspecialchars($internshipPeriod, ENT_QUOTES, 'UTF-8') . ".</p>
            <p>Trong quá trình thực tập, sinh viên phải tuyệt đối chấp hành các quy định của Quý cơ quan và hoàn thành tốt nội dung thực tập.</p>
            <p>Rất mong Quý cơ quan tạo điều kiện giúp đỡ để sinh viên hoàn thành nhiệm vụ.</p>
            <p>Trân trọng cảm ơn./.</p>
        </div>

        <table class='signature-table'>
            <tr>
                <td class='sig-col'>
                    <span class='bold'>Ý KIẾN CỦA ĐƠN VỊ</span><br>
                    <span class='italic'>(Ký tên và đóng dấu)</span>
                </td>
                <td class='sig-col'>
                    <span class='bold'>TL. HIỆU TRƯỞNG</span><br>
                    <span class='bold'>TRƯỞNG KHOA CÔNG NGHỆ THÔNG TIN</span><br>
                    <span class='italic'>(Ký tên và đóng dấu)</span>
                    <br><br><br>
                    <span class='bold'>" . htmlspecialchars($deanName, ENT_QUOTES, 'UTF-8') . "</span>
                </td>
            </tr>
        </table>

        <div style='margin-top:30px;border-top:1px solid #eee;padding-top:10px;page-break-inside:avoid;'>
            <table style='width:100%;border:none;'>
                <tr>
                    <td style='width:25%;vertical-align:middle;text-align:center;'>$verificationBlock</td>
                    <td style='width:75%;vertical-align:middle;font-size:10px;color:#555;'>
                        <strong>Tra cứu giấy giới thiệu Smart-Thesis</strong><br>$verificationText
                    </td>
                </tr>
            </table>
        </div>
        ";

        return $this->renderPdf($html);
    }

    /**
     * Render PDF bytes cho Giấy xác nhận tiếp nhận (BM12) ở chế độ chỉ đọc (không ghi file/DB).
     */
    public function renderAcceptanceFormBytes(int $letterId): string
    {
        $data = $this->fetchAcceptanceFormRow($letterId);
        if (!$data) {
            return '';
        }

        return $this->buildAcceptanceFormPdf($data);
    }

    /**
     * Xuất Giấy xác nhận tiếp nhận (Acceptance Form) với mộc điện tử
     */
    public function generateAcceptanceForm(int $letterId): string
    {
        $data = $this->fetchAcceptanceFormRow($letterId);
        if (!$data) return "";

        $pdfContent = $this->buildAcceptanceFormPdf($data);
        
        // 1. Lưu file vào local uploads/acceptance_forms
        $safeStudentCode = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)($data['student_code'] ?? (string)$letterId));
        $filename = 'BM12_' . $safeStudentCode . '_' . time() . '.pdf';
        $baseSrcDir = realpath(__DIR__ . '/../') ?: dirname(__DIR__);
        $dirPath = $baseSrcDir . '/uploads/acceptance_forms/';
        if (!is_dir($dirPath)) {
            mkdir($dirPath, 0755, true);
        }
        $savePath = $dirPath . $filename;
        file_put_contents($savePath, $pdfContent);

        // 2. Chỉ đẩy lên Google Drive khi GOOGLE_DRIVE_ENABLED === 'true' và có webViewLink xác thực
        $finalPath = $filename;
        if (getenv('GOOGLE_DRIVE_ENABLED') === 'true') {
            try {
                require_once __DIR__ . '/GoogleDriveService.php';
                $driveService = new \GoogleDriveService();
                $driveResult = $driveService->uploadFile($savePath, $filename, 'application/pdf');
                
                if (is_array($driveResult)
                    && !empty($driveResult['webViewLink'])
                    && is_string($driveResult['webViewLink'])
                    && str_starts_with($driveResult['webViewLink'], 'https://')) {
                    $finalPath = $driveResult['webViewLink'];
                    if (is_file($savePath)) {
                        @unlink($savePath);
                    }
                }
            } catch (\Throwable $e) {
                error_log("❌ Lỗi tích hợp Google Drive: " . $e->getMessage());
            }
        }

        // 3. Cập nhật database với Link Drive hoặc Tên file local
        $updateSql = "UPDATE introduction_letters SET acceptance_form_pdf = ? WHERE id = ?";
        $updateStmt = $this->db->prepare($updateSql);
        $updateStmt->execute([$finalPath, $letterId]);

        return $finalPath;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchAcceptanceFormRow(int $letterId): ?array
    {
        $sql = "SELECT il.*, u.full_name as student_name, u.username as student_code,
                       e.name as enterprise_name, e.seal_image_path
                FROM introduction_letters il
                JOIN users u ON il.student_id = u.id
                JOIN enterprises e ON il.enterprise_id = e.id
                WHERE il.id = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$letterId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($data) ? $data : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function buildAcceptanceFormPdf(array $data): string
    {
        $onboardRaw = !empty($data['onboarded_at']) ? (string)$data['onboarded_at'] : '';
        $onboardTs = $onboardRaw !== '' ? strtotime($onboardRaw) : false;
        $onboardDate = ($onboardTs !== false && $onboardTs > 0)
            ? (new \DateTimeImmutable())->setTimestamp($onboardTs)
            : new \DateTimeImmutable();
        $dateStr = $onboardDate->format('d');
        $monthStr = $onboardDate->format('m');
        $yearStr = $onboardDate->format('Y');
        $onboardFormatted = $onboardDate->format('d/m/Y');

        // Xử lý con dấu
        $sealBase64 = '';
        if (!empty($data['seal_image_path'])) {
            $sealPath = __DIR__ . '/../uploads/seals/' . basename((string)$data['seal_image_path']);
            if (is_file($sealPath)) {
                $sealBase64 = 'data:image/png;base64,' . base64_encode((string)file_get_contents($sealPath));
            }
        }

        $html = "
        <style>
            body { font-family: 'DejaVu Sans', sans-serif; font-size: 14px; line-height: 1.6; }
            .header { text-align: center; margin-bottom: 40px; }
            .title { text-align: center; font-size: 18px; font-weight: bold; margin-bottom: 30px; }
            .content { margin-bottom: 50px; text-align: justify; }
            .footer-table { width: 100%; margin-top: 50px; }
            .sig-col { width: 50%; text-align: center; position: relative; height: 180px; }
            .seal-img { 
                position: absolute; 
                right: 30px; 
                bottom: 20px; 
                width: 140px; 
                z-index: 10;
                opacity: 0.9;
            }
            .sig-text { position: absolute; width: 100%; bottom: 100px; font-weight: bold; }
        </style>

        <div class='header'>
            CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM<br>
            Độc lập - Tự do - Hạnh phúc<br>
            <div style='border-top: 1px solid #000; width: 160px; margin: 5px auto;'></div>
        </div>

        <div class='title'>GIẤY XÁC NHẬN TIẾP NHẬN SINH VIÊN THỰC TẬP</div>

        <div class='content'>
            <p>Đơn vị: <b>" . htmlspecialchars((string)($data['enterprise_name'] ?? ''), ENT_QUOTES, 'UTF-8') . "</b></p>
            <p>Xác nhận tiếp nhận sinh viên: <b>" . htmlspecialchars((string)($data['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') . "</b>, MSSV: <b>" . htmlspecialchars((string)($data['student_code'] ?? ''), ENT_QUOTES, 'UTF-8') . "</b></p>
            <p>Đến thực tập tại đơn vị kể từ ngày " . htmlspecialchars($onboardFormatted, ENT_QUOTES, 'UTF-8') . ".</p>
            <p>Trong quá trình thực tập, đơn vị sẽ tạo điều kiện và hướng dẫn sinh viên hoàn thành các nội dung chuyên môn theo quy định của Nhà trường.</p>
        </div>

        <p style='text-align: right; font-style: italic;'>Ngày $dateStr tháng $monthStr năm $yearStr</p>

        <table class='footer-table'>
            <tr>
                <td class='sig-col'></td>
                <td class='sig-col'>
                    <div class='sig-text'>ĐẠI DIỆN ĐƠN VỊ TIẾP NHẬN</div>
                    <div style='margin-top: 20px; font-size: 12px; color: #666;'><i>(Đã ký và đóng dấu điện tử)</i></div>
                    " . ($sealBase64 ? "<img src='{$sealBase64}' class='seal-img'>" : "") . "
                </td>
            </tr>
        </table>
        ";

        return $this->renderPdf($html);
    }

    /**
     * Xuất Biên bản họp Hội đồng (Minutes)
     */
    public function generateCouncilMinutes(int $councilId): string
    {
        throw new \LogicException('COUNCIL_SESSION_MINUTES_NOT_IMPLEMENTED: use authorized per-registration assessment documents.');
    }
    /**
     * BM 1.2: Danh sách đề xuất đề tài được HĐKHĐT khoa phê duyệt
     */
    public function generateTopicList(int $roundId): string
    {
        if ($roundId > 0) {
            $stmt = $this->db->prepare("
                SELECT t.*, u.full_name as lecturer_name 
                FROM topics t
                JOIN users u ON t.lecturer_id = u.id
                WHERE t.approval_status = 'approved'
                  AND t.deleted_at IS NULL
                  AND (
                      EXISTS (SELECT 1 FROM topic_offerings toff WHERE toff.topic_id = t.id AND toff.round_id = ?)
                      OR EXISTS (SELECT 1 FROM registrations r WHERE r.topic_id = t.id AND r.round_id = ?)
                  )
            ");
            $stmt->execute([$roundId, $roundId]);
        } else {
            $stmt = $this->db->prepare("
                SELECT t.*, u.full_name as lecturer_name 
                FROM topics t
                JOIN users u ON t.lecturer_id = u.id
                WHERE t.approval_status = 'approved' AND t.deleted_at IS NULL
            ");
            $stmt->execute();
        }
        $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $dateStr = date('d'); $monthStr = date('m'); $yearStr = date('Y');

        $html = "
        <style>
            body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; }
            .header { text-align: center; width: 100%; margin-bottom: 30px; }
            .title { text-align: center; font-weight: bold; font-size: 14px; margin-bottom: 20px; }
            .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            .table th, .table td { border: 1px solid black; padding: 5px; text-align: left; }
            .footer { margin-top: 30px; width: 100%; }
            .sig { width: 50%; text-align: center; float: right; }
        </style>
        <div class='header'>
            TRƯỜNG ĐẠI HỌC KỸ THUẬT - CÔNG NGHỆ CẦN THƠ<br>
            <span style='font-weight:bold'>KHOA CÔNG NGHỆ THÔNG TIN</span>
        </div>
        <div class='title'>DANH SÁCH ĐỀ TÀI ĐỒ ÁN/KHÓA LUẬN TỐT NGHIỆP, THỰC TẬP TỐT NGHIỆP<br>Đợt $roundId năm học $yearStr</div>
        
        <table class='table'>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Tên đề tài</th>
                    <th>Mục tiêu</th>
                    <th>Giảng viên đề xuất</th>
                </tr>
            </thead>
            <tbody>";
        foreach ($topics as $idx => $t) {
            $html .= "<tr>
                <td>" . ($idx + 1) . "</td>
                <td>" . htmlspecialchars($t['title']) . "</td>
                <td>" . htmlspecialchars($t['description'] ?? '') . "</td>
                <td>" . htmlspecialchars($t['lecturer_name']) . "</td>
            </tr>";
        }
        $html .= "</tbody></table>
        <div class='footer'>
            <div class='sig'>
                Cần Thơ, ngày $dateStr tháng $monthStr năm $yearStr<br>
                <span style='font-weight:bold'>HỘI ĐỒNG KHOA HỌC VÀ ĐÀO TẠO KHOA</span>
            </div>
        </div>";

        return $this->renderPdf($html);
    }

    /**
     * BM 2.1: Danh sách Ban chấm Đồ án/Khóa luận & Phân công Phản biện Thực tập (QĐ 369/QĐ-ĐHKTCN)
     *
     * @param array<string, mixed> $options
     */
    public function renderCouncilListBM21Html(int $roundId, array $options = []): string
    {
        if ($roundId <= 0) {
            throw new \DomainException('INVALID_ACADEMIC_ROUND');
        }

        $esc = static fn (mixed $v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $roundStmt = $this->db->prepare('SELECT id, semester, academic_year FROM registration_rounds WHERE id = ? LIMIT 1');
        $roundStmt->execute([$roundId]);
        $round = $roundStmt->fetch(PDO::FETCH_ASSOC);
        if (!$round) {
            throw new \DomainException('INVALID_ACADEMIC_ROUND');
        }

        $semester = (string) ($round['semester'] ?? '...');
        $year = (string) ($round['academic_year'] ?? '20...-20...');
        $cohort = trim((string) ($options['cohort'] ?? ''));
        $majorName = trim((string) ($options['major_name'] ?? 'Công nghệ thông tin'));
        $facultyName = trim((string) ($options['faculty_name'] ?? 'Công nghệ thông tin'));
        $decisionNumber = trim((string) ($options['decision_number'] ?? '........'));
        $decisionDate = trim((string) ($options['decision_date'] ?? ('ngày ' . date('d') . ' tháng ' . date('m') . ' năm ' . date('Y'))));

        // 1. Danh sách bảo vệ Đồ án/Khóa luận tốt nghiệp gắn đúng đợt học vụ
        $thesisStmt = $this->db->prepare("
            SELECT d.id AS defense_id, u.full_name AS student_name, u.username AS student_code,
                   u.class_name, u.department, t.title AS topic_title
            FROM defenses d
            JOIN registrations r ON d.registration_id = r.id
            LEFT JOIN defense_councils c ON c.id = d.council_id
            JOIN users u ON r.student_id = u.id
            JOIN topics t ON r.topic_id = t.id
            WHERE r.round_id = ? AND d.round_id = ? AND (c.round_id = ? OR d.council_id IS NULL)
              AND t.type = 'thesis' AND d.deleted_at IS NULL AND d.status <> 'cancelled'
            ORDER BY u.username ASC, d.id ASC
        ");
        $thesisStmt->execute([$roundId, $roundId, $roundId]);
        $thesisDefenses = $thesisStmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Danh sách Thực tập tốt nghiệp gắn đúng đợt học vụ
        $internStmt = $this->db->prepare("
            SELECT d.id AS defense_id, r.id AS registration_id, u.full_name AS student_name,
                   u.username AS student_code, u.class_name, t.title AS topic_title
            FROM defenses d
            JOIN registrations r ON d.registration_id = r.id
            LEFT JOIN defense_councils c ON c.id = d.council_id
            JOIN users u ON r.student_id = u.id
            JOIN topics t ON r.topic_id = t.id
            WHERE r.round_id = ? AND d.round_id = ? AND (c.round_id = ? OR d.council_id IS NULL)
              AND t.type = 'internship' AND d.deleted_at IS NULL AND d.status <> 'cancelled'
            ORDER BY u.username ASC, d.id ASC
        ");
        $internStmt->execute([$roundId, $roundId, $roundId]);
        $internDefenses = $internStmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Ánh xạ thành viên Ban chấm theo vai trò chuẩn (Chủ tịch, Thư ký, Phản biện, Ủy viên)
        $membersMap = [];
        $defenseIds = array_values(array_unique(array_filter(array_map(
            static fn (array $row): int => (int) ($row['defense_id'] ?? 0),
            array_merge($thesisDefenses, $internDefenses)
        ))));
        if ($defenseIds !== []) {
            $placeholders = implode(',', array_fill(0, count($defenseIds), '?'));
            $memStmt = $this->db->prepare("
                SELECT dcm.defense_id, dcm.council_role, u.full_name
                FROM defense_council_members dcm
                JOIN users u ON dcm.lecturer_id = u.id
                WHERE dcm.defense_id IN ($placeholders)
                ORDER BY dcm.defense_id ASC, dcm.lecturer_id ASC
            ");
            $memStmt->execute($defenseIds);
            foreach ($memStmt->fetchAll(PDO::FETCH_ASSOC) as $m) {
                $membersMap[(int) $m['defense_id']][(string) $m['council_role']] = (string) $m['full_name'];
            }
        }

        // Bổ sung CBPB từ hồ sơ INTERNSHIP_SETUP đã duyệt nếu TTTN chưa gán qua defense_council_members
        $internExaminerMap = [];
        $internRegIds = array_values(array_unique(array_filter(array_map(
            static fn (array $row): int => (int) ($row['registration_id'] ?? 0),
            $internDefenses
        ))));
        if ($internRegIds !== []) {
            $regPlaceholders = implode(',', array_fill(0, count($internRegIds), '?'));
            $setupStmt = $this->db->prepare("
                SELECT a.registration_id, a.content
                FROM academic_assessment_records a
                WHERE a.registration_id IN ($regPlaceholders)
                  AND a.kind = 'INTERNSHIP_SETUP' AND a.state = 'APPROVED'
                ORDER BY a.id ASC
            ");
            $setupStmt->execute($internRegIds);
            $examinerIdsByReg = [];
            foreach ($setupStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $decoded = json_decode((string) $row['content'], true);
                if (!empty($decoded['examiner_id'])) {
                    $examinerIdsByReg[(int) $row['registration_id']] = (int) $decoded['examiner_id'];
                }
            }
            if ($examinerIdsByReg !== []) {
                $uidPlaceholders = implode(',', array_fill(0, count($examinerIdsByReg), '?'));
                $uStmt = $this->db->prepare("SELECT id, full_name FROM users WHERE id IN ($uidPlaceholders)");
                $uStmt->execute(array_values($examinerIdsByReg));
                $namesById = [];
                foreach ($uStmt->fetchAll(PDO::FETCH_ASSOC) as $u) {
                    $namesById[(int) $u['id']] = (string) $u['full_name'];
                }
                foreach ($examinerIdsByReg as $rid => $eid) {
                    if (isset($namesById[$eid])) {
                        $internExaminerMap[$rid] = $namesById[$eid];
                    }
                }
            }
        }

        $html = "
        <style>
            body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; line-height: 1.4; color: #000; }
            .doc-tag { font-weight: bold; font-size: 11px; margin-bottom: 12px; }
            .header-text { text-align: center; font-weight: bold; font-size: 12.5px; margin-bottom: 3px; text-transform: uppercase; }
            .sub-header { text-align: center; font-weight: normal; margin-bottom: 10px; font-size: 11px; }
            .table { width: 100%; border-collapse: collapse; margin-top: 10px; margin-bottom: 10px; }
            .table th, .table td { border: 1px solid #000; padding: 5px; text-align: center; vertical-align: middle; word-wrap: break-word; }
            .table th { background: #f3f4f6; font-weight: bold; font-size: 9.5px; }
            .text-left { text-align: left; }
            .bold { font-weight: bold; }
            .italic { font-style: italic; }
            .section-title { font-weight: bold; font-size: 11.5px; margin-top: 18px; margin-bottom: 6px; }
            .footer-sig { margin-top: 28px; text-align: center; float: right; width: 45%; }
        </style>

        <div class='doc-tag'>BM 2.1 - Danh sách Ban chấm (Kèm theo QĐ số 369/QĐ-ĐHKTCN ngày 03/04/2025)</div>

        <div class='header-text'>DANH SÁCH BAN CHẤM ĐỒ ÁN/KHÓA LUẬN TỐT NGHIỆP,</div>
        <div class='header-text'>PHÂN CÔNG CÁN BỘ PHẢN BIỆN CHẤM BÁO CÁO THỰC TẬP TỐT NGHIỆP</div>
        <div class='sub-header'>
            " . ($cohort !== '' ? ('Khóa ' . $esc($cohort) . ' | ') : '') . "Đợt " . $esc($semester) . " | Năm học " . $esc($year) . "<br>
            Ngành: " . $esc($majorName) . " &nbsp;&nbsp;|&nbsp;&nbsp; Khoa: " . $esc($facultyName) . "
        </div>
        <div class='italic' style='text-align:center; margin-bottom:18px; font-size:10px;'>
            (Đính kèm Quyết định số " . $esc($decisionNumber) . " /QĐ-ĐHKTCN " . $esc($decisionDate) . "<br>
            về việc thành lập Ban chấm Đồ án/Khóa luận tốt nghiệp, phân công cán bộ phản biện chấm báo cáo Thực tập tốt nghiệp<br>
            của Hiệu trưởng Trường Đại học Kỹ thuật - Công nghệ Cần Thơ)
        </div>

        <div class='section-title'>1. Ban chấm Đồ án/Khóa luận tốt nghiệp</div>
        <table class='table'>
            <thead>
                <tr>
                    <th width='4%'>STT</th>
                    <th width='10%'>MSSV</th>
                    <th width='15%'>Họ và tên</th>
                    <th width='9%'>Lớp</th>
                    <th width='7%'>Khóa</th>
                    <th width='22%'>Tên đề tài</th>
                    <th width='11%'>Thư ký</th>
                    <th width='11%'>Phản biện</th>
                    <th width='11%'>Trưởng ban</th>
                </tr>
            </thead>
            <tbody>";

        if (empty($thesisDefenses)) {
            $html .= "<tr><td colspan='9' class='italic'>Chưa có dữ liệu bảo vệ Đồ án/Khóa luận tốt nghiệp trong đợt này.</td></tr>";
        } else {
            foreach ($thesisDefenses as $idx => $d) {
                $did = (int) ($d['defense_id'] ?? 0);
                $m = $membersMap[$did] ?? [];
                $rowCohort = $cohort !== '' ? $cohort : ((string) ($d['class_name'] ?? ''));
                $chairName = $m['Chủ tịch'] ?? ($m['Ủy viên'] ?? '-');
                $html .= "<tr>
                    <td>" . ($idx + 1) . "</td>
                    <td>" . $esc($d['student_code']) . "</td>
                    <td class='text-left'>" . $esc($d['student_name']) . "</td>
                    <td>" . $esc($d['class_name'] ?? 'N/A') . "</td>
                    <td>" . $esc($rowCohort !== '' ? $rowCohort : '-') . "</td>
                    <td class='text-left'>" . $esc($d['topic_title']) . "</td>
                    <td>" . $esc($m['Thư ký'] ?? '-') . "</td>
                    <td>" . $esc($m['Phản biện'] ?? '-') . "</td>
                    <td>" . $esc($chairName) . "</td>
                </tr>";
            }
        }

        $html .= "</tbody></table>
        <div class='italic'>Danh sách có " . count($thesisDefenses) . " đề tài / " . count($thesisDefenses) . " sinh viên.</div>

        <div class='section-title'>2. Phân công cán bộ phản biện chấm báo cáo thực tập tốt nghiệp</div>
        <table class='table'>
            <thead>
                <tr>
                    <th width='5%'>STT</th>
                    <th width='12%'>MSSV</th>
                    <th width='19%'>Họ và tên</th>
                    <th width='11%'>Lớp</th>
                    <th>Tên đề tài</th>
                    <th width='18%'>Phản biện</th>
                </tr>
            </thead>
            <tbody>";

        if (empty($internDefenses)) {
            $html .= "<tr><td colspan='6' class='italic'>Chưa có dữ liệu phân công phản biện Thực tập tốt nghiệp trong đợt này.</td></tr>";
        } else {
            foreach ($internDefenses as $idx => $d) {
                $did = (int) ($d['defense_id'] ?? 0);
                $rid = (int) ($d['registration_id'] ?? 0);
                $m = $membersMap[$did] ?? [];
                $examiner = $m['Phản biện'] ?? ($internExaminerMap[$rid] ?? '-');
                $html .= "<tr>
                    <td>" . ($idx + 1) . "</td>
                    <td>" . $esc($d['student_code']) . "</td>
                    <td class='text-left'>" . $esc($d['student_name']) . "</td>
                    <td>" . $esc($d['class_name'] ?? 'N/A') . "</td>
                    <td class='text-left'>" . $esc($d['topic_title']) . "</td>
                    <td>" . $esc($examiner) . "</td>
                </tr>";
            }
        }

        $html .= "</tbody></table>
        <div class='italic'>Danh sách có " . count($internDefenses) . " sinh viên / " . count($internDefenses) . " đề tài.</div>

        <div class='footer-sig'>
            Cần Thơ, ngày " . date('d') . " tháng " . date('m') . " năm " . date('Y') . "<br>
            <span class='bold'>CHỦ TỊCH HỘI ĐỒNG ĐATN/KLTN, TTTN</span><br>
            <span class='italic'>(Ký và ghi rõ họ tên)</span>
        </div>";

        return $html;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function generateCouncilListBM21(int $roundId, array $options = []): string
    {
        return $this->renderPdf($this->renderCouncilListBM21Html($roundId, $options));
    }


    /**
     * BM 2.6.a: Phiếu đánh giá kết quả thực tập tốt nghiệp
     */
    public function generateInternshipEvaluation(int $internshipId): string
    {
        $sql = "SELECT ev.*, i.student_id, i.is_locked, i.signed_at, i.score, i.digital_signature, i.digital_signature_hash,
                       u.full_name, u.username as student_code,
                       COALESCE(t.title, rt.title, 'Thực tập doanh nghiệp') as topic_title, e.name as enterprise_name
                FROM enterprise_evaluations ev
                JOIN enterprise_internships i ON ev.internship_id = i.id
                JOIN users u ON i.student_id = u.id
                LEFT JOIN enterprise_topics t ON i.topic_id = t.id
                LEFT JOIN registrations r ON i.registration_id = r.id
                LEFT JOIN topics rt ON r.topic_id = rt.id
                JOIN enterprises e ON i.enterprise_id = e.id
                WHERE ev.internship_id = ?
                ORDER BY ev.id DESC
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$internshipId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) return "";

        $criteria = array_values(\SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature::CRITERIA_LABELS);

        $docTs = !empty($data['signed_at']) ? (strtotime((string)$data['signed_at']) ?: time()) : time();
        $dateStr = date('d', $docTs); $monthStr = date('m', $docTs); $yearStr = date('Y', $docTs);

        $html = "
        <style>
            body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; line-height: 1.4; color: #333; }
            .header-table { width: 100%; border: none; margin-bottom: 20px; }
            .header-left, .header-right { width: 50%; text-align: center; vertical-align: top; }
            .title { text-align: center; font-size: 16px; font-weight: bold; margin: 20px 0; text-transform: uppercase; }
            .info-table { width: 100%; margin-bottom: 15px; border-collapse: collapse; }
            .info-table td { padding: 3px; vertical-align: top; }
            .main-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            .main-table th, .main-table td { border: 1px solid #000; padding: 6px; text-align: center; }
            .main-table th { background: #f2f2f2; font-weight: bold; }
            .main-table td.criteria-name { text-align: left; }
            .footer-table { width: 100%; margin-top: 30px; border: none; }
            .sig-col { width: 50%; text-align: center; vertical-align: top; }
            .pki-badge { border: 1px solid #000; padding: 8px; display: inline-block; margin-top: 15px; font-family: monospace; font-size: 9px; text-align: left; }
        </style>

        <table class='header-table'>
            <tr>
                <td class='header-left'>
                    TRƯỜNG ĐH KỸ THUẬT - CÔNG NGHỆ CẦN THƠ<br>
                    <span style='font-weight:bold'>KHOA CÔNG NGHỆ THÔNG TIN</span><br>
                    ---------
                </td>
                <td class='header-right'>
                    <span style='font-weight:bold'>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</span><br>
                    <span style='font-weight:bold'>Độc lập - Tự do - Hạnh phúc</span><br>
                    ---------
                </td>
            </tr>
        </table>

        <p style='text-align: right; font-style: italic; font-size: 9px;'>BM 2.6.a (Ban hành kèm theo QĐ số 339/QĐ-ĐHKTCN)</p>

        <div class='title'>PHIẾU ĐÁNH GIÁ KẾT QUẢ THỰC TẬP TỐT NGHIỆP</div>

        <table class='info-table'>
            <tr>
                <td width='20%'>Họ tên sinh viên:</td>
                <td width='45%'><span style='font-weight:bold'>" . htmlspecialchars($data['full_name']) . "</span></td>
                <td width='10%'>MSSV:</td>
                <td><span style='font-weight:bold'>" . htmlspecialchars($data['student_code']) . "</span></td>
            </tr>
            <tr>
                <td>Tên đề tài:</td>
                <td colspan='3'><span style='font-weight:bold'>" . htmlspecialchars($data['topic_title'] ?? 'N/A') . "</span></td>
            </tr>
            <tr>
                <td>Đơn vị thực tập:</td>
                <td colspan='3'><span style='font-weight:bold'>" . htmlspecialchars($data['enterprise_name']) . "</span></td>
            </tr>
        </table>

        <table class='main-table'>
            <thead>
                <tr>
                    <th width='5%'>STT</th>
                    <th class='criteria-name'>Nội dung đánh giá</th>
                    <th width='15%'>Điểm tối đa</th>
                    <th width='15%'>Điểm đạt</th>
                </tr>
            </thead>
            <tbody>";

        $decodedJsonScores = (!empty($data['score_json']) && is_string($data['score_json']))
            ? json_decode($data['score_json'], true)
            : null;
        $hasJsonScores = is_array($decodedJsonScores) && count($decodedJsonScores) === 13;
        $jsonScoreVals = $hasJsonScores ? array_values($decodedJsonScores) : [];
        $rawScores = [];
        foreach ($criteria as $i => $name) {
            $score = $hasJsonScores && is_numeric($jsonScoreVals[$i] ?? null)
                ? (float)$jsonScoreVals[$i]
                : (float)($data['criteria_' . ($i + 1)] ?? 0);
            $rawScores[] = $score;
            $html .= "
                <tr>
                    <td>" . ($i + 1) . "</td>
                    <td class='criteria-name'>" . htmlspecialchars($name) . "</td>
                    <td>10</td>
                    <td>" . number_format($score, 2) . "</td>
                </tr>";
        }

        $totalScore = ($data['total_score'] !== null && $data['total_score'] !== '')
            ? (float)$data['total_score']
            : \SmartThesis\Modules\Evaluation\Domain\OfficialGradingPolicyQd369::convertEnterpriseBm26b($rawScores);

        $html .= "
                <tr style='font-weight:bold; background:#f9f9f9;'>
                    <td colspan='2'>TỔNG CỘNG (Quy đổi hệ 10 - BM 2.6.b)</td>
                    <td>10.00</td>
                    <td>" . number_format($totalScore, 2) . "</td>
                </tr>
            </tbody>
        </table>

        <div style='margin-top: 15px;'>
            <p><span style='font-weight:bold'>Nhận xét của đơn vị:</span></p>
            <div style='border: 1px solid #000; padding: 10px; min-height: 50px;'>
                " . nl2br(htmlspecialchars($data['comment'] ?? '')) . "
            </div>
        </div>";

        $hasStoredSig = trim((string)($data['digital_signature'] ?? '')) !== ''
            || trim((string)($data['digital_signature_hash'] ?? '')) !== '';
        $sigBadgeHtml = '';
        if ($hasStoredSig) {
            $inspectSig = class_exists(\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::class)
                ? \SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::inspectEnterpriseEvaluationStatus($data)
                : ['pki_verified' => false, 'pki_label' => 'Biên nhận xác thực đã lưu', 'digest_preview' => ''];
            $digestRaw = trim((string)($inspectSig['digest_preview'] ?? ''));
            if ($digestRaw === '') {
                $fallbackDigest = trim((string)($data['digital_signature_hash'] ?? $data['digital_signature'] ?? ''));
                $digestRaw = substr($fallbackDigest, 0, 24) . (strlen($fallbackDigest) > 24 ? '...' : '');
            }
            $sigTitle = !empty($inspectSig['pki_verified'])
                ? 'XÁC THỰC CHỮ KÝ MẬT MÃ HỢP LỆ'
                : 'BIÊN NHẬN XÁC THỰC ĐÃ GHI NHẬN';
            $signedAtStr = trim((string)($data['signed_at'] ?? ''));
            $sigBadgeHtml = "<div class='pki-badge'>"
                . htmlspecialchars($sigTitle) . "<br>"
                . "Trạng thái: " . htmlspecialchars((string)($inspectSig['pki_label'] ?? '')) . "<br>"
                . ($signedAtStr !== '' ? "Thời điểm: " . htmlspecialchars($signedAtStr) . "<br>" : '')
                . "Mã đối chiếu: " . htmlspecialchars($digestRaw)
                . "</div>";
        }

        $html .= "
        <table class='footer-table'>
            <tr>
                <td class='sig-col'>
                    <span style='font-weight:bold'>SINH VIÊN</span><br><br><br><br><br>
                    " . htmlspecialchars($data['full_name']) . "
                </td>
                <td class='sig-col'>
                    TP. Cần Thơ, ngày $dateStr tháng $monthStr năm $yearStr<br>
                    <span style='font-weight:bold'>XÁC NHẬN CỦA ĐƠN VỊ THỰC TẬP</span><br>
                    <span style='font-style:italic; font-size:9px;'>(Ký tên và đóng dấu)</span><br>
                    {$sigBadgeHtml}
                </td>
            </tr>
        </table>";

        return $this->renderPdf($html);
    }

    /**
     * BM 2.6.a: Bảng điểm tổng hợp kết quả thực tập (Summary Sheet)
     */
    public function generateInternshipSummary(int $roundId): string
    {
        if ($roundId > 0) {
            $sql = "SELECT i.id, u.full_name, u.username as student_code, u.class_name, 
                           e.name as enterprise_name, ev.total_score
                    FROM enterprise_internships i
                    JOIN users u ON i.student_id = u.id
                    JOIN enterprises e ON i.enterprise_id = e.id
                    LEFT JOIN enterprise_evaluations ev ON i.id = ev.internship_id
                    LEFT JOIN registrations r ON i.registration_id = r.id
                    WHERE (i.status = 'completed' OR i.grading_status = 'finalized')
                      AND r.round_id = ?
                    ORDER BY u.class_name ASC, u.username ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$roundId]);
        } else {
            $sql = "SELECT i.id, u.full_name, u.username as student_code, u.class_name, 
                           e.name as enterprise_name, ev.total_score
                    FROM enterprise_internships i
                    JOIN users u ON i.student_id = u.id
                    JOIN enterprises e ON i.enterprise_id = e.id
                    LEFT JOIN enterprise_evaluations ev ON i.id = ev.internship_id
                    WHERE i.status = 'completed' OR i.grading_status = 'finalized'
                    ORDER BY u.class_name ASC, u.username ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
        }
        $list = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $dateStr = date('d'); $monthStr = date('m'); $yearStr = date('Y');

        $html = "
        <style>
            body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; }
            .header { text-align: center; margin-bottom: 25px; }
            .title { text-align: center; font-weight: bold; font-size: 14px; margin-bottom: 20px; text-transform: uppercase; }
            .table { width: 100%; border-collapse: collapse; }
            .table th, .table td { border: 1px solid black; padding: 6px; text-align: center; }
            .table th { background: #f2f2f2; }
            .table td.left { text-align: left; }
            .footer { margin-top: 40px; width: 100%; }
            .sig { width: 50%; float: right; text-align: center; }
        </style>";

        $html .= "
        <div class='header'>
            TRƯỜNG ĐẠI HỌC KỸ THUẬT - CÔNG NGHỆ CẦN THƠ<br>
            <span style='font-weight:bold'>KHOA CÔNG NGHỆ THÔNG TIN</span>
        </div>

        <div class='title'>BẢNG TỔNG HỢP KẾT QUẢ THỰC TẬP TỐT NGHIỆP<br>Học kỳ " . date('Y') . "</div>

        <table class='table'>
            <thead>
                <tr>
                    <th width='5%'>STT</th>
                    <th width='12%'>MSSV</th>
                    <th width='25%'>Họ và tên</th>
                    <th width='10%'>Lớp</th>
                    <th>Đơn vị thực tập</th>
                    <th width='10%'>Điểm</th>
                    <th width='12%'>Ghi chú</th>
                </tr>
            </thead>
            <tbody>";

        foreach ($list as $idx => $item) {
            $html .= "
                <tr>
                    <td>" . ($idx + 1) . "</td>
                    <td>" . htmlspecialchars($item['student_code']) . "</td>
                    <td class='left'>" . htmlspecialchars($item['full_name']) . "</td>
                    <td>" . htmlspecialchars($item['class_name'] ?? '-') . "</td>
                    <td class='left'>" . htmlspecialchars($item['enterprise_name']) . "</td>
                    <td><span style='font-weight:bold'>" . ($item['total_score'] ?? '-') . "</span></td>
                    <td></td>
                </tr>";
        }

        $html .= "
            </tbody>
        </table>

        <div class='footer'>
            <div class='sig'>
                Cần Thơ, ngày $dateStr tháng $monthStr năm $yearStr<br>
                <span style='font-weight:bold'>LÃNH ĐẠO KHOA</span>
            </div>
        </div>";

        return $this->renderPdf($html);
    }
    
    /** Internal persisted supervisor form. Not an invented official BM2.2 rubric. */
    public function generateSupervisorReviewBM22(int $registrationId): string
    {
        $document=\SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge::assessmentDocument($registrationId,(int)currentUser(),[currentRole() ?? ''],'ASSESSOR');
        if (!$document['record']) throw new \DomainException('Chưa có phiếu riêng của GVHD đã lưu.');
        return \SmartThesis\Modules\Evaluation\Presentation\AssessmentDocumentRenderer::pdf($document);
    }

    private function renderPdf(string $html): string
    {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isFontSubsettingEnabled', false);

        if (!str_contains(strtolower($html), '<html')) {
            $html = '<!DOCTYPE html><html lang="vi"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"/></head><body>' . $html . '</body></html>';
        }

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
