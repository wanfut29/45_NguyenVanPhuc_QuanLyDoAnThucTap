<?php

declare(strict_types=1);
require_once __DIR__ . '/retrieval_runner.php';
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;

$passed = 0; $failed = 0;
function gate(string $name, callable $test): void {
    global $passed, $failed;
    try { $test(); ++$passed; echo "PASS $name\n"; }
    catch (Throwable $e) { ++$failed; echo "FAIL $name: {$e->getMessage()}\n"; }
}
function must(bool $condition, string $message = 'Assertion failed'): void {
    if (!$condition) throw new RuntimeException($message);
}
function rejects(callable $f): void {
    try { $f(); } catch (RuntimeException | InvalidArgumentException $e) { return; }
    throw new RuntimeException('Expected fail-closed rejection.');
}
function fixtureMetadata(string $type): array {
    return ['provider_id'=>LocalEmbeddingAdapter::PROVIDER, 'model_id'=>LocalEmbeddingAdapter::DEFAULT_MODEL,
        'model_revision'=>LocalEmbeddingAdapter::DEFAULT_MODEL_REVISION, 'dimension'=>384,
        'evidence_class'=>'REAL_LOCAL_MODEL','availability'=>true,'fallback_mode'=>'NONE',
        'pooling'=>'mean','normalized'=>true,'max_tokens'=>512,'runtime_device'=>'cpu','runtime_dtype'=>'float32',
        'offline_inference'=>true,'manifest_sha256'=>LocalEmbeddingAdapter::EXPECTED_MANIFEST_SHA256,
        'weights_sha256'=>LocalEmbeddingAdapter::EXPECTED_WEIGHTS_SHA256,'input_type'=>$type];
}
// Synthetic adversarial transport: contract tests only, never evidence of real model inference.
class ContractFixtureAdapter extends LocalEmbeddingAdapter {
    public array $requests = [];
    protected function requestLocalService(string $text, int $dimension): array {
        $request = $this->buildRequestPayload($text, $dimension); $this->requests[] = $request;
        $vector = array_fill(0,384,0.0);
        $vector[$request['input_type']==='query' || $text==='orange' ? 0 : 1] = 1.0;
        $m=fixtureMetadata($request['input_type']);
        return ['provider'=>$m['provider_id'],'model'=>$m['model_id'],'model_revision'=>$m['model_revision'],
            'dimension'=>384,'evidence_class'=>'REAL_LOCAL_MODEL','fallback_mode'=>'NONE','pooling'=>'mean',
            'normalized'=>true,'max_tokens'=>512,'runtime_device'=>'cpu','runtime_dtype'=>'float32',
            'offline_inference'=>true,'manifest_sha256'=>$m['manifest_sha256'],'weights_sha256'=>$m['weights_sha256'],
            'input_type'=>$request['input_type'],'vector'=>$vector];
    }
}
$meta=fixtureMetadata('query');
foreach (['model_id'=>'intfloat/multilingual-e5-base','model_revision'=>str_repeat('0',40),'dimension'=>768,
    'normalized'=>false,'pooling'=>'cls','manifest_sha256'=>'wrong','weights_sha256'=>'wrong','input_type'=>'passage'] as $key=>$bad) {
    gate('reject metadata '.$key, function() use($meta,$key,$bad){$m=$meta;$m[$key]=$bad;rejects(fn()=>CertifiedEmbeddingClient::validateMetadata($m,'query'));});
}
foreach (['SIMULATED','UNKNOWN','UNAVAILABLE','REAL_LOCAL','REAL_REMOTE'] as $bad) {
    gate('reject provenance '.$bad,function()use($meta,$bad){$m=$meta;$m['evidence_class']=$bad;rejects(fn()=>CertifiedEmbeddingClient::validateMetadata($m,'query'));});
}
gate('reject missing provenance',function()use($meta){$m=$meta;unset($m['evidence_class']);rejects(fn()=>CertifiedEmbeddingClient::validateMetadata($m,'query'));});
gate('reject malformed metadata',fn()=>rejects(fn()=>CertifiedEmbeddingClient::validateMetadata([],'query')));
foreach ([NAN,INF,-INF,'0'] as $bad) {
    gate('reject nonfinite/nonnumeric vector',function()use($bad){$v=array_fill(0,384,0.0);$v[0]=$bad;rejects(fn()=>CertifiedEmbeddingClient::validateVector($v));});
}
gate('reject wrong shape and zero norm',function(){rejects(fn()=>CertifiedEmbeddingClient::validateVector(array_fill(0,768,0.0)));rejects(fn()=>CertifiedEmbeddingClient::validateVector(array_fill(0,384,0.0)));});
$contractAuth=RunnerAuthorization::load(__DIR__.'/../../tests/fixtures/runner_contract_authz');
$q=$contractAuth->queries()['contract-query'];
$c=$contractAuth->corpus();
$adapter=new ContractFixtureAdapter();$client=new CertifiedEmbeddingClient($adapter);
gate('authorization before embedding (synthetic spy)',function()use($q,$c,$adapter,$client){
    $r=rank_candidates($q,$c,'SEMANTIC_REAL','REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client);
    must(!in_array('unauthorized',$r,true));must(count($adapter->requests)===3);
    must(array_column($adapter->requests,'input_type')===['query','passage','passage']);
    must(array_column($adapter->requests,'text')===['apple','apple apple','orange']);
});
gate('hybrid uses both signals (synthetic oracle)',function()use($q,$c,$client){
    $lex=rank_candidates($q,$c,'LEXICAL','REAL_LEXICAL','default');
    $sem=rank_candidates($q,$c,'SEMANTIC_REAL','REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client);
    must($lex[0]==='d1' && $sem[0]==='d2');
    must(rank_candidates($q,$c,'HYBRID','REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.8,$client)[0]==='d1');
    must(rank_candidates($q,$c,'HYBRID','REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.2,$client)[0]==='d2');
    must(normalize_min_max(['a'=>2.0,'b'=>2.0])===['a'=>0.0,'b'=>0.0]);
    rejects(fn()=>rank_candidates($q,$c,'HYBRID','REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,NAN,$client));
});
gate('BM25 independent numeric oracle',function()use($q,$c){
    $scores=rank_bm25($q,authorized_runner_corpus($q,$c));
    $expected=log(2.0)*(2*2.2)/(2+1.2*(0.25+0.75*(2/1.5)));
    must(abs($scores['d1']-$expected)<1e-12);must($scores['d2']===0.0);
});
gate('caller label and stale model cannot bypass provider gate',function()use($q,$c,$client){
    foreach(['SIMULATED','UNKNOWN','UNAVAILABLE','REAL_LOCAL','REAL_REMOTE',''] as $p){rejects(fn()=>rank_candidates($q,$c,'HYBRID',$p,LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client));}
    rejects(fn()=>rank_candidates($q,$c,'SEMANTIC_REAL','REAL_LOCAL_MODEL','intfloat/multilingual-e5-base',0.5,$client));
});
gate('prefix exactly once and conflicting prefix rejected',function()use($client){
    $client->embed('query: apple','query');
    rejects(fn()=> $client->embed('query: query: apple','query'));
    rejects(fn()=> $client->embed('passage: apple','query'));
});
gate('qrels independence and synthetic result manifest',function()use($client){
    $src=__DIR__.'/../../tests/fixtures/synthetic_dataset';$tmp=sys_get_temp_dir().'/baseline_qrels_'.bin2hex(random_bytes(6));mkdir($tmp);
    foreach(glob($src.'/*') as $f)copy($f,$tmp.'/'.basename($f));
    try {
        $before=run_experiment($tmp,'HYBRID','REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client);
        $lines=file($tmp.'/qrels.csv');foreach($lines as $i=>$line){if($i===0)continue;$a=str_getcsv($line);$a[3]=(string)(3-(int)$a[3]);$lines[$i]=implode(',',$a)."\n";}
        file_put_contents($tmp.'/qrels.csv',implode('',$lines));
        $m=json_decode(file_get_contents($tmp.'/dataset_manifest.json'),true);$m['hashes']['qrels.csv']=hash_file('sha256',$tmp.'/qrels.csv');file_put_contents($tmp.'/dataset_manifest.json',json_encode($m));
        $after=run_experiment($tmp,'HYBRID','REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client);
        must($before['rankings']===$after['rankings']);must($after['evidence_class']==='SYNTHETIC');
        must($after['embedding_provenance']==='REAL_LOCAL_MODEL');must($after['retrieval_parameters']['SEMANTIC']['dimension']===384);
        must($after['unauthorized_leakage_count']===0);
    } finally {foreach(glob($tmp.'/*') as $f)unlink($f);rmdir($tmp);}
});
echo "CONTRACT_TEST_CLASS=SIMULATED_ADVERSARIAL (not real-model evidence)\n";
if (getenv('BASELINE_REAL_EMBEDDING') === '1') {
    gate('real certified local query/passages and stable prefixes',function(){
        $live=new CertifiedEmbeddingClient();$q=$live->embed('Phan loai van ban tieng Viet bang hoc may','query');
        $qp=$live->embed('query: Phan loai van ban tieng Viet bang hoc may','query');
        must(count($q)===384);must(cosine_similarity($q,$qp)>0.999999);
        $p=$live->embed('He thong phan loai van ban tieng Viet','passage');
        must(count($p)===384);CertifiedEmbeddingClient::validateMetadata($live->metadata(),'passage');
    });
    gate('real local semantic and hybrid synthetic smoke',function()use($q,$c){
        $live=new CertifiedEmbeddingClient();
        foreach(['SEMANTIC_REAL','HYBRID'] as $mode){$r=rank_candidates($q,$c,$mode,'REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$live);must(count($r)===2);must(!in_array('unauthorized',$r,true));}
    });
    echo "LIVE_TEST_CLASS=REAL_LOCAL_PROVIDER; INPUTS=SYNTHETIC\n";
} else {echo "LIVE_TEST_NOT_EXECUTED=BLOCKED; set BASELINE_REAL_EMBEDDING=1 with isolated certified sidecar\n";}
if (getenv('BASELINE_NEGATIVE_CONTROL') === '1') gate('intentional assertion sanity negative control', fn()=>must(false));
echo "RUNNER_CONTRACT_SUMMARY passed=$passed failed=$failed\n";
exit($failed>0?1:0);
