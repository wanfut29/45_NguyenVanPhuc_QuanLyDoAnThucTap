<?php
declare(strict_types=1);
require_once __DIR__.'/RunnerIntegrity.php';
$passed=0; $failed=0;
function checkCase(string $name, bool $ok): void { global $passed,$failed; if($ok)$passed++;else $failed++; echo ($ok?'PASS ':'FAIL ').$name."\n"; }
function child(string $c,int $code,string $output='',bool $complete=true): string {
    if ($complete && $code===0) $output .= "\nTEST_SUMMARY passed=1 failed=0\n";
    $script='echo '.var_export($output,true).'; exit('.$code.');';
    exec(escapeshellarg(PHP_BINARY).' -r '.escapeshellarg($script).' 2>&1',$lines,$actual);
    return runnerStatus($c,$actual,implode("\n",$lines));
}
function reg(string $c='MANDATORY'): array { return ['fake.php'=>['id'=>'FAKE-1','criticality'=>$c]]; }
function result(string $s): array { return ['fake.php'=>['status'=>$s]]; }
checkCase('01 mandatory zero',child('MANDATORY',0)==='PASSED' && runnerSummary(reg(),result('PASSED'))['exit_code']===0);
checkCase('02 mandatory failure',child('MANDATORY',1)==='FAILED' && runnerSummary(reg(),result('FAILED'))['exit_code']===1);
checkCase('03 mandatory 77',child('MANDATORY',77)==='SKIPPED_MANDATORY' && runnerSummary(reg(),result('SKIPPED_MANDATORY'))['exit_code']===1);
checkCase('04 optional 77',child('OPTIONAL',77)==='SKIPPED_OPTIONAL' && runnerSummary(reg('OPTIONAL'),result('SKIPPED_OPTIONAL'))['exit_code']===0);
checkCase('05 optional prerequisite',child('OPTIONAL',78,'RUNNER_STATE=DECLARED_BLOCK')==='BLOCKED_OPTIONAL');
checkCase('06 mandatory OPTIONAL marker exit1',child('MANDATORY',1,'OPTIONAL')==='FAILED');
checkCase('07 optional failure with SKIPPED marker',child('OPTIONAL',1,'[FAIL] assertion; SKIPPED')==='FAILED_OPTIONAL');
$r=reg()+['b.php'=>['id'=>'FAKE-2','criticality'=>'OPTIONAL'],'c.php'=>['id'=>'FAKE-3','criticality'=>'OPTIONAL']];
checkCase('08 mandatory pass optional blocked skipped',runnerSummary($r,result('PASSED')+['b.php'=>['status'=>child('OPTIONAL',78)],'c.php'=>['status'=>child('OPTIONAL',77)]])['exit_code']===0);
checkCase('09 mandatory incomplete',runnerSummary(reg(),result('SKIPPED_MANDATORY'))['exit_code']===1);
checkCase('10 duplicate ID',runnerSummary(reg()+['b.php'=>['id'=>'FAKE-1','criticality'=>'OPTIONAL']],result('PASSED')+['b.php'=>['status'=>'PASSED']])['runner_error']);
checkCase('11 stdout state ignored',child('MANDATORY',0,'RUNNER_STATE=ALIEN')==='PASSED');
checkCase('12 counts mismatch',runnerSummary(reg(),[])['runner_error'] && runnerSummary(reg(),[])['exit_code']===1);
checkCase('13 assertion failure overrides exit zero',child('MANDATORY',0,'[FAIL] assertion')==='FAILED');
checkCase('14 stdout does not override skip',child('OPTIONAL',77,'[PASS] assertion')==='FAILED_OPTIONAL');
checkCase('15 optional failure visible',runnerSummary(reg('OPTIONAL'),result('FAILED_OPTIONAL'))['counts']['OPTIONAL']['failed']===1);
checkCase('16 wrong criticality status rejected',runnerSummary(reg(),result('SKIPPED_OPTIONAL'))['runner_error']);
checkCase('17 mandatory zero with BLOCKED text',child('MANDATORY',0,'BLOCKED access correctly returned HTTP 403')==='PASSED');
checkCase('18 mandatory zero with FAILED SKIPPED OPTIONAL text',child('MANDATORY',0,'FAILED SKIPPED OPTIONAL')==='PASSED');
checkCase('19 optional zero with BLOCKED text',child('OPTIONAL',0,'BLOCKED is a test description')==='PASSED');
checkCase('20 optional 78 preflight',child('OPTIONAL',78,'TEST_PROTOCOL_REASON=QDRANT_NOT_RUNNING')==='BLOCKED_OPTIONAL');
checkCase('21 optional 77 preflight',child('OPTIONAL',77,'TEST_PROTOCOL_REASON=EMPIRICAL_ARTIFACT_ABSENT')==='SKIPPED_OPTIONAL');
checkCase('22 optional assertion failure mentioning SKIPPED',child('OPTIONAL',1,'[FAIL] assertion; SKIPPED')==='FAILED_OPTIONAL');
checkCase('23 mandatory assertion failure mentioning BLOCKED',child('MANDATORY',1,'[FAIL] assertion; BLOCKED')==='FAILED');
checkCase('24 mandatory 77 fails overall',child('MANDATORY',77)==='SKIPPED_MANDATORY' && runnerSummary(reg(),result('SKIPPED_MANDATORY'))['exit_code']===1);
checkCase('25 empty exit zero fails',child('MANDATORY',0,'',false)==='FAILED');
checkCase('26 startup exit zero fails',child('MANDATORY',0,'Starting tests...',false)==='FAILED');
checkCase('27 unrelated summary rejected',runnerStatus('MANDATORY',0,'OTHER RESULTS: 5 PASSED, 0 FAILED','/^OWN RESULTS: [1-9]\d* PASSED, 0 FAILED$/m')==='FAILED');
checkCase('28 incomplete optional fails',child('OPTIONAL',0,'',false)==='FAILED_OPTIONAL');
checkCase('29 exception after completion fails',child('MANDATORY',0,'[EXCEPTION] cleanup failed')==='FAILED');
echo "SELF_TESTS: $passed PASS, $failed FAIL\n";
exit($failed===0?0:1);
