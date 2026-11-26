<?php
declare(strict_types=1);
// STATIC_UI_CONTRACT only: not proof of real browser/provider behavior.
$root=dirname(__DIR__);$topics=file_get_contents($root.'/student/topics.php');$recommendations=file_get_contents($root.'/student/recommendations.php');$cases=[];
function verifyUi(string $id,bool $ok): void {global $cases;$cases[]=['id'=>$id,'status'=>$ok?'PASS':'FAIL'];echo ($ok?'PASS ':'FAIL ').$id."\n";if(!$ok)throw new RuntimeException($id);}
verifyUi('NO_UNCONDITIONAL_ONLINE',!str_contains($topics,'AI Engine Online'));
verifyUi('LIVE_STATUS_LABEL',str_contains($topics,'id="ai-runtime-status" role="status" aria-live="polite"'));
verifyUi('ACTUAL_MODE_MAPPING',str_contains($topics,'provenance?.actual_mode') && str_contains($recommendations,'provenance?.actual_mode'));
verifyUi('STATUS_RESET_LOADING',str_contains($topics,'Đang kiểm tra chế độ') && str_contains($recommendations,'Đang kiểm tra chế độ'));
verifyUi('ERROR_STATE_EXPLICIT',str_contains($topics,'updateAiRuntimeStatus(null, true)') && str_contains($recommendations,'Gợi ý hiện chưa khả dụng'));
verifyUi('NO_PROFILE_QUERY_SELECT',!str_contains($recommendations,'SELECT skills, expertise') && !str_contains($recommendations,'$defaultText'));
verifyUi('TEXTAREA_EMPTY',preg_match('/<textarea[^>]*id="aiInput"[^>]*>\s*<\/textarea>/s',$recommendations)===1);
verifyUi('SELF_DECLARED_NOTICE',str_contains($recommendations,'SELF_DECLARED'));
verifyUi('CSRF_RETAINED',str_contains($topics,'X-CSRF-Token') && str_contains($recommendations,'X-CSRF-Token'));
verifyUi('TEXT_STATUS_NOT_HTML',str_contains($topics,"getElementById('ai-runtime-status').textContent") && str_contains($recommendations,"getElementById('ai-mode-label').textContent"));
echo json_encode(['classification'=>'STATIC_UI_CONTRACT','total'=>count($cases),'passed'=>count($cases),'cases'=>$cases],JSON_PRETTY_PRINT)."\n";
