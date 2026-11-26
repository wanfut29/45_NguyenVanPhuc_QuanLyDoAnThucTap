<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../config/db.php';
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Shared\Infrastructure\Security\CsrfManager;
$actor=(int)currentUser();
$reg_id=filter_var($_GET['reg_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ?: 0;
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
$renderGradingError = static function (int $code, string $title, string $message): never {
    if (file_exists(__DIR__ . '/../includes/error_page.php')) {
        require_once __DIR__ . '/../includes/error_page.php';
        if (function_exists('render_error_page')) {
            render_error_page($code, $title, $message, 'council.php');
        }
    }
    http_response_code($code);
    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeMsg = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $safeTitle . '</title>'
        . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0f172a;color:#e2e8f0;font-family:system-ui,-apple-system,sans-serif;padding:1.5rem}.card{max-width:32rem;width:100%;background:#1e293b;border:1px solid #334155;border-radius:1.5rem;padding:2rem;box-shadow:0 20px 50px rgba(0,0,0,.35)}.code{font-size:.75rem;font-weight:800;letter-spacing:.15em;color:#f87171;text-transform:uppercase}.title{margin:.5rem 0 .75rem;font-size:1.35rem;font-weight:800;color:#fff}.msg{margin:0 0 1.5rem;color:#cbd5e1;line-height:1.6}.btn{display:inline-flex;align-items:center;padding:.7rem 1.25rem;border-radius:.85rem;background:#4f46e5;color:#fff;font-weight:700;text-decoration:none;font-size:.875rem}</style>'
        . '</head><body><main class="card"><div class="code">HTTP ' . $code . '</div><h1 class="title">' . $safeTitle . '</h1><p class="msg">' . $safeMsg . '</p><a class="btn" href="council.php">Quay lại Hội đồng &amp; Đánh giá</a></main></body></html>';
    exit;
};

$role = currentRole() ?? '';
if ($actor <= 0) {
    $renderGradingError(401, 'Yêu cầu đăng nhập', 'Vui lòng đăng nhập tài khoản học vụ để truy cập phiếu chấm điểm.');
}
if (!in_array($role, ['lecturer', 'dean', 'secretary', 'admin'], true)) {
    $renderGradingError(403, 'Không có quyền truy cập', 'Tài khoản hiện tại không có thẩm quyền truy cập biểu mẫu chấm điểm (OBJECT_SCOPE_DENIED).');
}

if ($reg_id > 0 && EvaluationBridge::isCourseProjectRegistration($reg_id)) {
    $cpRes = EvaluationBridge::getCourseProjectAssessmentView($reg_id, $actor, [$role]);
    if ($cpRes->isFailure()) {
        $errCode = $cpRes->getErrorCode() ?? 'OBJECT_SCOPE_DENIED';
        $httpCode = in_array($errCode, ['AUTH_FORBIDDEN', 'OBJECT_SCOPE_DENIED'], true) ? 403 : 404;
        $renderGradingError($httpCode, 'Không thể mở phiếu chấm điểm', 'Hồ sơ không thuộc phạm vi phân công hoặc không tồn tại (' . $errCode . ').');
    }
    echo \SmartThesis\Modules\Evaluation\Presentation\CourseProjectGradingForm::html(
        $cpRes->getData(),
        CsrfManager::generateToken()
    );
    exit;
}

if ($role === 'lecturer') {
    $csrfToken = CsrfManager::generateToken();
    try {
        $neutralView = EvaluationBridge::unifiedGradingView($reg_id, $actor);
        $unifiedHtml = \SmartThesis\Modules\Evaluation\Presentation\UnifiedGradingForm::html($neutralView, $csrfToken);
    } catch (\DomainException $e) {
        $renderGradingError(403, 'Không có quyền truy cập phiếu chấm', $e->getMessage() ?: 'Bạn không thuộc thành viên chấm điểm của hồ sơ này (OBJECT_SCOPE_DENIED).');
    } catch (\Throwable $e) {
        $renderGradingError(503, 'Hồ sơ chấm điểm chưa sẵn sàng', 'Hệ thống đánh giá hiện không thể tải biểu mẫu cho hồ sơ này (GRADING_UNAVAILABLE).');
    }

    $assessRecordsHtml = '';
    try {
        $assessView = EvaluationBridge::assessmentView($reg_id, $actor, [$role]);
        if (!empty($assessView['records'])) {
            $kindLabels = ['MINUTES_DRAFT' => 'Bản nháp biên bản', 'UNLOCK_REQUEST' => 'Yêu cầu mở khóa', 'UNLOCK_APPROVAL' => 'Phê duyệt mở khóa', 'PERIOD_BINDING' => 'Quan hệ đợt học vụ', 'TP1' => 'Thành phần TP1', 'TP2' => 'Thành phần TP2', 'ASSESSOR' => 'Phiếu chấm cá nhân', 'MINUTES' => 'Biên bản tổng hợp', 'FINAL_RESULT' => 'Kết quả đã công bố', 'INTERNSHIP_SETUP' => 'Phân công thực tập', 'DISCREPANCY' => 'Giải trình chênh lệch', 'DISCIPLINE' => 'Quyết định học vụ', 'FACULTY_APPROVAL' => 'Phê duyệt cấp khoa'];
            ob_start();
            echo '<section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-10 space-y-4"><div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm"><h2 class="text-sm font-bold text-slate-900 mb-3">Hồ sơ biên bản &amp; lưu vết hội đồng</h2><div class="space-y-3">';
            foreach ($assessView['records'] as $r) {
                $body = is_array($r['content'] ?? null) ? $r['content'] : [];
                $author = fetchOne('SELECT full_name FROM users WHERE id=?', [(int)$r['actor_id']]);
                echo '<article class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-xs space-y-1">';
                echo '<div class="font-semibold text-slate-800">' . htmlE($kindLabels[$r['kind']] ?? $r['kind']) . ' — v' . (int)$r['version'] . ' · ' . htmlE($author['full_name'] ?? '') . '</div>';
                if (isset($body['remark'])) {
                    echo '<pre class="whitespace-pre-wrap font-sans text-slate-700 m-0">' . htmlE((string)$body['remark']) . '</pre>';
                }
                if (isset($body['approval_remark'])) {
                    echo '<p class="text-slate-600 m-0">Căn cứ phê duyệt: ' . htmlE((string)$body['approval_remark']) . '</p>';
                }
                echo '</article>';
            }
            echo '</div></div></section>';
            $assessRecordsHtml = (string)ob_get_clean();
        }
    } catch (\Throwable) {
        $assessRecordsHtml = '';
    }
    if ($assessRecordsHtml !== '' && str_contains($unifiedHtml, '</body></html>')) {
        $unifiedHtml = str_replace('</body></html>', $assessRecordsHtml . '</body></html>', $unifiedHtml);
    }
    echo $unifiedHtml;
    exit;
}

// Role-aware Academic Governance View for dean / secretary / admin (C01)
try {
    $view = EvaluationBridge::assessmentView($reg_id, $actor, [$role]);
} catch (\DomainException $e) {
    $renderGradingError(403, 'Không có quyền truy cập hồ sơ điều hành', $e->getMessage() ?: 'OBJECT_SCOPE_DENIED');
} catch (\Throwable $e) {
    $renderGradingError(503, 'Hồ sơ chấm chưa sẵn sàng', 'Cần triển khai migration hoặc cấu hình hợp lệ cho hồ sơ này.');
}
$reg = $view['reg'];
$readonly = $reg['grading_status'] === 'finalized' || $reg['status'] === 'completed';
$csrfToken = CsrfManager::generateToken();
$student = fetchOne('SELECT full_name,username FROM users WHERE id=?', [(int)$reg['student_id']]);
$existing_grade = EvaluationBridge::getFinalGrade($reg_id);
$kindLabels=['MINUTES_DRAFT'=>'Bản nháp biên bản','UNLOCK_REQUEST'=>'Yêu cầu mở khóa','UNLOCK_APPROVAL'=>'Phê duyệt mở khóa','PERIOD_BINDING'=>'Quan hệ đợt học vụ được xác lập','TP1'=>'Đề xuất / duyệt thái độ, chuyên cần','TP2'=>'Đề xuất / duyệt thành tích nghiên cứu','ASSESSOR'=>'Phiếu chấm cá nhân','MINUTES'=>'Biên bản tổng hợp nội bộ','FINAL_RESULT'=>'Kết quả đã công bố','INTERNSHIP_SETUP'=>'Phân công và lịch thực tập','DISCREPANCY'=>'Giải trình chênh lệch điểm','DISCIPLINE'=>'Ghi nhận quyết định học vụ / kỷ luật','FACULTY_APPROVAL'=>'Căn cứ phê duyệt học vụ cấp khoa'];
$draft=null;$unlockRequest=null;foreach($view['records'] as $record){if($record['kind']==='MINUTES_DRAFT')$draft=$record;if($record['kind']==='UNLOCK_REQUEST')$unlockRequest=$record;}
if ($unlockRequest !== null) {
    foreach ($view['records'] as $decision) {
        if (in_array($decision['kind'], ['UNLOCK_APPROVAL', 'UNLOCK_REJECTION'], true)
            && (int)($decision['content']['request_id'] ?? 0) === (int)$unlockRequest['id']) {
            $unlockRequest = null;
            break;
        }
    }
}
$bm25Fields=$draft['content']['bm25_fields'] ?? [];
$labels=['supervisor'=>'GV hướng dẫn','chair'=>'Chủ tịch','secretary'=>'Thư ký','examiner'=>'Phản biện'];
function assessmentForm(string $action, string $title, string $csrf, int $reg, ?int $record=null): void {
    echo '<form class="assessment-form no-print" method="post" action="save_grading.php"><h3>'.htmlE($title).'</h3><input type="hidden" name="action" value="'.htmlE($action).'"><input type="hidden" name="csrf_token" value="'.htmlE($csrf).'"><input type="hidden" name="reg_id" value="'.$reg.'">';
    if ($record!==null) echo '<input type="hidden" name="record_id" value="'.$record.'">';
}
function assessmentEnd(string $btnLabel = 'Lưu hồ sơ'): void { echo '<label>Nhận xét / căn cứ<textarea name="remark" required maxlength="20000" rows="4"></textarea></label><button type="submit">'.htmlE($btnLabel).'</button></form>'; }
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Hồ sơ chấm điểm — Smart-Thesis</title>
<style>body{font:16px system-ui;background:#f3f5f8;color:#172336;margin:0}main{max-width:1000px;margin:auto;padding:24px}section,form{background:white;padding:20px;margin:16px 0;border:1px solid #dde2ea;border-radius:12px}label{display:block;margin:12px 0}input,select,textarea{font:inherit;max-width:100%;box-sizing:border-box}textarea{width:100%}button{font:inherit;padding:10px 16px;cursor:pointer}table{width:100%;border-collapse:collapse}td,th{text-align:left;border-bottom:1px solid #ddd;padding:8px}pre{white-space:pre-wrap;overflow-wrap:anywhere;font:inherit}.bm25-editor{min-inline-size:0;max-width:100%;box-sizing:border-box;overflow-wrap:anywhere}.bm25-editor legend{max-width:100%;white-space:normal}.bm25-editor select{width:100%}.notice{padding:14px;background:#fff4d5}.muted{color:#586577}a{color:#1358a0}@media print{.no-print{display:none}body{background:white}section{break-inside:avoid}}</style></head><body><main>
<nav class="no-print"><a href="<?= htmlE(in_array($role,['dean','secretary','admin'],true)?'../admin/minutes_management.php':'council.php') ?>">Về danh sách</a> · <button type="button" onclick="window.print()">In hồ sơ</button> · <a href="assessment_document.php?reg_id=<?= (int)$reg_id ?>">Xem / in / PDF biên bản</a></nav>
<h1>Hồ sơ chấm điểm <?= htmlE($view['intern']?'thực tập':'đồ án / khóa luận') ?></h1>
<p><?= htmlE($student['full_name'] ?? '') ?> · <?= htmlE($student['username'] ?? '') ?> · Đăng ký #<?= (int)$reg_id ?></p><h2><?= htmlE($reg['topic_title']) ?></h2>
<p>Chuẩn nghiệp vụ dự án: Điều 9 DOCX được người vận hành chấp thuận. Phiếu nội bộ; phụ lục BM đã đối chiếu, riêng BM2.5 còn xung đột công thức và rubric chi tiết do khoa chưa có nguồn được phê duyệt. Phê duyệt trong hệ thống không phải chữ ký số.</p>
<section><h2>Thành phần và phân công</h2><p>Điểm cuối = 30% TP1 (thái độ/chuyên cần) + 10% TP2 (thành tích nghiên cứu) + 60% <?= htmlE($view['intern']?'TP4':'TP3') ?>.</p><p><?= htmlE($view['intern']?'Thực tập: trung bình GVHD và phản biện; không có hội đồng.':'Đồ án: trung bình GVHD và ba thành viên hội đồng; GVHD không tham gia hội đồng.') ?></p>
<ul><?php foreach ($view['assigned'] as $key=>$uid): $u=fetchOne('SELECT full_name FROM users WHERE id=?',[$uid]); ?><li><?= htmlE($labels[$key]) ?>: <?= htmlE($u['full_name'] ?? '') ?></li><?php endforeach; ?></ul>
<p>Lịch: <?= $view['evaluationAt'] ? htmlE((new DateTimeImmutable('@'.$view['evaluationAt']))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('d/m/Y H:i')):'Chưa được duyệt' ?>. TP1/TP2 phải duyệt trước ít nhất 3 ngày.</p></section>
<?php if ($readonly): ?><p class="notice">Hồ sơ đã chốt, chỉ đọc. <?= !$view['records']?'Điểm lịch sử được giữ nguyên; chưa có phiếu/biên bản theo phiên bản mới. Không tự tạo hồ sơ thay người chấm.':'' ?></p>
<?php elseif ($view['pending']): ?><p class="notice"><?= htmlE($view['pending']) ?></p><?php endif; ?>
<?php if ($view['summary']): ?><section><h2>Điểm tính từ hồ sơ</h2><table><?php foreach ($view['summary']['score'] as $key=>$value): if (!is_numeric($value) && $value!==null) continue; ?><tr><th><?= htmlE($key) ?></th><td><?= $value===null?'Không áp dụng':htmlE((string)$value) ?></td></tr><?php endforeach; ?></table><p class="muted">Chỉ là bản tính cho đến khi biên bản được duyệt và điểm được chốt.</p></section>
<?php elseif ($readonly && $existing_grade): ?><section><h2>Điểm lịch sử đã lưu</h2><p>Điểm cuối: <?= $existing_grade['final_score']===null?'Chưa có':htmlE((string)$existing_grade['final_score']) ?>/10. Không diễn giải lại TP lịch sử theo công thức mới.</p></section><?php endif; ?>
<?php if ($reg['grading_status']==='finalized' && $reg['status']!=='completed' && in_array($role,['dean','secretary','admin'],true)): assessmentForm('complete_project','Xác nhận hoàn tất đề tài (CompleteProjectEvaluation)',$csrfToken,$reg_id); ?><p class="muted">Kiểm tra điều kiện hậu bảo vệ, khiếu nại và lịch bảo vệ trước khi chuyển trạng thái hoàn tất.</p><?php assessmentEnd('Hoàn tất đề tài'); endif; ?>
<?php if ($readonly && $view['ownRole']!==null): assessmentForm('request_unlock','Yêu cầu mở khóa có lý do',$csrfToken,$reg_id); assessmentEnd(); endif; ?>
<?php if ($readonly && in_array($role,['dean','admin'],true) && $unlockRequest): assessmentForm('approve_unlock','Phê duyệt yêu cầu mở khóa #'.(int)$unlockRequest['id'],$csrfToken,$reg_id,(int)$unlockRequest['id']); ?><p><?= htmlE($unlockRequest['content']['reason']) ?></p><?php assessmentEnd(); endif; ?>
<?php if (!$readonly): ?>
<?php if ($role==='dean'): assessmentForm('bind_period','Xác lập đợt học vụ từ hồ sơ đã đối chiếu',$csrfToken,$reg_id); ?><p>Không tự gán đợt theo ngày. Quan hệ hội đồng/lịch/topic offering phải cùng đợt.</p><label>Đợt học vụ<select name="round_id" required><?php foreach(EvaluationBridge::assessmentPeriodChoices($reg_id,$actor,[$role]) as $period): ?><option value="<?= (int)$period['id'] ?>"><?= htmlE($period['semester'].' / '.$period['academic_year'].' / #'.$period['id']) ?></option><?php endforeach; ?></select></label><?php assessmentEnd(); endif; ?>
<?php if ($role==='dean'): assessmentForm('discipline' ,'Ghi quyết định học vụ / kỷ luật có căn cứ',$csrfToken,$reg_id); ?>
<label>Số / căn cứ quyết định <input name="decision_reference" required maxlength="20000"></label><label>Kết luận<select name="outcome"><option value="confirm_penalty">Xác nhận mức chế tài đã có trong hồ sơ (<?= (int)$reg['penalty_level'] ?>)</option><option value="failure">Quyết định không đạt do kỷ luật (điểm cuối 0)</option></select></label><p>Không tự thay đổi mức chế tài đã lưu. Biên bản và bước công bố vẫn bắt buộc.</p><?php assessmentEnd(); endif; ?>
<?php if ($view['intern'] && $role==='dean'): assessmentForm('internship_setup','Phân công phản biện độc lập và lịch thực tập',$csrfToken,$reg_id); ?>
<label>Mã tài khoản giảng viên phản biện <input type="number" name="examiner_id" min="1" required></label><label>Lịch đánh giá <input type="datetime-local" name="evaluation_date" required></label><?php assessmentEnd(); endif; ?>
<?php if ($view['ownRole']!==null): assessmentForm('assessor','Phiếu riêng — '.$labels[$view['ownRole']],$csrfToken,$reg_id); ?>
<fieldset><legend>Mục nhận xét theo mẫu nguồn (không thay công thức điểm)</legend><?php foreach(['appearance'=>'Hình thức của bài thuyết minh','drawings'=>'Bản vẽ (nếu có)','achieved'=>'Nội dung và công việc đạt được','limitations'=>'Những vấn đề còn hạn chế','conclusion'=>'Kết luận và đề nghị'] as$key=>$label): ?><label><?= htmlE($label) ?><textarea name="form_fields[<?= htmlE($key) ?>]" maxlength="20000" rows="2"></textarea></label><?php endforeach; ?><?php if($view['ownRole']==='examiner'&&!$view['intern']): foreach(['question1','question2','question3'] as$i=>$key): ?><label>Câu hỏi <?= $i+1 ?><textarea name="form_fields[<?= htmlE($key) ?>]" maxlength="20000" rows="2"></textarea></label><?php endforeach; endif; ?></fieldset><label>Điểm chuyên môn /10 <input type="number" name="score" min="0" max="10" step="0.01" required></label><label><input type="checkbox" name="declaration" value="1" required> Tôi chịu trách nhiệm về phiếu chấm của chính mình.</label><?php assessmentEnd(); endif; ?>
<?php if ($view['ownRole']==='supervisor'): assessmentForm('propose_tp1','Đề xuất TP1 — thái độ / chuyên cần',$csrfToken,$reg_id); ?><label>TP1 /10 <input type="number" name="score" min="0" max="10" step="0.01" required></label><?php assessmentEnd(); endif; if (($view['intern'] && $view['ownRole']==='examiner') || (!$view['intern'] && $view['ownRole']==='chair')): assessmentForm('propose_tp2','Đề xuất TP2 — mức thành tích cao nhất',$csrfToken,$reg_id); ?><?php if (!$view['intern']): ?><label><input type="checkbox" name="tp2_review_confirmed" value="1" required> Ban chấm đã rà soát sự liên quan, phù hợp của minh chứng với đề tài.</label><?php endif; ?><p>Không có thành tích: bỏ chọn tất cả và ghi rõ đã kiểm tra. Không cộng các mức thành tích.</p>
<?php foreach ($view['achievements'] as $proof): if ($proof['status']==='rejected') continue; ?><label><input type="checkbox" name="evidence_ids[]" value="<?= (int)$proof['id'] ?>"> <?= htmlE($proof['title']) ?> (nhóm <?= (int)$proof['type_id'] ?>; <?= $proof['status']==='pending'?'chờ xét':'đã duyệt' ?>)</label><?php endforeach; assessmentEnd(); endif; ?>
<?php if ($role==='dean'): foreach (['TP1'=>'approve_tp1','TP2'=>'approve_tp2','DISCREPANCY'=>'approve_discrepancy'] as $kind=>$action): $latest=null; foreach ($view['records'] as $r) if ($r['kind']===$kind) $latest=$r; if (!$latest || $latest['state']!=='SUBMITTED') continue; assessmentForm($action,'Duyệt '.$kind.' — phiên bản '.$latest['version'],$csrfToken,$reg_id,(int)$latest['id']); assessmentEnd(); endforeach; endif; ?>
<?php if ($view['ownRole']==='chair'): assessmentForm('discrepancy','Giải trình chênh lệch hội đồng quá 2 điểm',$csrfToken,$reg_id); assessmentEnd(); endif; ?>
<?php if (($view['intern'] && $role==='secretary') || (!$view['intern'] && $view['ownRole']==='secretary')): assessmentForm('minutes','Lập biên bản tổng hợp sau đánh giá',$csrfToken,$reg_id); ?><p>Ghi diễn biến, nhận xét và kết luận; hệ thống gắn bản tính cùng các phiếu hiện hành. Không dùng biểu mẫu này để giả lập chữ ký.</p><?php if (!$view['intern']): ?><label><input type="checkbox" name="quorum_confirmed" value="1" required> Tôi xác nhận đủ ba thành viên hội đồng tham dự đánh giá.</label><?php endif; ?><input type="hidden" name="expected_draft_id" value="<?= (int)($draft['id'] ?? 0) ?>"><label for="minutes-remark-input">Diễn biến, nhận xét và kết luận<textarea id="minutes-remark-input" data-minutes-editor name="remark" required maxlength="20000" rows="8"><?= htmlE($draft['content']['remark'] ?? '') ?></textarea></label><?php if(!$view['intern']): ?><fieldset class="bm25-editor"><legend>BM 2.5. Biên bản Ban chấm ĐA/KL — nội dung nguồn</legend><p>SOURCE_CONFLICT: chỉ sửa nội dung; ô điểm BM2.5 chưa hòa giải. Rubric/phân bố: NOT_CONFIGURED_BY_FACULTY. Quyết nghị là nội dung biên bản, không thay thao tác phê duyệt học vụ.</p><?php foreach(\SmartThesis\Modules\Evaluation\Domain\Bm25SourceContract::FIELDS as$key=>$label): ?><label for="bm25-field-<?= htmlE($key) ?>"><?= htmlE($label) ?><?php if($key==='resolution'): ?><select id="bm25-field-<?= htmlE($key) ?>" name="bm25_fields[resolution]"><option value="">Chưa ghi nhận</option><?php foreach(\SmartThesis\Modules\Evaluation\Domain\Bm25SourceContract::RESOLUTIONS as$resolution): ?><option value="<?= htmlE($resolution) ?>" <?= ($bm25Fields['resolution'] ?? '')===$resolution?'selected':'' ?>><?= htmlE($resolution) ?></option><?php endforeach; ?></select><?php else: ?><textarea id="bm25-field-<?= htmlE($key) ?>" name="bm25_fields[<?= htmlE($key) ?>]" maxlength="20000" rows="3"><?= htmlE($bm25Fields[$key] ?? '') ?></textarea><?php endif; ?></label><?php endforeach; ?></fieldset><?php endif; ?><p data-draft-status role="status">Bản nháp chưa được nộp hoặc phê duyệt.</p><button type="button" data-save-draft>Lưu bản nháp</button><button type="submit">Nộp biên bản</button></form><?php endif; ?>
<?php $minutes=null; foreach ($view['records'] as $r) if ($r['kind']==='MINUTES') $minutes=$r;
if ($minutes && $minutes['state']==='SUBMITTED' && (($view['intern'] && $role==='dean') || (!$view['intern'] && $view['ownRole']==='chair'))): assessmentForm('approve_minutes','Phê duyệt biên bản',$csrfToken,$reg_id,(int)$minutes['id']); assessmentEnd(); endif;
if ($role==='dean'): assessmentForm('faculty_approval','Ghi căn cứ phê duyệt học vụ cấp khoa',$csrfToken,$reg_id); ?><label>Số / căn cứ phê duyệt Hội đồng cấp khoa <input name="decision_reference" required maxlength="20000"></label><label><input type="checkbox" name="faculty_approval_confirmed" value="1" required> Tôi đã đối chiếu phê duyệt cấp khoa đối với kết quả hiện hành.</label><p>Ghi nhận văn bản/phê duyệt đã có; không tự coi tài khoản Trưởng khoa là Chủ tịch Hội đồng và không tạo chữ ký thay người phê duyệt.</p><?php assessmentEnd(); endif;
if (in_array($role,['dean','secretary'],true)): assessmentForm('finalize','Chốt và công bố điểm đã được duyệt',$csrfToken,$reg_id); assessmentEnd(); endif; ?>
<?php endif; ?>
<section><h2>Phiếu chấm, biên bản và dấu vết phiên bản</h2><?php if (!$view['records']): ?><p>Chưa có hồ sơ theo phiên bản mới.</p><?php endif; ?>
<?php foreach ($view['records'] as $r): $author=fetchOne('SELECT full_name FROM users WHERE id=?',[(int)$r['actor_id']]); ?><article><?php if (in_array($r['kind'],['MINUTES','ASSESSOR'],true)): ?><a class="no-print" href="assessment_document.php?reg_id=<?= (int)$reg_id ?>&amp;kind=<?= htmlE($r['kind']) ?>&amp;record_id=<?= (int)$r['id'] ?>">Xem / in / PDF phiên bản này</a><?php if(!$view['intern'] && $r['kind']==='MINUTES' && isset($r['content']['document_snapshot']['template']['bm25_template'])): ?><a class="no-print" href="assessment_document.php?reg_id=<?= (int)$reg_id ?>&amp;kind=MINUTES&amp;record_id=<?= (int)$r['id'] ?>&amp;form=BM25">BM2.5 — cấu trúc nguồn, công thức chưa hòa giải</a><?php endif; ?><?php if($r['kind']==='ASSESSOR'): $form=$r['assessor_role']==='supervisor'?'BM22':($r['assessor_role']==='examiner'?($view['intern']?'BM23B':'BM23A'):'BM24'); ?><a class="no-print" href="assessment_document.php?reg_id=<?= (int)$reg_id ?>&amp;kind=ASSESSOR&amp;record_id=<?= (int)$r['id'] ?>&amp;form=<?= htmlE($form) ?>">Mẫu nguồn <?= htmlE($form) ?></a><?php endif; ?><?php endif; ?><?php if(!$view['intern'] && $r['kind']==='MINUTES_DRAFT' && isset($r['content']['document_snapshot']['template']['bm25_template'])): ?><a class="no-print" href="assessment_document.php?reg_id=<?= (int)$reg_id ?>&amp;kind=MINUTES_DRAFT&amp;record_id=<?= (int)$r['id'] ?>&amp;form=BM25">BM2.5 — xem / in / PDF bản nháp</a><?php endif; ?><h3><?= htmlE($kindLabels[$r['kind']] ?? $r['kind']) ?> — v<?= (int)$r['version'] ?> — <?= htmlE($r['kind']==='MINUTES_DRAFT'?'Bản nháp':($r['state']==='APPROVED'?'Đã duyệt':'Đã nộp')) ?></h3><p><?= htmlE($author['full_name'] ?? '') ?> · <?= htmlE((new DateTimeImmutable('@'.(int)$r['submitted_ts']))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('d/m/Y H:i')) ?><?php if ($r['approved_by']): $approver=fetchOne('SELECT full_name FROM users WHERE id=?',[(int)$r['approved_by']]); ?> · Duyệt: <?= htmlE($approver['full_name'] ?? '') ?> · <?= htmlE((new DateTimeImmutable('@'.(int)$r['approved_ts']))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('d/m/Y H:i')) ?><?php endif; ?></p><?php $body=$r['content']; if (array_key_exists('score',$body)): ?><p>Điểm: <?= htmlE((string)$body['score']) ?>/10</p><?php endif; ?>
<?php if (isset($body['summary']['score'])): $components=$body['summary']['score']; ?><p>TP1: <?= htmlE(($components['tp1'] ?? null) === null ? 'CT1' : (string)$components['tp1']) ?> · TP2: <?= htmlE((string)$components['tp2']) ?> · <?= htmlE($view['intern']?'TP4':'TP3') ?>: <?= htmlE((string)($view['intern']?$components['tp4']:$components['tp3'])) ?> · Điểm cuối: <?= htmlE((string)$components['final']) ?>/10</p><?php endif; ?>
<?php if (isset($body['remark'])): ?><pre><?= htmlE($body['remark']) ?></pre><?php endif; ?>
<?php if (isset($body['approval_remark'])): ?><p>Căn cứ phê duyệt: <?= htmlE($body['approval_remark']) ?></p><?php endif; ?>
<?php if (isset($body['review']['evidence'])): foreach ($body['review']['evidence'] as $proof): ?><p>Minh chứng đã xét: <?= htmlE($proof['title']) ?></p><?php endforeach; endif; ?>
<details class="no-print muted"><summary>Dấu vết kiểm tra nội dung</summary><p><?= htmlE($r['content_hash']) ?></p></details></article><?php endforeach; ?></section>
<p id="feedback" role="status" class="notice no-print" hidden></p>
</main><script>
const editor=document.querySelector('[data-minutes-editor]');
let dirty=false,blocked=false,inflight=null,timer;
function draftFingerprint(){return JSON.stringify([editor.value,...Array.from(editor.form.querySelectorAll('[name^="bm25_fields["]'),el=>[el.name,el.value])]);}
async function saveDraft(){
 if(!editor||blocked)return false;if(inflight){await inflight;return blocked?false:saveDraft();}if(!dirty)return true;
 const form=editor.form,text=draftFingerprint(),status=form.querySelector('[data-draft-status]'),payload=new FormData(form);payload.set('action','save_minutes_draft');
 inflight=(async()=>{try{const response=await fetch(form.action,{method:'POST',body:payload,credentials:'same-origin'});const result=await response.json();if(!response.ok||result.status!=='success'){blocked=true;status.textContent=result.message+' — autosave đã dừng; tải lại để đối chiếu.';return false;}form.elements.expected_draft_id.value=result.data.record.id;dirty=draftFingerprint()!==text;status.textContent='Đã lưu bản nháp phiên bản '+result.data.record.version;return true;}catch(error){blocked=true;status.textContent='Chưa xác nhận lưu nháp; tải lại để kiểm tra.';return false;}})();
 const ok=await inflight;inflight=null;return ok;
}
if(editor){editor.form.addEventListener('input',event=>{if(event.target!==editor&&!event.target.name?.startsWith('bm25_fields['))return;dirty=true;clearTimeout(timer);timer=setTimeout(()=>saveDraft(),1000);});editor.form.querySelector('[data-save-draft]').addEventListener('click',()=>{dirty=true;saveDraft();});window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});}
document.querySelectorAll('.assessment-form').forEach(form=>form.addEventListener('submit',async event=>{event.preventDefault();const message=document.getElementById('feedback');message.hidden=false;
 if(editor&&form===editor.form&&!(await saveDraft())){message.textContent='Chưa nộp biên bản: cần đối chiếu bản nháp.';return;}
 message.textContent='Đang lưu…';try{const response=await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin'});const data=await response.json();message.textContent=data.message;if(response.ok&&data.status==='success')location.reload();}catch(error){message.textContent='Chưa xác nhận được kết quả lưu. Tải lại để kiểm tra trước khi gửi lại.';}}));
</script></body></html>
