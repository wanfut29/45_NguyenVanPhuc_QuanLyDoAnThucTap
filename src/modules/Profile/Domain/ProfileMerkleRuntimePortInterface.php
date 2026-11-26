<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Profile\Domain;

use SmartThesis\Modules\Trust\Domain\Port\AnchorEvidenceRepositoryInterface;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\ChainEvidencePortInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;

/**
 * Domain port supplying trust primitives and finalized credential facts to ProfileMerkleSnapshotService.
 */
interface ProfileMerkleRuntimePortInterface
{
    public function createCanonicalizer(): CanonicalizerInterface;

    public function createEvidenceRepository(string $directory): AnchorEvidenceRepositoryInterface;

    public function createChainAdapter(AnchorEvidenceRepositoryInterface $repository): ChainEvidencePortInterface;

    public function resolveSigner(): CredentialSignerInterface;

    public function resolveVerifier(): ?CredentialSignatureVerifierInterface;

    /** @return array<string, mixed>|null */
    public function resolveGraduationCredential(int $studentId, ?array $credentialsOverride): ?array;

    public function hasPostAnchorCoreMutation(int $studentId, string $issuedAtUtc): bool;
}
