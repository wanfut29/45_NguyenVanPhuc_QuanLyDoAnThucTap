<?php
declare(strict_types=1);
// Real isolated MySQL required. No provider call, no scanner fake.
require __DIR__.'/../config/db.php';
require __DIR__.'/fixtures/unified_grading_test_fixture.php';
use SmartThesis\Modules\Submission\Presentation\SubmissionBridge as S;
use SmartThesis\Modules\Submission\Infrastructure\OutlineIntegrityScan;
use SmartThesis\Modules\Submission\Infrastructure\SqlSubmissionRepository;
UnifiedGradingTestFixture::environmentGuard();
$f=new UnifiedGradingTestFixture(); $_SERVER['REMOTE_ADDR']='127.0.0.1';
if (!fetchOne('SELECT id FROM registration_rounds LIMIT 1')) execute("INSERT INTO registration_rounds(semester,academic_year,start_date,end_date,status) VALUES('1','2026-2027','2026-10-01','2026-10-31','open')");
$results=[];
function case05d(string $id, callable $fn): void {global $results;try{$fn();$results[$id]='PASS';}catch(Throwable $e){$results[$id]='FAIL: '.$e->getMessage();}}
function require05d(bool $ok, string $why):void{if(!$ok)throw new RuntimeException($why);}
$alphaSuffix = static function (string $seed): string {
    $letters = 'abcdefghijklmnopqrstuvwxyz';
    $out = '';
    foreach (str_split(substr(md5($seed), 0, 12)) as $ch) {
        $out .= $letters[hexdec($ch) % 26];
    }
    return $out;
};
foreach(['missing_key','invalid_key','timeout','retry','available'] as $label) {
 case05d($label,function()use($f,$label,$alphaSuffix){
  putenv('GEMINI_API_KEY='.($label==='missing_key'?'':'synthetic-invalid-not-a-real-key'));
  $s=$f->actor('student');$l=$f->actor('lecturer');$id=$f->registration($s['id'],$l['id']);
  execute("UPDATE registrations SET outline_status='none',final_submission_status='none' WHERE id=?",[$id]);
  $uniqueToken = $alphaSuffix($label . microtime(true) . random_int(1000, 9999));
  $pdf=new Dompdf\Dompdf();$pdf->loadHtml('<h1>Non sensitive synthetic proposal '.htmlspecialchars($label).' '.$uniqueToken.'</h1><p>Reproducible local workflow and validation methodology.</p>');$pdf->render();
  $path=tempnam('/tmp','05d_pdf_');file_put_contents($path,$pdf->output());
  $sentinel=new class {public int $calls=0;public function __call($method,$args){$this->calls++;throw new RuntimeException('Provider must not be needed for receipt');}};
  $local=(new OutlineIntegrityScan(new SqlSubmissionRepository(),$sentinel))->scanOutline($id,$path);
  require05d($local['status']==='pending'&&$sentinel->calls===0,'no constructor/inference dependency');
  $out=S::submitOutline($s['id'],['tmp_name'=>$path,'name'=>'synthetic.pdf']);
  require05d($out->isSuccess(),'receipt '.$out->getError());
  $before=fetchOne('SELECT outline_status,plagiarism_status,plagiarism_score,outline_vector,start_date FROM registrations WHERE id=?',[$id]);
  require05d($before['outline_status']==='pending'&&$before['plagiarism_status']==='pending'&&$before['plagiarism_score']===null&&$before['outline_vector']===null,'no fake clearance/vector');
  $deny=S::reviewOutline($id,$l['id'],'approve');
  require05d($deny->isFailure()&&$deny->getErrorCode()==='INTEGRITY_PENDING','approval guard');
  require05d(fetchOne('SELECT outline_status,plagiarism_status,plagiarism_score,outline_vector,start_date FROM registrations WHERE id=?',[$id])===$before,'denial no progression');
  $repeat=S::rescanOutline($id,$s['id'],['student']);
  require05d($repeat->isSuccess()&&$repeat->getData()['status']==='pending'&&$repeat->getData()['score']===null,'recoverable rescan pending');
  $foreign=$f->actor('student');$bad=S::rescanOutline($id,$foreign['id'],['student']);require05d($bad->isFailure(),'cross actor scan denied');
  unlink($path);
 });
}
case05d('duplicate_without_key',function()use($f,$alphaSuffix){
 putenv('GEMINI_API_KEY');$s=$f->actor('student');$l=$f->actor('lecturer');$id=$f->registration($s['id'],$l['id']);$other=$f->registration($s['id'],$l['id']);
 $dupToken = $alphaSuffix('dup_' . microtime(true) . random_int(1000, 9999));
 $pdf=new Dompdf\Dompdf();$pdf->loadHtml('<p>Identical synthetic document '.$dupToken.' for deterministic local duplicate hash verification.</p>');$pdf->render();$path=tempnam('/tmp','05d_dup_');file_put_contents($path,$pdf->output());
 $repo=new SqlSubmissionRepository();$scan=new OutlineIntegrityScan($repo);$hash=$scan->scanOutline($id,$path)['hash'];$repo->saveOutlineScan($other,$hash,null);
 $v=$scan->scanOutline($id,$path);require05d($v['status']==='failed'&&$v['match_with']===$other&&$v['vector']===null,'duplicate remains failed without AI');unlink($path);
});
case05d('malformed_file_no_write',function()use($f){
 $s=$f->actor('student');$l=$f->actor('lecturer');$id=$f->registration($s['id'],$l['id']);execute("UPDATE registrations SET outline_status='none' WHERE id=?",[$id]);
 $before=fetchOne('SELECT outline_file,outline_status,plagiarism_score FROM registrations WHERE id=?',[$id]);$p=tempnam('/tmp','05d_invalid_');file_put_contents($p,'not a PDF');
 $v=S::submitOutline($s['id'],['tmp_name'=>$p,'name'=>'synthetic.pdf']);
 require05d($v->isFailure(),'malformed rejected');require05d(fetchOne('SELECT outline_file,outline_status,plagiarism_score FROM registrations WHERE id=?',[$id])===$before,'no write');unlink($p);
});
putenv('GEMINI_API_KEY');
$f->cleanup();
echo json_encode(['results'=>$results,'external_calls'=>0,'provider_timeout_retry_note'=>'Receipt never invokes provider. These labels verify independence, not remote transport retry.'],JSON_PRETTY_PRINT)."\n";
exit(count(array_filter($results,fn($x)=>$x!=='PASS'))?1:0);
