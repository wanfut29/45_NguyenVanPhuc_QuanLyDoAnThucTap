<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Application;

use InvalidArgumentException;
use SmartThesis\Modules\Trust\Domain\Model\AcademicCredential;
use SmartThesis\Modules\Trust\Domain\Model\AnchorRecord;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Domain\Model\MerkleTree;
use SmartThesis\Modules\Trust\Domain\Port\BlockchainAnchorPortInterface;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;

/**
 * MerkleBatchService — Assembles binary Merkle trees from credential batches and anchors roots.
 */
class MerkleBatchService
{
    public function __construct(
        private readonly CanonicalizerInterface $canonicalizer,
        private readonly ?BlockchainAnchorPortInterface $blockchain = null
    ) {}

    /**
     * Local post-fact commitments. No signer, TSA, chain call or Core write.
     * @param \SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact[] $facts
     * @return array{root:string,tree:MerkleTree,proofs:array<string,MerkleProof>,execution:string}
     */
    public function buildFinalizedFacts(array $facts): array
    {
        if ($facts===[]) throw new InvalidArgumentException('EMPTY_FINALIZED_FACT_SET');
        $leaves=[];$canonicalPayloads=[];
        foreach ($facts as $fact) {
            if (!$fact instanceof \SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact) {
                throw new InvalidArgumentException('Only finalized Core projections are accepted');
            }
            if (isset($leaves[$fact->academicFactRef])) throw new InvalidArgumentException('Duplicate academic fact');
            $payload=[
                'schema'=>'TR03-FINALIZED-FACT-V1','source'=>$fact->source,
                'academic_fact_ref'=>$fact->academicFactRef,'subject_ref'=>$fact->subjectRef,
                'fact_type'=>$fact->academicFactType,'claims'=>$fact->credentialClaims(),
            ];
            $canonicalPayloads[$fact->academicFactRef]=$this->canonicalizer->canonicalize($payload);
            $leaves[$fact->academicFactRef]=hash('sha256',$canonicalPayloads[$fact->academicFactRef]);
        }
        ksort($leaves,SORT_STRING);ksort($canonicalPayloads,SORT_STRING);
        $tree=new MerkleTree(array_values($leaves)); $proofs=[];
        foreach (array_keys($leaves) as $index=>$reference) $proofs[$reference]=$tree->getProof($index);
        return ['root'=>$tree->getRoot(),'tree'=>$tree,'proofs'=>$proofs,'execution'=>'LOCAL_MERKLE_ONLY','canonical_payloads'=>$canonicalPayloads];
    }

    /**
     * Batches credentials into a Merkle tree and anchors the root onto blockchain.
     * 
     * @param AcademicCredential[] $credentials
     * @return array{anchor: AnchorRecord, tree: MerkleTree, proofs: array<string, MerkleProof>}
     */
    public function batchAndAnchor(array $credentials, int $batchId): array
    {
        if (empty($credentials)) {
            throw new InvalidArgumentException("Cannot batch empty credential list.");
        }

        // 1. Calculate canonical leaf hashes
        $leafHashes = [];
        $credentialMap = [];
        foreach ($credentials as $idx => $cred) {
            $hash = $cred->calculateHash($this->canonicalizer);
            $leafHashes[] = $hash;
            $credentialMap[$hash] = $cred;
        }

        // 2. Build Merkle Tree
        $tree = new MerkleTree($leafHashes);
        $root = $tree->getRoot();

        // 3. Anchor Root on Blockchain
        if ($this->blockchain === null) throw new \RuntimeException('BLOCKCHAIN_UNAVAILABLE');
        $anchor = $this->blockchain->anchorRoot($root, $batchId, count($credentials));

        // 4. Generate Inclusion Proofs and attach root to credentials
        $proofs = [];
        foreach ($credentials as $idx => $cred) {
            $cred->setMerkleRoot($root);
            $proof = $tree->getProof($idx);
            $proofs[$cred->getCredentialId()] = $proof;
        }

        return [
            'anchor' => $anchor,
            'tree'   => $tree,
            'proofs' => $proofs,
        ];
    }
}
