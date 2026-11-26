<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use SmartThesis\Modules\Trust\Application\MerkleBatchService;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Domain\Port\BlockchainAnchorPortInterface;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Model\AnchorRecord;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
$passed=0;$failed=0;
function tr03Test(string $name,callable $test):void {global $passed,$failed;try{$test();$passed++;echo "PASS $name\n";}catch(Throwable $e){$failed++;echo "FAIL $name: ".$e->getMessage()."\n";}}
function tr03Assert(bool $value):void {if(!$value) throw new RuntimeException('assertion');}
function tr03Fact(string $n):FinalizedAcademicFact {return new FinalizedAcademicFact('urn:smart-thesis:academic-fact:hmac-sha256:'.hash('sha256',$n),'urn:smart-thesis:subject:hmac-sha256:'.hash('sha256','subject'.$n),FinalizedAcademicFact::TYPE_THESIS_COMPLETION,['track'=>'THESIS','completion_status'=>'COMPLETED']);}
final class NeverAnchor implements BlockchainAnchorPortInterface {
    public int $calls=0;
    public function anchorRoot(string $rootHash,int $batchId,int $recordCount):AnchorRecord {$this->calls++;throw new RuntimeException('EXTERNAL_NOT_ALLOWED');}
    public function getAnchor(string $rootHash):?AnchorRecord{return null;}
    public function verifyRoot(string $rootHash):bool{return false;}
    public function getNetwork():string{return 'NOT_CONFIGURED';}
}
$port=new NeverAnchor();$service=new MerkleBatchService(new Rfc8785Canonicalizer(),$port);$facts=[tr03Fact('a'),tr03Fact('b'),tr03Fact('c')];$batch=$service->buildFinalizedFacts($facts);$proof=array_values($batch['proofs'])[0];
tr03Test('TR03-T01 same canonical inputs same root',fn()=>tr03Assert($batch['root']===$service->buildFinalizedFacts($facts)['root']));
tr03Test('TR03-T02 all valid proofs pass',function()use($batch){foreach($batch['proofs'] as $p)tr03Assert($p->verify());});
tr03Test('TR03-T03 mutated leaf rejected',fn()=>tr03Assert(!(new MerkleProof(hash('sha256','changed'),$proof->getRootHash(),$proof->getPath(),$proof->getLeafIndex()))->verify()));
tr03Test('TR03-T04 wrong sibling rejected',function()use($proof){$path=$proof->getPath();$path[0]['sibling']=hash('sha256','wrong');tr03Assert(!(new MerkleProof($proof->getLeafHash(),$proof->getRootHash(),$path,$proof->getLeafIndex()))->verify());});
tr03Test('TR03-T05 deterministic input ordering',fn()=>tr03Assert($batch['root']===$service->buildFinalizedFacts(array_reverse($facts))['root']));
tr03Test('TR03-T06 single leaf',function()use($service,$facts){$b=$service->buildFinalizedFacts([$facts[0]]);$p=array_values($b['proofs'])[0];tr03Assert($p->getPath()===[]&&$p->verify());});
tr03Test('TR03-T07 empty set rejected explicitly',function()use($service){try{$service->buildFinalizedFacts([]);throw new RuntimeException('accepted empty');}catch(InvalidArgumentException $e){tr03Assert($e->getMessage()==='EMPTY_FINALIZED_FACT_SET');}});
tr03Test('TR03-T08 Trust failure leaves Core projection unchanged and never calls anchor',function()use($facts,$port){$before=serialize($facts);$broken=new class implements CanonicalizerInterface {public function canonicalize(array $data):string{throw new RuntimeException('LOCAL_FAILURE');}public function hash(array $data):string{throw new RuntimeException('LOCAL_FAILURE');}};try{(new MerkleBatchService($broken,$port))->buildFinalizedFacts($facts);}catch(RuntimeException){}tr03Assert($before===serialize($facts)&&$port->calls===0);});
tr03Test('TR03-T09 minimal finalized commitments without PII',function()use($batch,$facts){$text=json_encode($facts);foreach(['email','phone','gpa','final_score','student_name','student_id','PDF'] as $pii)tr03Assert(!str_contains($text,$pii));tr03Assert(preg_match('/^[a-f0-9]{64}$/',$batch['root'])===1&&$batch['execution']==='LOCAL_MERKLE_ONLY');});
tr03Test('TR03-T10 malformed proofs rejected',function()use($proof){foreach([['sibling'=>str_repeat('z',64),'direction'=>'right'],['sibling'=>hash('sha256','x'),'direction'=>'invalid']] as $step){try{new MerkleProof($proof->getLeafHash(),$proof->getRootHash(),[$step],0);throw new RuntimeException('accepted malformed');}catch(InvalidArgumentException){}}});
tr03Test('TR03-T11 incorrect leaf index rejected',fn()=>tr03Assert(!(new MerkleProof($proof->getLeafHash(),$proof->getRootHash(),$proof->getPath(),$proof->getLeafIndex()+1))->verify()));
tr03Test('TR03-T12 duplicate finalized fact rejected',function()use($service,$facts){try{$service->buildFinalizedFacts([$facts[0],$facts[0]]);throw new RuntimeException('accepted duplicate');}catch(InvalidArgumentException){}});
echo "TR03_LOCAL: $passed/".($passed+$failed)." PASS, $failed FAIL\n";exit($failed?1:0);
