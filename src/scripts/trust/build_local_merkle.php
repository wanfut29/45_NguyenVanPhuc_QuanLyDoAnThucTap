<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(77);
require dirname(__DIR__,2).'/bootstrap.php';
use SmartThesis\Shared\Infrastructure\Configuration\Env;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlFinalizedAcademicFactReader;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Application\MerkleBatchService;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
$options=getopt('',['output:','reference-key-file:']);
if (Env::isProduction() || Env::getString('DB_NAME',Env::getString('DB_DATABASE',''))!=='smart_thesis'
    || Env::getString('DB_HOST','')!=='mysql' || !isset($options['output'])) exit(77);
$key=Env::getString('TRUST_CREDENTIAL_REFERENCE_KEY','');$referenceMode='CONFIGURED_REFERENCE_KEY';
if ($key==='' && isset($options['reference-key-file'])) {
    $path=$options['reference-key-file'];
    if (!is_file($path) || (fileperms($path)&0077)!==0) exit(77);
    $key=trim(file_get_contents($path));$referenceMode='SYNTHETIC_TEST_REFERENCE_KEY';
}
if (strlen($key)<32) {echo "TR03_REFERENCE_KEY_REQUIRED\n";exit(77);}
$db=DatabaseConnection::getInstance();
// Explicit TD01 synthetic-only gate; no institutional corpus is accepted.
$bad=$db->fetchOne("SELECT COUNT(*) n FROM users WHERE role='student' AND username NOT LIKE 'SYN-%'");
if ((int)$bad['n']!==0) exit(77);
$records=$db->fetchAll("SELECT id FROM registrations WHERE status='completed' AND grading_status='finalized' ORDER BY id");
$reader=new SqlFinalizedAcademicFactReader($db,$key);$facts=[];
foreach($records as $record) {
    $fact=$reader->findEligibleFact(FinalizedAcademicFact::TYPE_THESIS_COMPLETION,(string)$record['id']);
    if($fact!==null)$facts[]=$fact;
}
$service=new MerkleBatchService(new Rfc8785Canonicalizer());
$batch=$service->buildFinalizedFacts($facts);$proofs=[];
foreach($batch['proofs'] as $ref=>$proof){if(!$proof->verify())throw new RuntimeException('LOCAL_PROOF_FAILED');$proofs[$ref]=$proof->toArray();}
$result=['execution'=>'LOCAL_MERKLE_ONLY','workload'=>'SYNTHETIC_E3','reference_mode'=>$referenceMode,
         'leaf_count'=>count($facts),'root'=>$batch['root'],'proofs'=>$proofs,'all_proofs_valid'=>true,
         'external_requests'=>0,'core_writes'=>0,'pii_in_anchor_payload'=>false,
         'anchor_payload'=>['root'=>$batch['root'],'record_count'=>count($facts)],'chain_anchor'=>'NOT_AVAILABLE'];
$path=$options['output'];if(file_exists($path))throw new RuntimeException('OUTPUT_ALREADY_EXISTS');
$previous=umask(0077);file_put_contents($path,json_encode($result,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));umask($previous);
echo json_encode(['TR03'=>'PASS','execution'=>'LOCAL_MERKLE_ONLY','leaf_count'=>count($facts),'root'=>$batch['root'],'proofs_verified'=>count($proofs),'external_requests'=>0])."\n";
