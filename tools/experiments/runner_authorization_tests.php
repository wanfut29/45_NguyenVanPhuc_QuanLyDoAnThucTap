<?php

declare(strict_types=1);
require_once __DIR__.'/retrieval_runner.php';
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;

$passed=0;$failed=0;
function authTest(string $name, callable $test): void {
    global $passed,$failed;
    try {$test();++$passed;echo "PASS $name\n";}catch(Throwable $e){++$failed;echo "FAIL $name: {$e->getMessage()}\n";}
}
function authMust(bool $condition): void {if(!$condition)throw new RuntimeException('Assertion failed');}
function authReject(callable $test): void {
    try {$test();}catch(RuntimeException $e){authMust(str_contains($e->getMessage(),'AUTHORIZATION') || str_contains($e->getMessage(),'Hash mismatch'));return;}
    throw new RuntimeException('Expected AUTHZ-1 rejection');
}
function copyFixture(string $source): string {
    $tmp=sys_get_temp_dir().'/authz1_'.bin2hex(random_bytes(8));mkdir($tmp);
    foreach(glob($source.'/*') as $f)copy($f,$tmp.'/'.basename($f));return $tmp;
}
function removeFixture(string $path): void {foreach(glob($path.'/*') as $f)unlink($f);rmdir($path);}
function refreshManifest(string $path): void {
    $manifest=json_decode(file_get_contents($path.'/dataset_manifest.json'),true);
    foreach(array_keys($manifest['hashes']) as $file)$manifest['hashes'][$file]=hash_file('sha256',$path.'/'.$file);
    file_put_contents($path.'/dataset_manifest.json',json_encode($manifest));
}
function validContext(): stdClass {
    return (object)['schema_version'=>'AUTHZ-1','snapshot_id'=>'runner-matrix-authz-1','actor_pseudo_id'=>'S_scoped',
        'allowed_scopes'=>['L1'],'public_access'=>false,'grant_source'=>'AUTHORIZED_FIXTURE'];
}
// Contract-only synthetic transport. These vectors are never real-model evidence.
final class AuthzSpyAdapter extends LocalEmbeddingAdapter {
    public array $requests=[];
    protected function requestLocalService(string $text,int $dimension): array {
        $p=$this->buildRequestPayload($text,$dimension);$this->requests[]=$p;
        $vector=array_fill(0,384,0.0);$vector[$p['input_type']==='query' || str_contains($text,'apple')?0:1]=1.0;
        return ['provider'=>self::PROVIDER,'model'=>self::DEFAULT_MODEL,'model_revision'=>self::DEFAULT_MODEL_REVISION,
            'dimension'=>384,'evidence_class'=>'REAL_LOCAL_MODEL','fallback_mode'=>'NONE','pooling'=>'mean','normalized'=>true,
            'max_tokens'=>512,'runtime_device'=>'cpu','runtime_dtype'=>'float32','offline_inference'=>true,
            'manifest_sha256'=>self::EXPECTED_MANIFEST_SHA256,'weights_sha256'=>self::EXPECTED_WEIGHTS_SHA256,
            'input_type'=>$p['input_type'],'vector'=>$vector];
    }
}
$matrix=__DIR__.'/../../tests/fixtures/runner_authz_matrix';$auth=RunnerAuthorization::load($matrix);
$queries=$auth->queries();$corpus=$auth->corpus();$query=$queries['scoped'];
$invalid=[
 'A01 missing'=>null,'A02 null'=>null,'A03 empty object'=>new stdClass(),'A04 wrong type'=>'',
 'A04 list'=>[], 'unknown-only keys'=>(object)['unused'=>'value'],
];
foreach(['schema_version','snapshot_id','actor_pseudo_id','allowed_scopes','public_access','grant_source'] as $key){$c=validContext();unset($c->$key);$invalid['missing '.$key]=$c;}
foreach(['schema_version'=>['',null,1,'AUTHZ-2'],'snapshot_id'=>['',null,[], '*'],
    'actor_pseudo_id'=>['',null,1,'person@example.test'],'allowed_scopes'=>['',new stdClass(),null,['*'],[''],[1],[null],[['L1']],['L1','L1'],['L2','L1']],
    'public_access'=>['true',1,null],'grant_source'=>['OTHER','',null],'actor_role'=>['root','Student',null]] as $key=>$values){
    foreach($values as $i=>$bad){$c=validContext();$c->$key=$bad;$invalid['invalid '.$key.' '.$i]=$c;}
}
$c=validContext();$c->actor_type='student';$invalid['unsupported actor_type']=$c;
$c=validContext();$c->tenant_id='tenant';$invalid['unsupported tenant']=$c;
$c=validContext();$c->name='PII';$invalid['forbidden PII']=$c;
foreach($invalid as $label=>$bad){authTest($label,function()use($bad,$query,$corpus){
    $q=$query;$q['authorization_context']=$bad;$spy=new AuthzSpyAdapter();$client=new CertifiedEmbeddingClient($spy);
    foreach(['LEXICAL','SEMANTIC_REAL','HYBRID'] as $mode)authReject(fn()=>rank_candidates($q,$corpus,$mode,$mode==='LEXICAL'?'REAL_LEXICAL':'REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client));
    authMust($spy->requests===[]);
});}
authTest('A01 truly missing context',function()use($query,$corpus){$q=$query;unset($q['authorization_context']);authReject(fn()=>rank_candidates($q,$corpus,'LEXICAL','REAL_LEXICAL','default'));});
foreach(['snapshot_id'=>'unregistered-snapshot','actor_pseudo_id'=>'UnregisteredActor','allowed_scopes'=>['high-privilege-scope'],'actor_role'=>'admin'] as $key=>$bad){
    authTest('bound-field tamper '.$key,function()use($key,$bad,$query,$corpus){$q=$query;$q['authorization_context']=clone $q['authorization_context'];$q['authorization_context']->$key=$bad;
        authReject(fn()=>rank_candidates($q,$corpus,'LEXICAL','REAL_LEXICAL','default'));
    });
}
foreach(['empty'=>[],'nonmatching'=>[],'scoped'=>['A'],'public'=>['P'],'role'=>['A'],'ceiling'=>[]] as $id=>$expected){
    authTest('valid '.$id,function()use($id,$expected,$queries,$corpus,$auth){
        authMust(rank_candidates($queries[$id],$corpus,'LEXICAL','REAL_LEXICAL','default',0.5,null,$auth)===$expected);
    });
}
authTest('metadata shape PUBLIC and SCOPED',function(){
    foreach([null,new stdClass(),(object)['allowed_scopes'=>[]],(object)['visibility'=>'OPEN','allowed_scopes'=>[]],
        (object)['visibility'=>'SCOPED','allowed_scopes'=>[]],(object)['visibility'=>'PUBLIC','allowed_scopes'=>['L1']],
        (object)['visibility'=>'PUBLIC','allowed_scopes'=>[],'lecturer_pseudo_id'=>'']] as $bad)authReject(fn()=>RunnerAuthorization::validateDocument($bad));
});
authTest('duplicate JSON keys including escaped spelling rejected',function(){
    foreach(['{"x":1,"x":2}','{"x":1,"\\u0078":2}','{"nested":{"allowed_scopes":[],"allowed_scopes":["L1"]}}'] as $raw)authReject(fn()=>RunnerStrictJson::decode($raw));
    authMust(RunnerStrictJson::decode('{"a":{"x":1},"b":{"x":2}}') instanceof stdClass);
});
authTest('object/list distinction preserved',function(){
    authReject(fn()=>RunnerAuthorization::validateContext(RunnerStrictJson::decode('[]')));
    $c=validContext();$c->allowed_scopes=RunnerStrictJson::decode('{}');authReject(fn()=>RunnerAuthorization::validateContext($c));
});
authTest('caller cannot mutate verified corpus through getter',function()use($auth,$query){$c=$auth->corpus();$c['P']['authorization_scope']->visibility='SCOPED';$c['P']['authorization_scope']->allowed_scopes=['L1'];authReject(fn()=>$auth->filter($query,$c));});
authTest('query text and ID substitution rejected',function()use($query,$corpus){foreach(['text'=>'altered','query_id'=>'unknown'] as $key=>$bad){$q=$query;$q[$key]=$bad;authReject(fn()=>rank_candidates($q,$corpus,'LEXICAL','REAL_LEXICAL','default'));}});
authTest('untrusted document text alteration rejected',function()use($auth,$query){$c=$auth->corpus();$c['A']['text']='apple';authReject(fn()=>$auth->filter($query,$c));});
authTest('strongest lexical/semantic U excluded before provider',function()use($query,$corpus,$auth){
    authMust(rank_bm25($query,$corpus)['U']>rank_bm25($query,$corpus)['A']);
    foreach(['SEMANTIC_REAL','HYBRID'] as $mode){$spy=new AuthzSpyAdapter();$client=new CertifiedEmbeddingClient($spy);
        authMust(rank_candidates($query,$corpus,$mode,'REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client,$auth)===['A']);
        authMust(array_column($spy->requests,'text')===['apple','orange banana']);
        authMust(array_column($spy->requests,'input_type')===['query','passage']);
    }
});
authTest('valid empty grants cause no semantic provider requests',function()use($queries,$corpus,$auth){$spy=new AuthzSpyAdapter();$client=new CertifiedEmbeddingClient($spy);
    foreach(['empty','nonmatching'] as $id)foreach(['SEMANTIC_REAL','HYBRID'] as $mode)authMust(rank_candidates($queries[$id],$corpus,$mode,'REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client,$auth)===[]);
    authMust($spy->requests===[]);
});
authTest('full matrix result, optional role and snapshot provenance',function()use($matrix){$r=run_experiment($matrix,'LEXICAL','REAL_LEXICAL');
    authMust($r['rankings']['empty']===[] && $r['rankings']['nonmatching']===[] && $r['rankings']['public']===['P']);
    authMust($r['unauthorized_leakage_count']===0 && $r['authorization_snapshot']['snapshot_id']==='runner-matrix-authz-1');
});
authTest('qrels changes preserve all mode rankings and numeric inputs',function()use($matrix,$query,$corpus,$auth){$tmp=copyFixture($matrix);
    try {$spy=new AuthzSpyAdapter();$client=new CertifiedEmbeddingClient($spy);$before=[];
        foreach(['LEXICAL','SEMANTIC_REAL','HYBRID'] as $mode)$before[$mode]=run_experiment($tmp,$mode,$mode==='LEXICAL'?'REAL_LEXICAL':'REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client);
        $scores=rank_bm25($query,$auth->filter($query,$corpus));$semantic=rank_semantic($query,$auth->filter($query,$corpus),LocalEmbeddingAdapter::DEFAULT_MODEL,$client);
        $csv=file($tmp.'/qrels.csv');foreach($csv as $i=>$line){if(!$i)continue;$a=str_getcsv($line);$a[3]='3';$csv[$i]=implode(',',$a)."\n";}file_put_contents($tmp.'/qrels.csv',implode('',$csv));refreshManifest($tmp);
        foreach($before as $mode=>$r){$after=run_experiment($tmp,$mode,$mode==='LEXICAL'?'REAL_LEXICAL':'REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client);authMust($r['rankings']===$after['rankings']);authMust($r['authorization_snapshot']===$after['authorization_snapshot']);}
        authMust($scores===rank_bm25($query,$auth->filter($query,$corpus)));authMust($semantic===rank_semantic($query,$auth->filter($query,$corpus),LocalEmbeddingAdapter::DEFAULT_MODEL,$client));
    }finally{removeFixture($tmp);}
});
authTest('entire batch preflight: invalid last query never embeds',function()use($matrix){$tmp=copyFixture($matrix);$spy=new AuthzSpyAdapter();$client=new CertifiedEmbeddingClient($spy);
    try{$lines=file($tmp.'/queries.jsonl');$q=json_decode(end($lines),true);$q['authorization_context']=new stdClass();$lines[count($lines)-1]=json_encode($q)."\n";file_put_contents($tmp.'/queries.jsonl',implode('',$lines));refreshManifest($tmp);
        foreach(['SEMANTIC_REAL','HYBRID'] as $mode)authReject(fn()=>run_experiment($tmp,$mode,'REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client));authMust($spy->requests===[]);
    }finally{removeFixture($tmp);}
});
foreach(['corpus.jsonl','queries.jsonl','authorization_snapshot.json'] as $file){authTest('admission digest rejects self-rehashed '.$file,function()use($matrix,$file){$tmp=copyFixture($matrix);try{file_put_contents($tmp.'/'.$file,file_get_contents($tmp.'/'.$file)."\n");refreshManifest($tmp);authReject(fn()=>run_experiment($tmp,'LEXICAL','REAL_LEXICAL'));}finally{removeFixture($tmp);}});}
authTest('absent snapshot cannot be self-attested by fixture label',function()use($matrix){$tmp=copyFixture($matrix);try{unlink($tmp.'/authorization_snapshot.json');authReject(fn()=>RunnerAuthorization::load($tmp));}finally{removeFixture($tmp);}});
authTest('invalid document batch stops before provider even with self-rehashed manifest',function()use($matrix){$tmp=copyFixture($matrix);$spy=new AuthzSpyAdapter();$client=new CertifiedEmbeddingClient($spy);try{$lines=file($tmp.'/corpus.jsonl');$d=json_decode($lines[0],true);$d['authorization_scope']=['allowed_scopes'=>[]];$lines[0]=json_encode($d)."\n";file_put_contents($tmp.'/corpus.jsonl',implode('',$lines));refreshManifest($tmp);authReject(fn()=>run_experiment($tmp,'HYBRID','REAL_LOCAL_MODEL',LocalEmbeddingAdapter::DEFAULT_MODEL,0.5,$client));authMust($spy->requests===[]);}finally{removeFixture($tmp);}});
echo "AUTHZ_TEST_CLASS=SYNTHETIC; PROVIDER_SPY=SIMULATED_ADVERSARIAL\n";
echo "AUTHZ_SUMMARY passed=$passed failed=$failed skipped=0\n";
exit($failed>0?1:0);
