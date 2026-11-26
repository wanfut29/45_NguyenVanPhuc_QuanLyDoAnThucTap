<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../config/db.php';
use SmartThesis\Modules\Evaluation\Presentation\EvaluationBridge;
use SmartThesis\Modules\Evaluation\Presentation\AssessmentDocumentRenderer;
header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD']!=='GET') {http_response_code(405);exit('Chỉ hỗ trợ GET.');}
$format=$_GET['format'] ?? 'html';
if (!is_string($format)) {http_response_code(400);exit('INVALID_FORMAT');}
$registration=filter_var($_GET['reg_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ?: 0;
if ($registration<=0 || !is_string($_GET['kind'] ?? 'MINUTES')) {http_response_code(400);exit('INVALID_REFERENCE');}
if (!in_array($format,['html','pdf'],true)) {http_response_code(400);exit('Định dạng không hỗ trợ.');}
try {
    $requestedKind = (string)($_GET['kind'] ?? 'MINUTES');
    $viewerRole = (string)(currentRole() ?? '');
    $isManagementViewer = in_array($viewerRole, ['dean', 'secretary', 'admin'], true);
    if ($requestedKind === 'UNIFIED_DRAFT' && !$isManagementViewer) {
        $export=EvaluationBridge::unifiedGradingExport($registration,(int)currentUser(),($_GET['official'] ?? '') === '1');
        if (!$export['ok']) { http_response_code(422); exit($export['code']); }
        if ($format === 'pdf') {
            $bytes=\SmartThesis\Modules\Evaluation\Presentation\UnifiedGradingForm::pdf($export['view']);
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="grading_draft.pdf"');
            echo $bytes;
        } else {
            header('Content-Type: text/html; charset=utf-8');
            echo \SmartThesis\Modules\Evaluation\Presentation\UnifiedGradingForm::preview($export['view']);
        }
        exit;
    }
    $resolvedKind = ($requestedKind === 'UNIFIED_DRAFT' && $isManagementViewer) ? 'MINUTES' : $requestedKind;
    $document=EvaluationBridge::assessmentDocument($registration,(int)currentUser(),[$viewerRole],$resolvedKind,(int)($_GET['record_id'] ?? 0),(string)($_GET['form'] ?? ''));
    if ($format==='pdf') {
        $bytes=AssessmentDocumentRenderer::pdf($document);
        header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="assessment_'.strtolower($document['kind']).'_'.$document['registration_id'].'_record'.($document['record']['id'] ?? 0).'_v'.($document['record']['version'] ?? 0).($document['source_form']!==''?'_'.$document['source_form']:'').'.pdf"');echo $bytes;
    } else {header('Content-Type: text/html; charset=utf-8');echo AssessmentDocumentRenderer::html($document);}
} catch (\InvalidArgumentException $e) {http_response_code(400);exit('Tham số tài liệu không hợp lệ.');}
catch (\DomainException $e) {http_response_code(403);exit('Không được xuất tài liệu này hoặc hồ sơ không còn nhất quán.');}
catch (\Throwable $e) {error_log('Assessment document: '.$e->getMessage());http_response_code(503);exit('Tài liệu chưa sẵn sàng.');}
