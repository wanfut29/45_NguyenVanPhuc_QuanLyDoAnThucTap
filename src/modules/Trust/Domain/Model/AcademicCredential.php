<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use InvalidArgumentException;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;

/**
 * AcademicCredential — Self-describing W3C-compatible Verifiable Academic Credential.
 * 
 * Strict Invariant: Contains ZERO raw student PII. Student identity is cryptographically
 * blinded via studentIdentifierHash = SHA-256(student_id + institutional_salt).
 */
final class AcademicCredential
{
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_REVOKED = 'REVOKED';
    public const STATUS_SUPERSEDED = 'SUPERSEDED';

    public function __construct(
        private readonly string $credentialId,
        private readonly array $issuer,
        private readonly string $issuanceDate,
        private readonly array $credentialSubject,
        private readonly array $academicClaim,
        private readonly string $schemaVersion = '1.0.0',
        private string $status = self::STATUS_ACTIVE,
        private ?string $signature = null,
        private ?string $merkleRoot = null
    ) {
        if (trim($this->credentialId) === '') {
            throw new InvalidArgumentException("Credential ID cannot be empty.");
        }
        if (empty($this->issuer['id']) || empty($this->issuer['name'])) {
            throw new InvalidArgumentException("Issuer must include 'id' and 'name'.");
        }
        if (empty($this->credentialSubject['studentIdentifierHash'])) {
            throw new InvalidArgumentException("Credential subject must include blinded studentIdentifierHash.");
        }
        if (!in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_REVOKED, self::STATUS_SUPERSEDED], true)) {
            throw new InvalidArgumentException("Invalid credential status: {$this->status}");
        }
    }

    public function getCredentialId(): string
    {
        return $this->credentialId;
    }

    public function getIssuer(): array
    {
        return $this->issuer;
    }

    public function getIssuanceDate(): string
    {
        return $this->issuanceDate;
    }

    public function getCredentialSubject(): array
    {
        return $this->credentialSubject;
    }

    public function getAcademicClaim(): array
    {
        return $this->academicClaim;
    }

    public function getSchemaVersion(): string
    {
        return $this->schemaVersion;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        if (!in_array($status, [self::STATUS_ACTIVE, self::STATUS_REVOKED, self::STATUS_SUPERSEDED], true)) {
            throw new InvalidArgumentException("Invalid status: {$status}");
        }
        $this->status = $status;
    }

    public function getSignature(): ?string
    {
        return $this->signature;
    }

    public function setSignature(string $signature): void
    {
        $this->signature = $signature;
    }

    public function getMerkleRoot(): ?string
    {
        return $this->merkleRoot;
    }

    public function setMerkleRoot(string $root): void
    {
        $this->merkleRoot = $root;
    }

    /**
     * Produces the canonical claims dictionary prior to signature or anchoring.
     */
    public function toCanonicalPayload(): array
    {
        return [
            '$schema'           => "https://smart-thesis.edu.vn/schemas/academic-credential-v{$this->schemaVersion}.json",
            'academicClaim'     => $this->academicClaim,
            'credentialId'      => $this->credentialId,
            'credentialSubject' => $this->credentialSubject,
            'issuanceDate'      => $this->issuanceDate,
            'issuer'            => $this->issuer,
            'schemaVersion'     => $this->schemaVersion,
        ];
    }

    public function calculateHash(CanonicalizerInterface $canonicalizer): string
    {
        return $canonicalizer->hash($this->toCanonicalPayload());
    }

    public function toArray(): array
    {
        $data = $this->toCanonicalPayload();
        $data['status'] = $this->status;
        if ($this->signature !== null) {
            $data['proof'] = [
                'type'               => 'Ed25519Signature2020',
                'created'            => $this->issuanceDate,
                'verificationMethod' => $this->issuer['id'] . '#key-1',
                'proofValue'         => $this->signature,
            ];
        }
        if ($this->merkleRoot !== null) {
            $data['anchoring'] = [
                'type'       => 'EthereumSepoliaMerkleAnchor',
                'merkleRoot' => $this->merkleRoot,
            ];
        }
        return $data;
    }
}
