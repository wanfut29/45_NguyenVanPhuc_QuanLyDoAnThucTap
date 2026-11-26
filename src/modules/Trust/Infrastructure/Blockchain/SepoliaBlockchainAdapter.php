<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Infrastructure\Blockchain;
use SmartThesis\Modules\Trust\Domain\Model\AnchorRecord;
use SmartThesis\Modules\Trust\Domain\Port\BlockchainAnchorPortInterface;
use SmartThesis\Modules\Trust\Domain\Port\AnchorEvidenceRepositoryInterface;
final class SepoliaBlockchainAdapter implements \SmartThesis\Modules\Trust\Domain\Port\ChainEvidencePortInterface
{
    private readonly \Closure $client;
    public function __construct(private readonly AnchorEvidenceRepositoryInterface $repository,?callable $client=null)
    {$this->client=\Closure::fromCallable($client??[new NodeSepoliaClient(),'call']);}
    public function getNetwork(): string {return 'sepolia';}
    private function record(array $e,string $root,int $batchId,int $count): AnchorRecord
    {
        if (($e['status']??'')!=='VERIFIED_ON_CHAIN' || ($e['chain_id']??null)!==11155111 || ($e['network']??'')!=='sepolia'
            || ($e['receipt_status']??null)!==1 || ($e['root_match']??false)!==true || ($e['batch_match']??false)!==true || ($e['event_verified']??false)!==true
            || ($e['merkle_root']??'')!=='0x'.$root || ($e['read_back_root']??'')!=='0x'.$root || ($e['batch_id']??null)!==$batchId || ($e['record_count']??null)!==$count
            || !preg_match('/^0x[a-fA-F0-9]{64}$/D',$e['tx_hash']??'') || !preg_match('/^0x[a-fA-F0-9]{40}$/D',$e['contract_address']??'')
            || !is_int($e['block_number']??null) || $e['block_number']<=0 || !ctype_digit((string)($e['gas_used']??'')) || (int)$e['gas_used']<=0
            || ($e['evidence_class']??'')!=='MEASURED_REAL_SEPOLIA') throw new \RuntimeException('CHAIN_MISMATCH');
        return new AnchorRecord($root,$batchId,$count,'sepolia',$e['tx_hash'],$e['block_number'],(int)$e['gas_used'],$e['block_timestamp']);
    }
    public function anchorRoot(string $rootHash,int $batchId,int $recordCount): AnchorRecord
    {
        if (PHP_SAPI!=='cli') throw new \RuntimeException('ANCHOR_CLI_ONLY');
        if (!preg_match('/^[a-f0-9]{64}$/D',$rootHash) || $batchId<=0 || $recordCount<=0) throw new \InvalidArgumentException('INVALID_ANCHOR');
        return $this->repository->withLock(function()use($rootHash,$batchId,$recordCount):AnchorRecord {
            $batch=$this->repository->loadBatch($batchId);
            if (!$batch || ($batch['finalized_gate']??false)!==true) throw new \RuntimeException('TRUST_FACT_NOT_FINALIZED');
            if ($batch['root']!==$rootHash || $batch['record_count']!==$recordCount) throw new \RuntimeException('ANCHOR_CONFLICT');
            $batch['status']='ANCHOR_PENDING';$this->repository->saveBatch($batchId,$batch);
            try {
                $e=($this->client)(['operation'=>'anchor','root'=>$rootHash,'batch_id'=>$batchId,'record_count'=>$recordCount,'journal'=>$this->repository->transactionPath($batchId)]);
                $record=$this->record($e,$rootHash,$batchId,$recordCount);
                $batch['status']='VERIFIED_ON_CHAIN';$batch['evidence']=$e;$this->repository->saveBatch($batchId,$batch);return $record;
            } catch (\Throwable $e) {
                $batch['status']=str_contains($e->getMessage(),'PENDING')?'ANCHOR_PENDING':($e->getMessage()==='ANCHOR_CONFLICT'?'ANCHOR_CONFLICT':'ANCHOR_FAILED');
                $this->repository->saveBatch($batchId,$batch);throw $e;
            }
        });
    }
    public function evidence(string $root): ?array
    {
        $batch=$this->repository->loadRoot($root);
        if (!$batch || !isset($batch['evidence'])) return null;
        $e=($this->client)(['operation'=>'verify','root'=>$root,'batch_id'=>$batch['batch_id'],'record_count'=>$batch['record_count'],'journal'=>$this->repository->transactionPath($batch['batch_id'])]);
        if (($e['status']??'')==='NOT_ANCHORED') throw new \RuntimeException('CHAIN_MISMATCH');
        $this->record($e,$root,$batch['batch_id'],$batch['record_count']);
        $saved=$batch['evidence'];
        foreach (['tx_hash','contract_address','block_hash'] as $key) if (strtolower($saved[$key]??'')!==strtolower($e[$key]??'')) throw new \RuntimeException('CHAIN_MISMATCH');
        return $e;
    }
    public function getAnchor(string $rootHash): ?AnchorRecord
    {$e=$this->evidence($rootHash);return $e?$this->record($e,$rootHash,$e['batch_id'],$e['record_count']):null;}
    public function verifyRoot(string $rootHash): bool {return $this->getAnchor($rootHash)!==null;}
}
