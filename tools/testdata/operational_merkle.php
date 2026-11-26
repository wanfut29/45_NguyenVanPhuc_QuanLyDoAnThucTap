<?php
declare(strict_types=1);
require '/var/www/html/bootstrap.php';
if(SmartThesis\Shared\Infrastructure\Configuration\Env::isProduction()||SmartThesis\Shared\Infrastructure\Configuration\Env::getString('DB_HOST','')!=='mysql'||SmartThesis\Shared\Infrastructure\Configuration\Env::getString('DB_NAME','')!=='smart_thesis')exit(79);
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlFinalizedAcademicFactReader;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Application\MerkleBatchService;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
$key=trim(file_get_contents('/tmp/td01-r3-reference.key'));$db=DatabaseConnection::getInstance();$reader=new SqlFinalizedAcademicFactReader($db,$key);$facts=[];
// Reader is THESIS_COMPLETION only. Do not mislabel internship completion as THESIS.
foreach($db->fetchAll("SELECT r.id FROM registrations r JOIN topics t ON t.id=r.topic_id WHERE t.type='thesis' AND r.status='completed' AND r.grading_status='finalized' ORDER BY r.id") as $row){$fact=$reader->findEligibleFact(FinalizedAcademicFact::TYPE_THESIS_COMPLETION,(string)$row['id']);if($fact!==null)$facts[]=$fact;}
$b=(new MerkleBatchService(new Rfc8785Canonicalizer()))->buildFinalizedFacts($facts);$proofs=[];foreach($b['proofs'] as $ref=>$proof){if(!$proof->verify())throw new RuntimeException('PROOF_FAILED');$proofs[$ref]=$proof->toArray();}
echo json_encode(['scope'=>'SYNTHETIC_FINALIZED_THESIS_ONLY','leaf_count'=>count($facts),'root'=>$b['root'],'proofs'=>$proofs,'all_proofs_valid'=>true,'internship_credential'=>'NOT_REPRESENTABLE_WITH_CURRENT_SYSTEM','chain_anchor'=>'NOT_AVAILABLE','external_requests'=>0,'core_writes'=>0],JSON_THROW_ON_ERROR);
