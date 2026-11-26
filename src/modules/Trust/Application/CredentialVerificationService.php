<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Application;

use SmartThesis\Modules\Trust\Domain\Model\AcademicCredential;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Domain\Port\BlockchainAnchorPortInterface;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;

/**
 * CredentialVerificationService — Autonomous verification engine for Verifiable Credentials.
 */
class CredentialVerificationService
{
    public const VERIFIED_VALID = 'VERIFIED_VALID';
    public const REJECT_HASH_MISMATCH = 'REJECT_HASH_MISMATCH';
    public const REJECT_INVALID_SIGNATURE = 'REJECT_INVALID_SIGNATURE';
    public const REJECT_PROOF_MISMATCH = 'REJECT_PROOF_MISMATCH';
    public const REJECT_ROOT_NOT_ANCHORED = 'REJECT_ROOT_NOT_ANCHORED';
    public const REJECT_REVOKED = 'REJECT_REVOKED';
    public const FLAG_SUPERSEDED = 'FLAG_SUPERSEDED';

    public function __construct(
        private readonly CanonicalizerInterface $canonicalizer,
        private readonly CredentialSignerInterface $signer,
        private readonly BlockchainAnchorPortInterface $blockchain
    ) {}

    /**
     * Verifies an academic credential with optional Merkle inclusion proof.
     * 
     * @return array{valid: bool, status: string, details: array, verified_at: string}
     */
    public function verifyCredential(
        AcademicCredential $credential,
        ?MerkleProof $merkleProof = null,
        ?string $expectedLeafHash = null
    ): array {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $details = [];

        // 1. Status Check (Revocation / Superseded)
        if ($credential->getStatus() === AcademicCredential::STATUS_REVOKED) {
            return [
                'valid'       => false,
                'status'      => self::REJECT_REVOKED,
                'message'     => 'Credential has been revoked by the issuing institution.',
                'details'     => ['revoked' => true],
                'verified_at' => $now,
            ];
        }

        // 2. Canonical Hash Verification
        $canonicalJson = $this->canonicalizer->canonicalize($credential->toCanonicalPayload());
        $computedHash = hash('sha256', $canonicalJson);
        $details['computed_hash'] = $computedHash;

        if ($expectedLeafHash !== null && !hash_equals($expectedLeafHash, $computedHash)) {
            return [
                'valid'       => false,
                'status'      => self::REJECT_HASH_MISMATCH,
                'message'     => 'Payload hash does not match claimed hash (Tamper detected).',
                'details'     => $details,
                'verified_at' => $now,
            ];
        }

        // 3. Digital Signature Verification
        $signature = $credential->getSignature();
        if ($signature === null || !$this->signer->verify($canonicalJson, $signature)) {
            return [
                'valid'       => false,
                'status'      => self::REJECT_INVALID_SIGNATURE,
                'message'     => 'Digital signature is missing or cryptographically invalid.',
                'details'     => $details,
                'verified_at' => $now,
            ];
        }
        $details['signature_valid'] = true;

        // 4. Merkle Proof Verification (if provided)
        if ($merkleProof !== null) {
            // Verify proof leaf matches computed hash
            if (!hash_equals($computedHash, $merkleProof->getLeafHash())) {
                return [
                    'valid'       => false,
                    'status'      => self::REJECT_HASH_MISMATCH,
                    'message'     => 'Credential hash does not match Merkle leaf hash.',
                    'details'     => $details,
                    'verified_at' => $now,
                ];
            }

            // Verify Merkle tree path to root
            if (!$merkleProof->verify()) {
                return [
                    'valid'       => false,
                    'status'      => self::REJECT_PROOF_MISMATCH,
                    'message'     => 'Cryptographic Merkle inclusion proof is invalid.',
                    'details'     => $details,
                    'verified_at' => $now,
                ];
            }
            $details['merkle_proof_valid'] = true;
            $details['merkle_root'] = $merkleProof->getRootHash();

            // 5. Blockchain Anchor Verification
            if (!$this->blockchain->verifyRoot($merkleProof->getRootHash())) {
                return [
                    'valid'       => false,
                    'status'      => self::REJECT_ROOT_NOT_ANCHORED,
                    'message'     => 'Merkle root hash is not anchored on the blockchain.',
                    'details'     => $details,
                    'verified_at' => $now,
                ];
            }
            $details['blockchain_anchored'] = true;
            $details['network'] = $this->blockchain->getNetwork();
        }

        // 6. Check for SUPERSEDED flag
        if ($credential->getStatus() === AcademicCredential::STATUS_SUPERSEDED) {
            return [
                'valid'       => true,
                'status'      => self::FLAG_SUPERSEDED,
                'message'     => 'Credential is cryptographically authentic but has been superseded by a newer version.',
                'details'     => $details,
                'verified_at' => $now,
            ];
        }

        return [
            'valid'       => true,
            'status'      => self::VERIFIED_VALID,
            'message'     => 'Academic credential successfully verified. Zero tamper detected.',
            'details'     => $details,
            'verified_at' => $now,
        ];
    }
}
