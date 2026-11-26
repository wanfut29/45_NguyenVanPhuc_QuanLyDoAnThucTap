<?php
declare(strict_types=1);
$root=dirname(__DIR__,2);
require $root.'/src/modules/Academic/Domain/AcademicDocumentTemplateCatalog.php';
require $root.'/src/modules/Academic/Domain/AcademicDocumentPolicy.php';
use SmartThesis\Modules\Academic\Domain\AcademicDocumentTemplateCatalog as C;
use SmartThesis\Modules\Academic\Domain\AcademicDocumentPolicy as P;
$results=[];
function check(string $id,callable $fn):void {global $results;try{$fn();$results[]=['id'=>$id,'status'=>'PASS'];}catch(Throwable $e){$results[]=['id'=>$id,'status'=>'FAIL','error'=>$e->getMessage()];}}
function eq(mixed $a,mixed $b):void {if($a!==$b)throw new RuntimeException('ASSERTION_FAILED');}
function denied(string $reason,callable $fn):void {try{$fn();}catch(DomainException|InvalidArgumentException $e){eq($e->getMessage(),$reason);return;}throw new RuntimeException('EXPECTED_DENIAL_MISSING');}
check('CAT-18',fn()=>eq(count(C::all()),18));
check('SOURCE-CTUT',fn()=>eq(hash_file('sha256',$root.'/docs/templates/academic/source/ctut_forms_source.docx'),C::SOURCE_HASH));
check('SOURCE-LETTER',fn()=>eq(hash_file('sha256',$root.'/docs/templates/academic/source/introduction_letter_2025_source.docx'),C::LETTER_SOURCE_HASH));
check('UNKNOWN-TEMPLATE',fn()=>denied('UNKNOWN_TEMPLATE',fn()=>C::get('NONG_LAM')));
check('UNSUPPORTED-SCORE',fn()=>denied('UNKNOWN_FIELD',fn()=>P::fields(C::get('BM22'),['score'=>'10'])));
check('NESTED-PAYLOAD',fn()=>denied('INVALID_FIELD',fn()=>P::fields(C::get('BM17'),['reason'=>['x']])));
check('MISSING-REQUIRED',fn()=>denied('DOCUMENT_INCOMPLETE',fn()=>P::complete(C::get('BM17'),[])));
check('VALID-REQUEST-FIELDS',fn()=>eq(P::fields(C::get('BM17'),['reason'=>'  lý do  ']),['reason'=>'lý do']));
check('INVALID-ENTERPRISE-RATING',fn()=>denied('INVALID_RATING',fn()=>P::fields(C::get('BM26A'),['criterion_1'=>'99%'])));
check('ENTERPRISE-13-CRITERIA',fn()=>eq(count(C::enterpriseCriteria()),13));
check('COVER-NO-SIGN',fn()=>denied('SIGNING_NOT_APPLICABLE',fn()=>P::complete(C::get('BM31'),[])));
check('STALE-VERSION',fn()=>denied('VERSION_CONFLICT',fn()=>P::assertVersion(['revision'=>2],1)));
check('CURRENT-VERSION',fn()=>P::assertVersion(['revision'=>2],2));
$ctx=['actor'=>['id'=>10,'role'=>'lecturer'],'metadata'=>['track'=>'thesis'],'slots'=>['supervisor'=>10,'examiner'=>11,'chair'=>12,'secretary'=>13]];
check('SUPERVISOR-CAN-PREPARE',fn()=>P::mayCreate(C::get('BM22'),$ctx));
check('OTHER-SUPERVISOR-DENIED',fn()=>denied('OBJECT_SCOPE_DENIED',fn()=>P::mayCreate(C::get('BM22'),array_replace($ctx,['actor'=>['id'=>11,'role'=>'lecturer']]))));
check('SUPERVISOR-NOT-EXAMINER',fn()=>denied('OBJECT_SCOPE_DENIED',fn()=>P::mayCreate(C::get('BM23A'),$ctx)));
check('STUDENT-NOT-ASSESSOR',fn()=>denied('ACTOR_DENIED',fn()=>P::mayCreate(C::get('BM24'),array_replace($ctx,['actor'=>['id'=>10,'role'=>'student']]))));
check('INTERNSHIP-NOT-THESIS-PANEL',fn()=>denied('TEMPLATE_TRACK_DENIED',fn()=>P::mayCreate(C::get('BM25'),array_replace($ctx,['metadata'=>['track'=>'internship']]))));
check('THESIS-NOT-INTERNSHIP-EXAM',fn()=>denied('TEMPLATE_TRACK_DENIED',fn()=>P::mayCreate(C::get('BM23B'),array_replace($ctx,['actor'=>['id'=>11,'role'=>'lecturer']]))));

require_once $root.'/src/modules/Academic/Presentation/AcademicDocumentRenderer.php';
foreach(C::all() as $code=>$template){
    check('UNCONFIRMED-MSSV-'.$code,function()use($template):void{
        $person=['student_name'=>'Sinh viên tổng hợp','student_code'=>'UNVERIFIED_USERNAME_TEST','topic_title'=>'Đề tài tổng hợp','supervisor_name'=>'Giảng viên tổng hợp','status'=>'approved'];
        $doc=['payload'=>['template'=>$template,'source'=>['metadata'=>$person,'rows'=>[$person]],'fields'=>[],'created_by'=>1,'created_at'=>'2026-10-18T00:00:00Z']];
        $html=\SmartThesis\Modules\Academic\Presentation\AcademicDocumentRenderer::html($doc);
        if($template['code']==='BM13'){
            foreach(['Họ và tên kèm học hàm/học vị','Chức danh trong Hội đồng','Chuyên ngành được đào tạo','Đơn vị công tác'] as $label)eq(str_contains($html,$label),true);
            eq(str_contains($html,'MSSV'),false);
            eq(str_contains($html,'Sinh viên tổng hợp'),false);
            eq(str_contains($html,'Đề tài tổng hợp'),false);
            eq(str_contains($html,'Chưa có nguồn Hội đồng cấp khoa được xác lập'),true);
            eq(str_contains($html,'Đây không phải xác nhận rằng Hội đồng chưa được thành lập'),true);
        }else{
            eq(str_contains($html,'MSSV chưa được xác lập'),true);
        }
        eq(str_contains($html,'UNVERIFIED_USERNAME_TEST'),false);
    });
}

$failed=count(array_filter($results,fn($r)=>$r['status']==='FAIL'));
echo json_encode(['scope'=>'isolated domain rules only; no DB/HTTP/authorization E2E certification','php'=>PHP_VERSION,'pass'=>count($results)-$failed,'total'=>count($results),'results'=>$results],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),PHP_EOL;
exit($failed?1:0);
