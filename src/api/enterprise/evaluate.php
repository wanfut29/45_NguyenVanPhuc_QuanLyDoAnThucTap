<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../classes/CsrfManager.php';
require_once __DIR__.'/../../services/EnterpriseResourceAuthorization.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if (!isLoggedIn()) {
    http_response_code(401);
    exit(json_encode(['success'=>false,'error'=>'UNAUTHORIZED','message'=>'Vui lòng đăng nhập để tiếp tục.']));
}
if (!hasRole(['enterprise'])) {
    http_response_code(403);
    exit(json_encode(['success'=>false,'error'=>'FORBIDDEN','message'=>'Tài khoản không có quyền doanh nghiệp.']));
}
checkRole(['enterprise']);
if ($_SERVER['REQUEST_METHOD']!=='POST') {header('Allow: POST');http_response_code(405);exit(json_encode(['success'=>false,'error'=>'POST_REQUIRED','message'=>'Phương thức không hợp lệ.']));}
$token=$_POST['csrf_token']??$_SERVER['HTTP_X_CSRF_TOKEN']??null;
if(!CsrfManager::validateToken(is_string($token)?$token:null)){http_response_code(403);exit(json_encode(['success'=>false,'error'=>'CSRF_REQUIRED','message'=>'Token CSRF không hợp lệ hoặc đã hết hạn.']));}
if (!\SmartThesis\Modules\Identity\Presentation\IdentityBridge::verifyActiveSession()) {
    http_response_code(401);
    exit(json_encode(['success'=>false,'error'=>'UNAUTHORIZED','message'=>'Phiên đăng nhập không còn hiệu lực.']));
}
$context=EnterpriseResourceAuthorization::context($conn);
try {
 $internshipId=(int)($_POST['internship_id']??0);
 (new \SmartThesis\Modules\Identity\Infrastructure\SqlEnterpriseAuthority($conn))->ownInternship($context->accountId,$internshipId);
 $rawScores=$_POST['scores']??[];
 if(!is_array($rawScores) || count($rawScores)!==13)throw new InvalidArgumentException('INVALID_SCORES');
 $scores=[];
 foreach (array_values($rawScores) as $val) {
  if(!is_numeric($val))throw new InvalidArgumentException('INVALID_SCORES');
  $scores[]=round((float)$val,2);
 }
 $scores=\SmartThesis\Modules\Evaluation\Domain\EnterpriseEvaluationSignature::normalizeScores($scores);
 $score=(new \SmartThesis\Modules\Registration\Infrastructure\SqlEnterpriseInternshipWorkflow($conn))->evaluate($context->accountId,$internshipId,$scores,trim((string)($_POST['comment']??'')));
 echo json_encode(['success'=>true,'message'=>'Đã chấm điểm và khóa phiếu đánh giá thực tập thành công.','enterprise_score'=>$score,'evaluation_locked'=>true,'receipt'=>'INSTITUTIONAL_RECORD','academic_finalization'=>false],JSON_THROW_ON_ERROR);
} catch (DomainException $e) {
 $code = $e->getMessage();
 $msg = match ($code) {
  'EVALUATION_ALREADY_EXISTS' => 'Phiếu đánh giá cho hồ sơ thực tập này đã được khóa trước đó.',
  'EVALUATION_STAGE_REQUIRED' => 'Hồ sơ chưa ở giai đoạn hợp lệ hoặc chưa nộp báo cáo để doanh nghiệp chấm điểm.',
  default => 'Không có quyền hoặc không đủ điều kiện đánh giá hồ sơ thực tập này.',
 };
 http_response_code(403);
 echo json_encode(['success'=>false,'error'=>'EVALUATION_DENIED','message'=>$msg]);
}
catch (InvalidArgumentException $e) {http_response_code(422);echo json_encode(['success'=>false,'error'=>'INVALID_SCORES','message'=>'Điểm 13 tiêu chí phải nằm trong khoảng 0 đến 10.']);}
catch (Throwable $e) {error_log('[Enterprise Evaluate Error] '.$e->getMessage());http_response_code(503);echo json_encode(['success'=>false,'error'=>'EVALUATION_UNAVAILABLE','message'=>'Hệ thống tạm thời gián đoạn khi lưu đánh giá.']);}
