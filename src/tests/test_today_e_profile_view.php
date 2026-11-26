<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use SmartThesis\Modules\Profile\Application\ReadModel\ElectronicAcademicProfile;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;
$passed=0;$total=0;
function checkView(string $name,bool $ok):void {global $passed,$total;$total++;if($ok)$passed++;echo ($ok?'PASS ':'FAIL ').$name."\n";}
foreach(ElectronicProfileView::LIFECYCLE_LABELS as $state=>$label) {
 $fixture=ElectronicProfileView::lifecycleFixture($state);
 checkView('fixture '.$state,str_contains($fixture,$label)&&str_contains($fixture,'data-fixture-only="true"'));
}
$p=new ElectronicAcademicProfile(1,'OWNER',['identity'=>['full_name'=>'<script>alert(1)</script>'],'academic_summary'=>['gpa'=>null,'credits_accumulated'=>null],'thesis'=>['availability'=>'AVAILABLE','final_result'=>['final_score'=>10]]],[]);
$html=ElectronicProfileView::render($p);
checkView('escaped identity',!str_contains($html,'<script>')&&str_contains($html,'&lt;script&gt;'));
checkView('null academic values',str_contains($html,'<dt>GPA</dt><dd data-raw-value="Chưa có dữ liệu">Chưa có dữ liệu</dd>')&&str_contains($html,'<dt>Tín chỉ tích lũy</dt><dd data-raw-value="Chưa có dữ liệu">Chưa có dữ liệu</dd>'));
checkView('grade does not issue credential',str_contains($html,'data-credential-availability="NOT_AVAILABLE"')&&!str_contains($html,'data-lifecycle="ISSUED"'));
checkView('trust unavailable',substr_count($html,'data-raw-value="NOT_AVAILABLE"')===2&&str_contains($html,'NOT_AVAILABLE'));
checkView('provenance boundary',str_contains($html,'SELF_DECLARED')&&str_contains($html,'AI_SUGGESTED')&&str_contains($html,'VERIFICATION_ONLY'));
checkView('print no actions',!str_contains(ElectronicProfileView::render($p,true),'<nav'));
try{ElectronicProfileView::lifecycleFixture('FORGED');checkView('unknown lifecycle rejected',false);}catch(InvalidArgumentException){checkView('unknown lifecycle rejected',true);}
echo "EP_VIEW $passed/$total\n";exit($passed===$total?0:1);
