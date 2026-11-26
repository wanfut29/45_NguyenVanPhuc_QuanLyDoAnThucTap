<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') {http_response_code(403);exit;}
require dirname(__DIR__,2).'/bootstrap.php';
use SmartThesis\Modules\Trust\Application\AnchorFinalizedFacts;
use SmartThesis\Modules\Trust\Application\MerkleBatchService;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\NodeSepoliaClient;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\SepoliaBlockchainAdapter;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlIssuedAcademicCredentialFactReader;
try {
    $options=getopt('',['operation:','batch-id:','credential-ids:','synthetic','count:']);
    $operation=$options['operation']??'preflight';
    $repo=new FileAnchorEvidenceRepository(getenv('TRUST_ANCHOR_EVIDENCE_DIR')?:'');
    $client=new NodeSepoliaClient();
    if ($operation==='deploy') {
        $out=$repo->withLock(fn()=>$client->call(['operation'=>'deploy','journal'=>$repo->deploymentPath()]));
    } elseif ($operation==='preflight') {$out=$client->call(['operation'=>'preflight']);}
    elseif ($operation==='anchor') {
        // Reuse only this worker's persisted deployment, never arbitrary client-supplied endpoints/contracts.
        if (!getenv('SEPOLIA_CONTRACT_ADDRESS') && !getenv('ANCHOR_CONTRACT_ADDRESS') && is_file($repo->deploymentPath())) {
            $deployment=json_decode(file_get_contents($repo->deploymentPath()),true,32,JSON_THROW_ON_ERROR);
            $address=$deployment['contract_address']??'';
            if (!preg_match('/^0x[a-fA-F0-9]{40}$/D',$address)) throw new RuntimeException('SEPOLIA_CONTRACT_ADDRESS_REQUIRED');
            putenv('SEPOLIA_CONTRACT_ADDRESS='.$address);
        }
        $batch=filter_var($options['batch-id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if ($batch===false) throw new RuntimeException('BATCH_ID_REQUIRED');
        $synthetic=array_key_exists('synthetic',$options);
        if ($synthetic) {
            $count=filter_var($options['count']??'3',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>5]]);
            if ($count===false) throw new RuntimeException('INVALID_BOUNDED_BATCH');
            $refs=array_map('strval',range(1,$count));
            // Explicit operator-approved synthetic finalized fixture: no production DB writes or reads.
            $reader=new class implements FinalizedAcademicFactReaderInterface {
                public function findEligibleFact(string $type,string $ref): ?FinalizedAcademicFact {
                    if (!in_array($ref,['1','2','3','4','5'],true)) return null;
                    return new FinalizedAcademicFact('urn:smart-thesis:academic-fact:hmac-sha256:'.hash('sha256','TR04-SYNTHETIC-FACT-'.$ref),
                        'urn:smart-thesis:subject:hmac-sha256:'.hash('sha256','TR04-SYNTHETIC-SUBJECT-'.$ref),$type,['track'=>'ACADEMIC_CREDENTIAL','completion_status'=>'COMPLETED']);
                }
            };
        } else {
            $refs=explode(',',$options['credential-ids']??'');
            foreach ($refs as $ref) if (!ctype_digit($ref) || (int)$ref<=0) throw new RuntimeException('ISSUED_CREDENTIAL_IDS_REQUIRED');
            $reader=new SqlIssuedAcademicCredentialFactReader(\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance(),getenv('TRUST_CREDENTIAL_REFERENCE_KEY')?:'');
        }
        $service=new AnchorFinalizedFacts($reader,new MerkleBatchService(new Rfc8785Canonicalizer()),new SepoliaBlockchainAdapter($repo),$repo);
        $out=$service->execute(FinalizedAcademicFact::TYPE_ACADEMIC_CREDENTIAL,$refs,$batch,$synthetic?'SYNTHETIC_FINALIZED_FIXTURE':'AUTHORITATIVE_FINALIZED_PROJECTION');
    } else throw new RuntimeException('INVALID_OPERATION');
    echo json_encode($out,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
} catch (Throwable $e) {
    $code=$e->getMessage();if (!preg_match('/^[A-Z_]{1,80}$/D',$code)) $code='TRUST_OPERATION_FAILED';
    echo json_encode(['status'=>'BLOCKED_OR_FAILED','error'=>$code],JSON_THROW_ON_ERROR)."\n";exit(1);
}
