<?php

declare(strict_types=1);
// Historical run_all.php is unchanged; successor policy suites and hooks are explicit.
$root=dirname(__DIR__,2);
if(getenv('BASELINE_ISOLATED_RUNTIME')!=='1'
    || !str_starts_with(getenv('DB_DATABASE') ?: '', 'baseline_integrate_')
    || getenv('DB_HOST')!=='baseline01_mysql') {
    fwrite(STDERR,"BLOCKED: aggregate tests require the isolated baseline regression topology.\n");exit(78);
}
$extra=[
 'BASELINE-TR02I-SUCCESSOR'=>'src/tests/test_baseline_inherited_successor.php',
 'BASELINE-AI01'=>'src/tests/test_ai01_provider_provenance.php',
 'BASELINE-AI-EMB'=>'src/tests/test_ai_emb_01_real_local.php',
 'BASELINE-AI02-ADVERSARIAL'=>'research/ai/ai02f2_authorization_adversarial.php',
 'BASELINE-AI03-ADVERSARIAL'=>'research/ai/ai03f2_recommendation_adversarial.php',
 'BASELINE-TR02I-APPLICATION'=>'src/tests/test_tr02i_application_integration.php',
 'BASELINE-TR02I-CONCURRENCY'=>'src/tests/test_tr02i_concurrency.php',
 'BASELINE-RUNNER-METRICS'=>'tools/experiments/runner_tests.php',
 'BASELINE-RUNNER-CONTRACT'=>'tools/experiments/runner_contract_tests.php',
];
$entries=['BASELINE-FROZEN-CANONICAL'=>'src/tests/run_all.php']+$extra;
$results=[];$failed=0;
foreach($entries as $label=>$path){
 $lines=[];$exit=0;
 // Frozen concurrency workers choose DB_DATABASE; remove the legacy overriding alias.
 $prefix=$label==='BASELINE-TR02I-CONCURRENCY'?'env -u DB_NAME ':'';
 exec($prefix.escapeshellarg(PHP_BINARY).' '.escapeshellarg($root.'/'.$path).' 2>&1',$lines,$exit);
 $raw=implode("\n",$lines);$status=$exit===0?'PASS':(in_array($exit,[77,78],true)?'BLOCKED':'FAIL');
 // Never accept a printed failure with a successful process exit.
 if($exit===0 && preg_match('/(?:\[FAIL\]|^FAIL(?:\s|\[)|RUNNER_ERROR)/m',$raw))$status='FAIL';
 if($label==='BASELINE-RUNNER-CONTRACT' && !preg_match('/RUNNER_CONTRACT_SUMMARY passed=28 failed=0/', $raw)) $status='FAIL';
 if($label==='BASELINE-TR02I-SUCCESSOR' && !str_contains($raw,'SUCCESSOR_SUMMARY passed=9 failed=0'))$status='FAIL';
 $results[$label]=['path'=>$path,'exit_code'=>$exit,'status'=>$status];
 echo "$label $status exit=$exit\n$raw\n";
 if($status!=='PASS')$failed++;
}
$summary=['gates'=>$results,'all_passed'=>$failed===0,'nonpassing'=>$failed,'exit_code'=>$failed===0?0:1];
$evidence=getenv('RUNNER_EVIDENCE_DIR');
if($evidence!==false && $evidence!=='')file_put_contents($evidence.'/integration_results.json',json_encode($summary,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n");
echo 'INTEGRATION_SUMMARY='.json_encode($summary,JSON_THROW_ON_ERROR)."\n";
exit($failed===0?0:1);
