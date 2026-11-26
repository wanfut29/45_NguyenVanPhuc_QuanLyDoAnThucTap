<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Application;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Domain\Port\ChainEvidencePortInterface;
final class VerifyAcademicProof
{
    public function __construct(private readonly ?ChainEvidencePortInterface $chain=null,private readonly ?\SmartThesis\Modules\Trust\Domain\Port\AnchorEvidenceRepositoryInterface $repository=null) {}
    public function execute(MerkleProof $proof): array
    {
        if (!$proof->verify()) return ['local'=>'INVALID_PROOF','chain'=>'NOT_VERIFIED'];
        $result=['local'=>'LOCAL_PROOF_VALID','chain'=>'NOT_ANCHORED'];
        if (!$this->chain) return $result;
        if ($this->repository) {
            $batch=$this->repository->loadRoot($proof->getRootHash());
            if (!$batch) return $result;
            $result['workload']=$batch['workload']??'UNKNOWN';
            $index=$proof->getLeafIndex();$bytes=$batch['canonical_payloads'][$index]??null;
            if (!is_string($bytes) || !hash_equals(hash('sha256',$bytes),$proof->getLeafHash())) return ['local'=>'FACT_HASH_MISMATCH','chain'=>'NOT_VERIFIED'];
        }
        try {
            $e=$this->chain->evidence($proof->getRootHash());
            if ($e) {$result['chain']='CHAIN_ANCHOR_VERIFIED';$result['evidence']=$e;}
        } catch (\Throwable $e) {$result['chain']=$e->getMessage()==='CHAIN_MISMATCH'?'CHAIN_MISMATCH':'CHAIN_UNAVAILABLE';}
        return $result;
    }
}
