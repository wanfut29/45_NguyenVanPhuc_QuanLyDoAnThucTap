<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
use SmartThesis\Modules\Trust\Application\AnchorFinalizedFacts;
use SmartThesis\Modules\Trust\Application\MerkleBatchService;
use SmartThesis\Modules\Trust\Application\VerifyAcademicProof;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\SepoliaBlockchainAdapter;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\EvmBlockchainAdapter;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository;
$passed=0;$total=0;
function tr04t(string $name,callable $test):void {global $passed,$total;$total++;try{$test();$passed++;echo "PASS $name\n";}catch(Throwable $e){echo "FAIL $name: ".$e->getMessage()."\n";}}
function tr04a(bool $ok):void {if (!$ok) throw new RuntimeException('assertion');}
function tr04reject(callable $f,string $code):void {try{$f();}catch(Throwable $e){tr04a($e->getMessage()===$code);return;}throw new RuntimeException('accepted');}
final class FixtureFinalizedReader implements FinalizedAcademicFactReaderInterface {
 public bool $eligible=true;
 public function findEligibleFact(string $type,string $ref):?FinalizedAcademicFact {
  if (!$this->eligible || !in_array($ref,['1','2','3'],true)) return null;
  return new FinalizedAcademicFact('urn:smart-thesis:academic-fact:hmac-sha256:'.hash('sha256',$ref),'urn:smart-thesis:subject:hmac-sha256:'.hash('sha256','subject'.$ref),$type,['track'=>'ACADEMIC_CREDENTIAL','completion_status'=>'COMPLETED']);
 }
}
$dir=sys_get_temp_dir().'/tr04-unit-'.bin2hex(random_bytes(6));$repo=new FileAnchorEvidenceRepository($dir);$reader=new FixtureFinalizedReader();$calls=0;$outage=false;$corrupt=false;
$client=function(array $req)use(&$calls,&$outage,&$corrupt):array {
 $calls++;if ($outage) throw new RuntimeException('CHAIN_UNAVAILABLE');
 $root='0x'.$req['root'];
 return ['status'=>'VERIFIED_ON_CHAIN','network'=>'sepolia','chain_id'=>11155111,'batch_id'=>$req['batch_id'],'record_count'=>$req['record_count'],
  'merkle_root'=>$root,'read_back_root'=>$corrupt?'0x'.str_repeat('9',64):$root,'root_match'=>true,'batch_match'=>true,'event_verified'=>true,
  'tx_hash'=>'0x'.str_repeat('1',64),'contract_address'=>'0x'.str_repeat('2',40),'block_number'=>100,'block_hash'=>'0x'.str_repeat('3',64),
  'receipt_status'=>1,'gas_used'=>'120000','effective_gas_price'=>'1','actual_fee_wei'=>'120000','block_timestamp'=>'2026-10-07T00:00:00Z','evidence_class'=>'MEASURED_REAL_SEPOLIA'];
};
$chain=new SepoliaBlockchainAdapter($repo,$client);$canonical=new Rfc8785Canonicalizer();$builder=new MerkleBatchService($canonical);
$service=new AnchorFinalizedFacts($reader,$builder,$chain,$repo);$type=FinalizedAcademicFact::TYPE_ACADEMIC_CREDENTIAL;
tr04t('same logical object field order canonical bytes',fn()=>tr04a($canonical->canonicalize(['z'=>'Tiếng Việt','a'=>1])===$canonical->canonicalize(['a'=>1,'z'=>'Tiếng Việt'])));
tr04t('same canonical object same hash',fn()=>tr04a($canonical->hash(['b'=>2,'a'=>1])===$canonical->hash(['a'=>1,'b'=>2])));
tr04t('meaningful change different leaf',fn()=>tr04a($canonical->hash(['a'=>1])!==$canonical->hash(['a'=>2])));
tr04t('pending owning domain denied before chain',function()use($reader,$service,$type,&$calls){$reader->eligible=false;tr04reject(fn()=>$service->execute($type,['1'],1),'TRUST_FACT_NOT_FINALIZED');tr04a($calls===0);$reader->eligible=true;});
tr04t('empty batch rejected',fn()=>tr04reject(fn()=>$service->execute($type,[],1),'INVALID_BOUNDED_BATCH'));
tr04t('duplicate reference rejected',fn()=>tr04reject(fn()=>$service->execute($type,['1','1'],1),'INVALID_BOUNDED_BATCH'));
tr04t('zero batch rejected',fn()=>tr04reject(fn()=>$service->execute($type,['1'],0),'INVALID_BOUNDED_BATCH'));
tr04t('not finalized raw adapter input denied',fn()=>tr04reject(fn()=>$chain->anchorRoot(hash('sha256','draft'),99,1),'TRUST_FACT_NOT_FINALIZED'));
$result=$service->execute($type,['3','1','2'],41,'SYNTHETIC_FINALIZED_FIXTURE');$root=$result['anchor']['root_hash'];$stored=$repo->loadBatch(41);
tr04t('local finalized fact pipeline root proof valid',function()use($stored){foreach($stored['proofs'] as $p)tr04a((new MerkleProof($p['leaf_hash'],$p['root_hash'],$p['path'],$p['leaf_index']))->verify());});
tr04t('canonical bytes associated with correct sorted leaf',function()use($stored){foreach($stored['proofs'] as $p)tr04a(hash('sha256',$stored['canonical_payloads'][$p['leaf_index']])===$p['leaf_hash']);});
tr04t('only technical commitments cross chain port',function()use($stored){$text=json_encode($stored);foreach(['student_name','student_id','email','phone','GPA','grade','topic_title','document_content','private_key'] as $bad)tr04a(!str_contains($text,$bad));});
tr04t('evidence persists across repository process instances',fn()=>tr04a((new FileAnchorEvidenceRepository($dir))->loadBatch(41)['status']==='VERIFIED_ON_CHAIN'));
tr04t('journal private mode',fn()=>tr04a((fileperms($dir.'/batch-41.json')&0777)===0600));
tr04t('worker overlap fails closed',fn()=> $repo->withLock(fn()=>tr04reject(fn()=>(new FileAnchorEvidenceRepository($dir))->withLock(fn()=>true),'ANCHOR_WORKER_BUSY')));
tr04t('same batch same input stable retry',fn()=>tr04a($service->execute($type,['1','2','3'],41,'SYNTHETIC_FINALIZED_FIXTURE')['anchor']['root_hash']===$root));
tr04t('same batch different root conflict no overwrite',function()use($service,$type,$repo,$root){tr04reject(fn()=>$service->execute($type,['1'],41),'ANCHOR_CONFLICT');tr04a($repo->loadBatch(41)['root']===$root);});
tr04t('same root different batch cannot overwrite existing root index',function()use($service,$type,$repo,$root){tr04reject(fn()=>$service->execute($type,['1','2','3'],44),'ANCHOR_CONFLICT');tr04a($repo->loadRoot($root)['batch_id']===41);});
tr04t('client batch count cannot override prepared batch',fn()=>tr04reject(fn()=>$chain->anchorRoot($root,41,1),'ANCHOR_CONFLICT'));
$p=$stored['proofs'][0];$proof=new MerkleProof($p['leaf_hash'],$p['root_hash'],$p['path'],$p['leaf_index']);$verifier=new VerifyAcademicProof($chain,$repo);
tr04t('verification uses canonical fact leaf and chain evidence',fn()=>tr04a($verifier->execute($proof)['chain']==='CHAIN_ANCHOR_VERIFIED'));
tr04t('malformed proof rejected',fn()=>tr04reject(fn()=>new MerkleProof('wrong',$root,[],0),'Invalid SHA-256 proof hash'));
tr04t('tampered local proof never calls RPC',function()use($p,$verifier,&$calls){$before=$calls;$bad=new MerkleProof(hash('sha256','tampered'),$p['root_hash'],$p['path'],$p['leaf_index']);tr04a($verifier->execute($bad)['local']==='INVALID_PROOF' && $calls===$before);});
tr04t('local valid root not institutionally anchored remains distinct',function()use($verifier){$h=hash('sha256','unregistered');tr04a($verifier->execute(new MerkleProof($h,$h,[],0))['chain']==='NOT_ANCHORED');});
tr04t('corrupted readback cannot produce green UI',function()use(&$corrupt,$verifier,$proof){$corrupt=true;tr04a($verifier->execute($proof)['chain']==='CHAIN_MISMATCH');$corrupt=false;});
tr04t('RPC outage distinct from proof invalidity',function()use(&$outage,$verifier,$proof){$outage=true;$v=$verifier->execute($proof);tr04a($v['local']==='LOCAL_PROOF_VALID' && $v['chain']==='CHAIN_UNAVAILABLE');$outage=false;});
tr04t('chain outage does not mutate finalized facts',function()use(&$outage,$reader,$service,$type,$repo){$before=serialize($reader->findEligibleFact($type,'1'));$outage=true;tr04reject(fn()=>$service->execute($type,['1'],42),'CHAIN_UNAVAILABLE');tr04a(serialize($reader->findEligibleFact($type,'1'))===$before && $repo->loadBatch(42)['status']==='ANCHOR_FAILED');$outage=false;});
tr04t('failed job recovers same prepared root',fn()=>tr04a($service->execute($type,['1'],42)['anchor']['root_hash']===$repo->loadBatch(42)['root']));
tr04t('corrupted receipt status rejected',function()use($repo,$stored,$root){$bad=new SepoliaBlockchainAdapter($repo,fn()=>array_replace($stored['evidence'],['receipt_status'=>0]));tr04reject(fn()=>$bad->getAnchor($root),'CHAIN_MISMATCH');});
tr04t('other chain evidence rejected',function()use($repo,$stored,$root){$bad=new SepoliaBlockchainAdapter($repo,fn()=>array_replace($stored['evidence'],['chain_id'=>84532]));tr04reject(fn()=>$bad->getAnchor($root),'CHAIN_MISMATCH');});
tr04t('simulated result rejected as real evidence',function()use($repo,$stored,$root){$bad=new SepoliaBlockchainAdapter($repo,fn()=>array_replace($stored['evidence'],['evidence_class'=>'SIMULATION']));tr04reject(fn()=>$bad->getAnchor($root),'CHAIN_MISMATCH');});
tr04t('no evidence directory fail closed',fn()=>tr04reject(fn()=>new FileAnchorEvidenceRepository(''),'TRUST_ANCHOR_EVIDENCE_DIR_REQUIRED'));
tr04t('public web directory cannot store journal',fn()=>tr04reject(fn()=>new FileAnchorEvidenceRepository(dirname(__DIR__)),'TRUST_EVIDENCE_MUST_BE_OUTSIDE_WEB_ROOT'));
tr04t('historical simulated adapter truthful network',fn()=>tr04a((new EvmBlockchainAdapter('anvil'))->getNetwork()==='mock_evm'));
tr04t('private evidence field rejected',fn()=>tr04reject(fn()=>$repo->saveBatch(43,['batch_id'=>43,'root'=>hash('sha256','unused-private-field-fixture'),'record_count'=>3,'private_key'=>'not-a-key']),'PRIVATE_EVIDENCE_FIELD_REJECTED'));
$factVerifier=new \SmartThesis\Modules\Trust\Application\VerifyFinalizedFactProof($reader,$repo,$verifier,$builder);
tr04t('issued fact binds to its own stored canonical leaf',fn()=>tr04a($factVerifier->execute('1')['chain']==='CHAIN_ANCHOR_VERIFIED'));
tr04t('unknown credential has no proof authority',fn()=>tr04a($factVerifier->execute('999')['local']==='TRUST_FACT_NOT_FINALIZED'));
tr04t('stored canonical bytes tamper detected',function()use($repo,$stored,$root,$verifier,$proof){$changed=$stored;$changed['canonical_payloads'][0].=' ';$repo->saveBatch(41,$changed);tr04a($verifier->execute($proof)['local']==='FACT_HASH_MISMATCH');$repo->saveBatch(41,$stored);});
echo "TR04_ANCHOR_FLOW $passed/$total UNIT_INTEGRATION_MOCKED_CHAIN_EXTERNAL_REQUESTS_0\n";exit($passed===$total?0:1);
