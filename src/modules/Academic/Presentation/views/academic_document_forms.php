<?php
declare(strict_types=1);
use SmartThesis\Modules\Academic\Domain\AcademicDocumentTemplateCatalog as Catalog;
$p=$document['payload'];$template=$p['template'];$code=$template['code'];$m=$p['source']['metadata'];$fields=$p['fields'];
$track=($m['track'] ?? '')==='internship'?'THỰC TẬP TỐT NGHIỆP':'ĐỒ ÁN / KHÓA LUẬN TỐT NGHIỆP';
$statusLabels=[
    'none'=>'Chưa nộp',
    'draft'=>'Bản nháp',
    'pending'=>'Chờ duyệt',
    'submitted'=>'Đã nộp',
    'approved'=>'Đã duyệt',
    'in_progress'=>'Đang thực hiện',
    'completed'=>'Hoàn tất',
    'verified'=>'Đã xác minh',
    'finalized'=>'Đã chốt',
    'flagged'=>'Cảnh báo lệch điểm',
    'rejected'=>'Từ chối',
    'cancelled'=>'Đã hủy',
    'canceled'=>'Đã hủy',
    'revision_required'=>'Yêu cầu chỉnh sửa',
    'in_review'=>'Đang thẩm định',
    'not_eligible'=>'Chưa đủ điều kiện',
    'passed'=>'Đạt',
    'failed'=>'Không đạt',
    'scheduled'=>'Đã lên lịch',
    'ongoing'=>'Đang thực hiện',
    'open'=>'Đang mở',
    'closed'=>'Đã đóng',
];
$formatStatus=static function (mixed $raw) use ($statusLabels): string {
    $val=(string)($raw ?? '');
    $key=strtolower(trim($val));
    return $statusLabels[$key] ?? $val;
};
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><title><?= htmlspecialchars((string)($template['title']),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></title><style>
@page{margin:18mm 17mm 22mm}body{font-family:'DejaVu Sans',sans-serif;font-size:10.5pt;line-height:1.5;color:#111}h1{text-align:center;font-size:16pt;margin:20px 0 8px}h2{font-size:11pt;margin:16px 0 5px}table{width:100%;border-collapse:collapse}th,td{padding:6px;border:1px solid #777;vertical-align:top;overflow-wrap:anywhere}thead{display:table-header-group}tr{page-break-inside:avoid}.letterhead td{width:50%;text-align:center;border:0;font-size:9pt}.notice{font-size:9pt;color:#7a2020}.muted{font-size:8pt;color:#555}.field{white-space:normal;overflow-wrap:anywhere}.signatures td{text-align:center;width:33%;height:65px}.cover{text-align:center;padding-top:45px}.cover h1{margin-top:65px;font-size:20pt}.cover p{margin-top:24px}</style></head><body>
<table class="letterhead"><tr><td>UBND THÀNH PHỐ CẦN THƠ<br><strong>TRƯỜNG ĐẠI HỌC<br>KỸ THUẬT - CÔNG NGHỆ CẦN THƠ</strong><br>Khoa: <?= htmlspecialchars((string)($m['department'] ?? 'Chưa xác lập'),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></td><td><strong>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</strong><br>Độc lập - Tự do - Hạnh phúc</td></tr></table>
<?php
$docStatus = (string)($document['status'] ?? 'DRAFT');
$isSignedDoc = in_array($docStatus, ['SIGNED_APP_DOCUMENT', 'PARTIALLY_SIGNED'], true);
$isFinalizedGrade = strtolower((string)($m['grading_status'] ?? '')) === 'finalized';
?>
<p class="notice"><?= $isSignedDoc
    ? 'VĂN BẢN ỨNG DỤNG ĐÃ KÝ SỐ (Ed25519) — Lưu vết điện tử theo chuẩn RFC 8785; không thay thế con dấu pháp nhân hoặc chữ ký số CA của Nhà trường. PDF đóng băng không thay đổi sau khi ký.'
    : 'BẢN NHÁP VĂN BẢN ỨNG DỤNG — Chưa ký số; không thay thế quyết định học vụ, chữ ký CA hoặc dấu của Nhà trường.' ?></p>
<?php if(in_array($code,['BM31','BM32'],true)): ?>
<div class="cover"><h1><?= htmlspecialchars((string)($track),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></h1><p>Ngành / Khoa: <?= htmlspecialchars((string)($m['department'] ?? 'Chưa xác lập'),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></p><h1><?= htmlspecialchars((string)($m['topic_title'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></h1><p>Sinh viên: <?= htmlspecialchars((string)($m['student_name'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?><br>MSSV: <?= 'MSSV chưa được xác lập' ?></p><p>Hướng dẫn: <?= htmlspecialchars((string)($m['supervisor_name'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></p><p>Cần Thơ — Năm học <?= htmlspecialchars((string)($m['academic_year'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></p></div>
<?php else: ?>
<h1><?= htmlspecialchars((string)($template['title']),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></h1><p style="text-align:center"><?= htmlspecialchars((string)($track),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?><br>Đợt <?= htmlspecialchars((string)($m['semester'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?> — Năm học <?= htmlspecialchars((string)($m['academic_year'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></p>
<?php if($code==='BM13'): ?>
<h2>Nguồn danh sách Hội đồng cấp khoa</h2>
<p class="notice">Chưa có nguồn Hội đồng cấp khoa được xác lập. Không sử dụng danh sách sinh viên, Ban chấm từng phiên hoặc bảng legacy thay cho quyết định thành lập Hội đồng.</p>
<table><thead><tr><th>TT</th><th>Họ và tên kèm học hàm/học vị</th><th>Chức danh trong Hội đồng</th><th>Chuyên ngành được đào tạo</th><th>Đơn vị công tác</th></tr></thead><tbody><tr><td colspan="5">Chưa có danh sách thành viên có căn cứ. Đây không phải xác nhận rằng Hội đồng chưa được thành lập.</td></tr></tbody></table>
<p>Văn bản chỉ là bản nháp cấu trúc; chưa thể ký hoặc phát hành.</p>
<?php elseif($template['scope']==='registration'): ?><p><strong>Sinh viên:</strong> <?= htmlspecialchars((string)($m['student_name'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?> — <strong>MSSV:</strong> <?= 'MSSV chưa được xác lập' ?> — <strong>Lớp:</strong> <?= htmlspecialchars((string)($m['class_name'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?><br><strong>Đề tài:</strong> <?= htmlspecialchars((string)($m['topic_title'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?><br><strong>CBHD:</strong> <?= htmlspecialchars((string)($m['supervisor_name'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></p>
<?php else: ?><table><thead><tr><th>STT</th><th>MSSV / Họ tên</th><th>Đề tài</th><th>CBHD</th><th>Trạng thái nguồn</th></tr></thead><tbody><?php foreach($p['source']['rows'] as $i=>$row): ?><tr><td><?= $i+1 ?></td><td><?= 'MSSV chưa được xác lập' ?><br><?= htmlspecialchars((string)($row['student_name']),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></td><td><?= htmlspecialchars((string)($row['topic_title']),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></td><td><?= htmlspecialchars((string)($row['supervisor_name']),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></td><td><?= htmlspecialchars($formatStatus($row['status'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></td></tr><?php endforeach; ?></tbody></table><p class="notice">Danh sách dữ liệu nguồn trong phạm vi đã chọn; chưa tự chứng minh đủ điều kiện hoặc quyết định bổ nhiệm/giao đề tài.</p><?php endif; ?>
<?php if($code==='BM11'): ?><p>Trân trọng giới thiệu sinh viên có tên trên liên hệ đơn vị tiếp nhận theo nội dung dưới đây.</p><?php $period=$m['internship'] ?? null; ?><p>Thời gian thực tập: <?= $period && $period['start_date'] && $period['end_date']?htmlspecialchars((string)($period['start_date'].' đến '.$period['end_date']),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'):'Chưa có thời gian thực tập được xác nhận' ?>.<br>Đơn vị thực tập nguồn: <?= htmlspecialchars((string)($period['enterprise_name'] ?? 'Chưa xác lập'),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></p><p class="notice"><?= $isSignedDoc
    ? 'Văn bản lưu vết điện tử đã ký số Ed25519 phục vụ tra cứu; giấy giới thiệu có mã QR xác thực chính thức tiếp tục sử dụng song song trên luồng giấy giới thiệu của Nhà trường.'
    : 'Bản nháp này chưa phát hành giấy giới thiệu. Giấy đã phát hành và QR hợp lệ tiếp tục sử dụng luồng giấy giới thiệu hiện hữu.' ?></p><?php endif; ?>
<?php foreach($template['fields'] as $key=>$label): ?><h2><?= htmlspecialchars((string)($label),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></h2><div class="field"><?= isset($fields[$key]) && $fields[$key]!==''?nl2br(htmlspecialchars((string)($fields[$key]),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')):'Chưa có nội dung' ?></div><?php endforeach; ?>
<?php if($code==='BM18' && !empty($m['reports'])): ?><h2>Báo cáo tiến độ nguồn</h2><table><thead><tr><th>Tuần</th><th>Nội dung thực hiện</th><th>Phản hồi</th><th>Trạng thái</th></tr></thead><tbody><?php foreach($m['reports'] as $row): ?><tr><td><?= (int)$row['week_number'] ?></td><td><?= nl2br(htmlspecialchars((string)($row['report_paper'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')) ?><br><?= nl2br(htmlspecialchars((string)($row['report_product'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')) ?></td><td><?= nl2br(htmlspecialchars((string)($row['lecturer_comment'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')) ?></td><td><?= htmlspecialchars($formatStatus($row['status'] ?? ''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<?php if($code==='BM26A'): ?><h2>Đánh giá 13 tiêu chí của đơn vị</h2><table><thead><tr><th>STT</th><th>Nội dung</th><th>Xếp loại do đại diện nhập</th></tr></thead><tbody><?php $ratings=['GIOI'=>'Giỏi (8,5–10)','KHA'=>'Khá (7,0–8,4)','TRUNG_BINH'=>'Trung bình (4,0–6,9)','KEM'=>'Kém (<4,0)'];foreach(Catalog::enterpriseCriteria() as $i=>$label): ?><tr><td><?= $i+1 ?></td><td><?= htmlspecialchars((string)($label),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></td><td><?= htmlspecialchars((string)($ratings[$fields['criterion_'.($i+1)] ?? ''] ?? 'Chưa đánh giá'),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></td></tr><?php endforeach; ?></tbody></table><p class="notice">Không tự quy đổi nhãn thành điểm số hoặc trung bình. Ký xác nhận của đại diện ứng dụng không thay dấu pháp nhân.</p><?php endif; ?>
<?php if(in_array($code,['BM22','BM23B','BM24'],true)): ?><h2>Phiếu điểm / rubric</h2><p>Chưa cấu hình rubric chi tiết được khoa phê duyệt. Văn bản này ghi nhận nội dung nhận xét; không ghi điểm vào hồ sơ học thuật.</p><?php endif; ?>
<?php if($code==='BM25'): ?><h2>Ghi nhận nội dung phiên họp &amp; ranh giới bảng điểm</h2><p class="notice"><?= $isFinalizedGrade
    ? 'Biên bản lưu vết nội dung phiên họp Ban chấm. Điểm tổng kết chính thức đã được Nhà trường chốt và công bố tại mục Kết quả đánh giá; chữ ký trên văn bản này không trực tiếp thay đổi bảng điểm.'
    : 'Biên bản lưu vết nội dung phiên họp Ban chấm; điểm tổng kết chính thức đang chờ Hội đồng và Khoa chốt công bố riêng theo quy chế. Không dùng chữ ký văn bản này để tự chốt điểm.' ?></p><?php endif; ?>
<?php endif; ?>
<?php if($template['signature_slots']): ?><h2>Vị trí ký ứng dụng được yêu cầu</h2><table class="signatures"><tr><?php $slots=['student'=>'Sinh viên','supervisor'=>'Cán bộ hướng dẫn','examiner'=>'Cán bộ phản biện','chair'=>'Trưởng ban','secretary'=>'Thư ký','assessor'=>'Thành viên Ban chấm','enterprise'=>'Đại diện doanh nghiệp','delegated'=>'Người được phân công / ủy quyền'];foreach($template['signature_slots'] as $slot): ?><td><strong><?= htmlspecialchars((string)($slots[$slot]),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></strong><br><span class="muted">Chữ ký tách rời; xem tệp xác minh riêng</span></td><?php endforeach; ?></tr></table><?php else: ?><p>Biểu mẫu này không yêu cầu ký.</p><?php endif; ?>
<?php $templateVersionLabel = ((string)$template['version'] === 'CTUT_339_ADAPTED_FORMS_V1') ? 'CTUT QĐ 339 (Biểu mẫu v1)' : (string)$template['version']; ?>
<p class="muted">Mẫu <?= htmlspecialchars((string)($code),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?> — <?= htmlspecialchars($templateVersionLabel,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?>. Nguồn cấu trúc SHA256 <?= htmlspecialchars((string)($template['source_sha256']),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?>, đoạn <?= (int)$template['source_paragraphs'][0] ?>–<?= (int)$template['source_paragraphs'][1] ?>. Chuyển thể theo chuẩn dự án 339; không thay đổi bản nguồn hoặc hồ sơ lịch sử. Người chuẩn bị ID<?= (int)$p['created_by'] ?>, thời điểm <?= htmlspecialchars((string)($p['created_at']),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?>.</p>
</body></html>
