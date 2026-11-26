<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Application;

use InvalidArgumentException;
use RuntimeException;
use SmartThesis\Modules\Trust\Domain\Model\AcademicCredential;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;

/**
 * CredentialIssuanceService — Issues canonical, signed W3C-compatible Verifiable Credentials.
 * 
 * Strict Invariant: Cryptographically blinds student PII using HMAC-SHA-256 with domain separation.
 */
class CredentialIssuanceService
{
    public const SCHEME_HMAC_V1 = 'hmac_sha256_v1';
    public const SCHEME_LEGACY_V0 = 'legacy_sha256_static_salt_v0';

    public function __construct(
        private readonly CanonicalizerInterface $canonicalizer,
        private readonly CredentialSignerInterface $signer,
        private readonly string $issuerId = 'did:web:smart-thesis.edu.vn:issuers:faculty-it',
        private readonly string $issuerName = 'Can Tho University of Technology',
        private readonly ?string $pseudonymKey = null,
        private readonly string $activeScheme = self::SCHEME_HMAC_V1
    ) {}

    /**
     * Computes hardened student pseudonym using HMAC-SHA-256 with domain separation.
     * 
     * Invariant: TRUST_PSEUDONYM_KEY must provide >= 256 bits of external entropy.
     * 
     * @return array{studentIdentifierHash: string, pseudonymScheme: string, schemeVersion: string}
     */
    public function computePseudonym(int|string $studentId, ?string $scheme = null): array
    {
        $targetScheme = $scheme ?? $this->activeScheme;

        if ($targetScheme === self::SCHEME_HMAC_V1) {
            $key = $this->pseudonymKey ?? getenv('TRUST_PSEUDONYM_KEY');
            if (!$key || trim($key) === '') {
                $appEnv = getenv('APP_ENV') ?: 'local';
                if ($appEnv === 'local' || $appEnv === 'testing') {
                    $key = 'local_test_entropy_pseudonym_key_256bit_minimum_required_for_hmac';
                } else {
                    throw new RuntimeException("TRUST_PSEUDONYM_KEY must be configured for HMAC-SHA-256 pseudonymization.");
                }
            }

            // Domain-separated message (Section 21)
            $message = "smart-thesis:credential-subject:v1:{$studentId}";
            $hash = hash_hmac('sha256', $message, $key);

            return [
                'studentIdentifierHash' => $hash,
                'pseudonymScheme'       => self::SCHEME_HMAC_V1,
                'schemeVersion'         => '1.0',
            ];
        }

        if ($targetScheme === self::SCHEME_LEGACY_V0) {
            // Legacy migration compatibility (Section 23)
            $legacySalt = getenv('TRUST_LEGACY_SALT') ?: 'smart_thesis_provenance_salt_2026';
            $hash = hash('sha256', "{$studentId}:{$legacySalt}");

            return [
                'studentIdentifierHash' => $hash,
                'pseudonymScheme'       => self::SCHEME_LEGACY_V0,
                'schemeVersion'         => '0.1',
            ];
        }

        throw new InvalidArgumentException("Unknown pseudonym scheme: {$targetScheme}");
    }

    public function issueCredential(
        int $studentId,
        string $topicTitle,
        string $degreeLevel,
        string $faculty,
        float $finalGrade,
        string $defenseDate,
        string $councilDecision = 'APPROVED',
        ?string $scheme = null
    ): AcademicCredential {
        $credentialId = "urn:uuid:" . bin2hex(random_bytes(16));
        $issuanceDate = gmdate('Y-m-d\TH:i:s\Z');

        // Cryptographic identity blinding with domain separation & versioned scheme
        $pseudonymData = $this->computePseudonym($studentId, $scheme);

        $credential = new AcademicCredential(
            $credentialId,
            [
                'id'   => $this->issuerId,
                'name' => $this->issuerName,
            ],
            $issuanceDate,
            $pseudonymData,
            [
                'councilDecision' => $councilDecision,
                'defenseDate'     => $defenseDate,
                'degreeLevel'     => $degreeLevel,
                'faculty'         => $faculty,
                'finalGrade'      => number_format($finalGrade, 2, '.', ''),
                'topicTitle'      => $topicTitle,
            ]
        );

        // Sign the canonical payload
        $canonicalJson = $this->canonicalizer->canonicalize($credential->toCanonicalPayload());
        $signature = $this->signer->sign($canonicalJson);
        $credential->setSignature($signature);

        return $credential;
    }
}
