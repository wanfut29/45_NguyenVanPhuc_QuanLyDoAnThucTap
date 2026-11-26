<?php
declare(strict_types=1);
require_once __DIR__.'/fixtures/unified_grading_test_fixture.php';
UnifiedGradingTestFixture::environmentGuard();
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../services/DocumentGeneratorService.php';
$out=getenv('INTRODUCTION_PERIOD_EVIDENCE_DIR') ?: sys_get_temp_dir().'/intro_period_evidence';
if (!is_dir($out)) { @mkdir($out, 0775, true); }
if (!is_dir($out)) throw new RuntimeException('EVIDENCE_DIRECTORY_REQUIRED');
if ((fetchOne('SELECT DATABASE() db')['db']??'')!==getenv('DB_NAME') || $conn->inTransaction()) throw new RuntimeException('DB_IDENTITY_MISMATCH');
$unavailable=json_decode('"\u0043h\u01b0a c\u00f3 th\u1eddi gian th\u1ef1c t\u1eadp \u0111\u01b0\u1ee3c x\u00e1c nh\u1eadn"');
$pass=0;$total=0;
$check=static function(bool $ok,string $label)use(&$pass,&$total){++$total;if($ok)++$pass;echo($ok?'PASS ':'FAIL ').$label."\n";};
$conn->beginTransaction();
try {
    $f=new UnifiedGradingTestFixture();
    $s=$f->actor('student');$other=$f->actor('student');$l=$f->actor('lecturer');
    execute("INSERT INTO registration_rounds(semester,academic_year,start_date,end_date,status) VALUES('SYNTHETIC','2024-2025','2024-01-01','2025-12-31','closed')");
    $reg=$f->registration($s['id'],$l['id']);$otherReg=$f->registration($other['id'],$l['id']);
    execute("INSERT INTO enterprises(name,email,tax_code) VALUES('SYNTHETIC PERIOD','period@example.test',CONCAT('PERIOD-',UUID()))");$ent=(int)lastId();
    execute("INSERT INTO enterprises(name,email,tax_code) VALUES('SYNTHETIC OTHER','other@example.test',CONCAT('OTHER-',UUID()))");$otherEnt=(int)lastId();
    execute("INSERT INTO enterprise_topics(enterprise_id,title,status) VALUES(?,'SYNTHETIC PERIOD','active')",[$ent]);$topic=(int)lastId();
    execute('INSERT INTO topic_applications(topic_id,student_id) VALUES(?,?)',[$topic,$s['id']]);$app=(int)lastId();
    execute('INSERT INTO topic_applications(topic_id,student_id) VALUES(?,?)',[$topic,$other['id']]);$otherApp=(int)lastId();
    $cases=[
      'registration'=>['reg',$s['id'],$ent,$reg,null,'2024-06-01','2024-08-30','ongoing',true],
      'application'=>['app',$s['id'],$ent,null,$app,'2024-06-01','2024-08-30','approved',true],
      'same-day'=>['reg',$s['id'],$ent,$reg,null,'2024-06-01','2024-06-01','completed',true],
      'missing-end'=>['reg',$s['id'],$ent,$reg,null,'2024-06-01',null,'ongoing',false],
      'missing-dates'=>['reg',$s['id'],$ent,$reg,null,null,null,'ongoing',false],
      'wrong-student'=>['reg',$other['id'],$ent,$reg,null,'2024-06-01','2024-08-30','ongoing',false],
      'wrong-enterprise'=>['reg',$s['id'],$otherEnt,$reg,null,'2024-06-01','2024-08-30','ongoing',false],
      'wrong-registration'=>['reg',$other['id'],$ent,$otherReg,null,'2024-06-01','2024-08-30','ongoing',false],
      'wrong-application'=>['app',$other['id'],$ent,null,$otherApp,'2024-06-01','2024-08-30','ongoing',false],
      'legacy-unlinked'=>['reg',$s['id'],$ent,null,null,'2024-06-01','2024-08-30','ongoing',false],
      'revoked'=>['reg',$s['id'],$ent,$reg,null,'2024-06-01','2024-08-30','revoked',false],
      'suspended'=>['reg',$s['id'],$ent,$reg,null,'2024-06-01','2024-08-30','suspended',false],
      'ambiguous-links'=>['both',$s['id'],$ent,$reg,null,'2024-06-01','2024-08-30','ongoing',false],
      'no-internship'=>['none',$s['id'],$ent,null,null,null,null,'ongoing',false],
    ];
    foreach($cases as $name=>[$mode,$sid,$eid,$rid,$aid,$start,$end,$status,$valid]){
      $iid=null;
      if($mode!=='none'){
        execute('INSERT INTO enterprise_internships(enterprise_id,student_id,registration_id,application_id,start_date,end_date,status) VALUES(?,?,?,?,?,?,?)',[$eid,$sid,$rid,$aid,$start,$end,$status]);$iid=(int)lastId();
      }
      execute("INSERT INTO introduction_letters(student_id,enterprise_id,registration_id,topic_application_id,status) VALUES(?,?,?,?,'pending')",[$s['id'],$ent,$mode==='app'?null:$reg,in_array($mode,['app','both'],true)?$app:null]);$id=(int)lastId();
      $before=fetchOne('SELECT * FROM introduction_letters WHERE id=?',[$id]);
      $pdf=(new App\Services\DocumentGeneratorService($conn))->generateIntroductionLetter($id);
      file_put_contents($out.'/'.$name.'.pdf',$pdf);
      $text=preg_replace('/\s+/u',' ',(new Smalot\PdfParser\Parser())->parseContent($pdf)->getText());
      $check(str_starts_with($pdf,'%PDF-'),'actual PDF '.$name);
      $expected=$valid?date('d/m/Y',strtotime($start)):$unavailable;
      $check(str_contains($text,$expected)&&(!$valid||str_contains($text,date('d/m/Y',strtotime($end)))),'period '.$name);
      $check($before===fetchOne('SELECT * FROM introduction_letters WHERE id=?',[$id]),'lifecycle unchanged '.$name);
      execute('DELETE FROM introduction_letters WHERE id=?',[$id]);
      if($iid!==null)execute('DELETE FROM enterprise_internships WHERE id=?',[$iid]);
    }
} finally {if($conn->inTransaction())$conn->rollBack();}
echo "RESULT $pass/$total\n";exit($pass===$total?0:1);
