<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Application;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
use SmartThesis\Modules\Trust\Domain\Port\BlockchainAnchorPortInterface;
use SmartThesis\Modules\Trust\Domain\Port\AnchorEvidenceRepositoryInterface;
/** CLI post-fact worker. Never writes Academic Core; reader is the owning-domain gate. */
final class AnchorFinalizedFacts
{
    public function __construct(private readonly FinalizedAcademicFactReaderInterface $reader,private readonly MerkleBatchService $merkle,
        private readonly BlockchainAnchorPortInterface $chain,private readonly AnchorEvidenceRepositoryInterface $repository) {}
    public function execute(string $type,array $references,int $batchId,string $workload='AUTHORITATIVE_FINALIZED_PROJECTION'): array
    {
        if (!in_array($workload,['AUTHORITATIVE_FINALIZED_PROJECTION','SYNTHETIC_FINALIZED_FIXTURE'],true)) throw new \InvalidArgumentException('INVALID_WORKLOAD');
        if ($batchId<=0 || count($references)<1 || count($references)>5 || count(array_unique($references))!==count($references)) throw new \InvalidArgumentException('INVALID_BOUNDED_BATCH');
        $facts=[];
        foreach ($references as $ref) {
            if (!is_string($ref)) throw new \InvalidArgumentException('INVALID_FACT_REFERENCE');
            $fact=$this->reader->findEligibleFact($type,$ref);
            if ($fact===null) throw new \RuntimeException('TRUST_FACT_NOT_FINALIZED');$facts[]=$fact;
        }
        $built=$this->merkle->buildFinalizedFacts($facts);
        $proofs=array_map(static fn($p)=>$p->toArray(),array_values($built['proofs']));
        $this->repository->withLock(function()use($batchId,$built,$proofs,$facts,$workload):void {
            $existing=$this->repository->loadBatch($batchId);
            if ($existing && ($existing['root']!==$built['root'] || $existing['record_count']!==count($facts))) throw new \RuntimeException('ANCHOR_CONFLICT');
            if (!$existing) $this->repository->saveBatch($batchId,['batch_id'=>$batchId,'root'=>$built['root'],'record_count'=>count($facts),'proofs'=>$proofs,'canonical_payloads'=>array_values($built['canonical_payloads']),'workload'=>$workload,'finalized_gate'=>true,'status'=>'LOCAL_ONLY']);
        });
        $anchor=$this->chain->anchorRoot($built['root'],$batchId,count($facts));
        return ['anchor'=>$anchor->toArray(),'proofs'=>$proofs,'evidence'=>$this->repository->loadBatch($batchId)['evidence']??null];
    }
}
