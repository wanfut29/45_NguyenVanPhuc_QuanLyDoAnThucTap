<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Application;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Domain\Port\AnchorEvidenceRepositoryInterface;
use SmartThesis\Modules\Trust\Domain\Port\ChainEvidencePortInterface;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
final class VerifyFinalizedFactProof
{
    public function __construct(
        private readonly FinalizedAcademicFactReaderInterface $reader,
        private readonly AnchorEvidenceRepositoryInterface $repository,
        private readonly VerifyAcademicProof $verifier,
        private readonly MerkleBatchService $merkle,
        private readonly ?ChainEvidencePortInterface $chain = null
    ) {}

    public function execute(string $credentialRef): array
    {
        $resolved = $this->resolveVerifiedLocal($credentialRef);
        if (!$resolved['ok']) {
            return $resolved['error'];
        }
        return $this->verifier->execute($resolved['proof']);
    }

    /**
     * Exports a Zero-PII self-contained Merkle inclusion proof bundle for independent verification.
     */
    public function exportBundle(string $credentialRef): ?array
    {
        $resolved = $this->resolveVerifiedLocal($credentialRef);
        if (!$resolved['ok'] || $this->chain === null) {
            return null;
        }
        $proof = $resolved['proof'];
        try {
            $evidence = $this->chain->evidence($proof->getRootHash());
        } catch (\Throwable) {
            return null;
        }
        if (!$evidence || ($evidence['status'] ?? '') !== 'VERIFIED_ON_CHAIN') {
            return null;
        }
        $payloadBytes = $resolved['canonical_payload'];
        $decodedPayload = json_decode($payloadBytes, true, 32, JSON_THROW_ON_ERROR);
        $hexPrefixedProof = array_map(
            static fn(array $step): string => '0x' . $step['sibling'],
            $proof->getPath()
        );

        return [
            'schema' => 'SmartThesis-Portable-Proof-V1',
            'exported_at' => gmdate('c'),
            'zero_pii_notice' => 'No personally identifiable information or internal database IDs appear in canonical_payload or Merkle proof.',
            'credential_status_at_export' => 'ACTIVE',
            'canonical_payload' => $decodedPayload,
            'canonical_payload_json' => $payloadBytes,
            'merkle' => [
                'algorithm' => 'SHA-256-BINARY-ODD-DUPLICATE-NO-PREFIX',
                'leaf_hash' => $proof->getLeafHash(),
                'leaf_index' => $proof->getLeafIndex(),
                'path_depth' => count($proof->getPath()),
                'root_hash' => $proof->getRootHash(),
                'path' => $proof->getPath(),
                'solidity_verify_args' => [
                    'root' => '0x' . $proof->getRootHash(),
                    'leaf' => '0x' . $proof->getLeafHash(),
                    'proof' => $hexPrefixedProof,
                    'index' => $proof->getLeafIndex(),
                ],
            ],
            'blockchain' => [
                'network' => (string)($evidence['network'] ?? 'sepolia'),
                'chain_id' => (int)($evidence['chain_id'] ?? 11155111),
                'contract_address' => (string)($evidence['contract_address'] ?? ''),
                'batch_id' => (int)($evidence['batch_id'] ?? 0),
                'record_count' => (int)($evidence['record_count'] ?? 0),
                'tx_hash' => (string)($evidence['tx_hash'] ?? ''),
                'block_number' => (int)($evidence['block_number'] ?? 0),
                'block_timestamp' => (string)($evidence['block_timestamp'] ?? ''),
                'evidence_class' => (string)($evidence['evidence_class'] ?? ''),
            ],
        ];
    }

    private function resolveVerifiedLocal(string $credentialRef): array
    {
        $fact = $this->reader->findEligibleFact(FinalizedAcademicFact::TYPE_ACADEMIC_CREDENTIAL, $credentialRef);
        if (!$fact) {
            return ['ok' => false, 'error' => ['local' => 'TRUST_FACT_NOT_FINALIZED', 'chain' => 'NOT_ANCHORED']];
        }
        $entry = $this->repository->loadFactProof($fact->academicFactRef);
        if (!$entry) {
            return ['ok' => false, 'error' => ['local' => 'NOT_AVAILABLE', 'chain' => 'NOT_ANCHORED']];
        }
        $p = $entry['proof'];
        $proof = new MerkleProof($p['leaf_hash'], $p['root_hash'], $p['path'], $p['leaf_index']);
        if (!$proof->verify()) {
            return ['ok' => false, 'error' => ['local' => 'INVALID_PROOF', 'chain' => 'NOT_VERIFIED']];
        }
        $batch = $this->repository->loadRoot($proof->getRootHash());
        $bytes = $batch['canonical_payloads'][$proof->getLeafIndex()] ?? null;
        if (!is_string($bytes) || (json_decode($bytes, true, 32, JSON_THROW_ON_ERROR)['academic_fact_ref'] ?? null) !== $fact->academicFactRef) {
            return ['ok' => false, 'error' => ['local' => 'FACT_HASH_MISMATCH', 'chain' => 'NOT_VERIFIED']];
        }
        $current = $this->merkle->buildFinalizedFacts([$fact]);
        $currentLeaf = array_values($current['proofs'])[0]->getLeafHash();
        if (!hash_equals($currentLeaf, $proof->getLeafHash())) {
            return ['ok' => false, 'error' => ['local' => 'FACT_HASH_MISMATCH', 'chain' => 'NOT_VERIFIED']];
        }
        return ['ok' => true, 'proof' => $proof, 'canonical_payload' => $bytes];
    }
}
