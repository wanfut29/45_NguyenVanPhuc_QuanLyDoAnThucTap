<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;

/**
 * W3C Verifiable Credentials Data Model 2.0 + Data Integrity eddsa-jcs-2022 builder/verifier.
 * Strict Zero-PII invariant: rejects personal student fields before canonicalization or signing.
 */
final class W3cVerifiableCredentialV2
{
    public const CONTEXT_V2 = 'https://www.w3.org/ns/credentials/v2';
    public const CONTEXT_SMART_THESIS = 'https://smart-thesis.edu.vn/contexts/academic-credential/v2';
    public const CRYPTOSUITE = 'eddsa-jcs-2022';

    public const FORBIDDEN_PII_KEYS = [
        'student_name',
        'full_name',
        'student_id',
        'student_code',
        'email',
        'phone',
        'gpa',
        'final_score',
        'raw_student_code',
        'address',
        'date_of_birth',
        'private_key',
        'secret_key',
    ];

    /**
     * @param array<mixed> $data
     */
    public static function assertZeroPii(array $data): void
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::FORBIDDEN_PII_KEYS, true)) {
                throw new DomainException('VC_PII_FIELD_REJECTED');
            }
            if (is_array($value)) {
                self::assertZeroPii($value);
            }
        }
    }

    /**
     * @param array<string, mixed> $portableProof
     * @return array<string, mixed>
     */
    public static function fromPortableProof(
        array $portableProof,
        string $issuerDid,
        string $issuerName,
        string $verificationMethod,
        string $statusListUrl,
        string $opaqueStatusRef,
        CanonicalizerInterface $canonicalizer,
        CredentialSignerInterface $signer,
        ?string $createdUtc = null
    ): array {
        if (($portableProof['schema'] ?? '') !== 'SmartThesis-Portable-Proof-V1') {
            throw new InvalidArgumentException('UNSUPPORTED_PORTABLE_PROOF_SCHEMA');
        }

        $payload = $portableProof['canonical_payload'] ?? null;
        $merkle = $portableProof['merkle'] ?? null;
        $blockchain = $portableProof['blockchain'] ?? null;
        if (!is_array($payload) || $payload === [] || !is_array($merkle) || !is_array($blockchain)) {
            throw new InvalidArgumentException('INVALID_PORTABLE_PROOF_BUNDLE');
        }

        if (!str_starts_with($issuerDid, 'did:web:') || trim($issuerName) === '') {
            throw new InvalidArgumentException('INVALID_DID_WEB_ISSUER');
        }
        if (!str_starts_with($verificationMethod, $issuerDid . '#')) {
            throw new InvalidArgumentException('INVALID_VERIFICATION_METHOD');
        }

        $parsedUrl = parse_url($statusListUrl);
        if (!is_array($parsedUrl)
            || strtolower((string) ($parsedUrl['scheme'] ?? '')) !== 'https'
            || trim((string) ($parsedUrl['host'] ?? '')) === ''
            || filter_var($statusListUrl, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('INVALID_HTTPS_STATUS_LIST_URL');
        }

        $leafHash = strtolower((string) ($merkle['leaf_hash'] ?? ''));
        if (preg_match('/^[a-f0-9]{64}$/D', $leafHash) !== 1) {
            throw new InvalidArgumentException('INVALID_MERKLE_LEAF_HASH');
        }

        self::assertZeroPii($payload);

        $subjectRef = (string) ($payload['subject_ref'] ?? '');
        $factRef = (string) ($payload['academic_fact_ref'] ?? '');
        if (!str_starts_with($subjectRef, 'urn:smart-thesis:subject:') || trim($factRef) === '') {
            throw new InvalidArgumentException('INVALID_ZERO_PII_SUBJECT');
        }

        $validFrom = $createdUtc ?? gmdate('Y-m-d\TH:i:s\Z');
        self::assertUtcTimestamp($validFrom);

        $claims = is_array($payload['academic_claims'] ?? null) ? $payload['academic_claims'] : [];
        $track = (string) ($claims['track'] ?? ($payload['track'] ?? 'ACADEMIC_CREDENTIAL'));
        $completionStatus = (string) ($claims['completion_status'] ?? ($payload['completion_status'] ?? 'COMPLETED'));

        $statusIndex = BitstringStatusList::indexForOpaqueRef($opaqueStatusRef);

        $doc = [
            '@context' => [
                self::CONTEXT_V2,
                self::CONTEXT_SMART_THESIS,
            ],
            'id' => 'urn:smart-thesis:vc:sha256:' . $leafHash,
            'type' => ['VerifiableCredential', 'AcademicCompletionCredential'],
            'issuer' => [
                'id' => $issuerDid,
                'name' => $issuerName,
            ],
            'validFrom' => $validFrom,
            'credentialSubject' => [
                'id' => $subjectRef,
                'academicFactRef' => $factRef,
                'academicFactType' => (string) ($payload['academic_fact_type'] ?? 'ACADEMIC_CREDENTIAL'),
                'track' => $track,
                'completionStatus' => $completionStatus,
                'canonicalPayloadSha256' => $leafHash,
            ],
            'credentialStatus' => [
                'id' => $statusListUrl . '#' . $statusIndex,
                'type' => 'BitstringStatusListEntry',
                'statusPurpose' => 'revocation',
                'statusListIndex' => (string) $statusIndex,
                'statusListCredential' => $statusListUrl,
            ],
            'evidence' => [
                [
                    'type' => ['SmartThesisMerkleAnchorEvidenceV1'],
                    'merkle' => $merkle,
                    'blockchain' => $blockchain,
                    'zeroPiiNotice' => (string) ($portableProof['zero_pii_notice'] ?? ''),
                ],
            ],
        ];

        self::assertZeroPii($doc);

        return self::signEddsaJcs2022($doc, $verificationMethod, $validFrom, $canonicalizer, $signer);
    }

    /**
     * @param array<string, mixed> $documentWithoutProof
     * @return array<string, mixed>
     */
    public static function signEddsaJcs2022(
        array $documentWithoutProof,
        string $verificationMethod,
        string $createdUtc,
        CanonicalizerInterface $canonicalizer,
        CredentialSignerInterface $signer
    ): array {
        self::assertUtcTimestamp($createdUtc);
        if (trim($verificationMethod) === '') {
            throw new InvalidArgumentException('VERIFICATION_METHOD_REQUIRED');
        }
        unset($documentWithoutProof['proof']);

        $proofConfig = [
            '@context' => $documentWithoutProof['@context'] ?? [self::CONTEXT_V2],
            'type' => 'DataIntegrityProof',
            'cryptosuite' => self::CRYPTOSUITE,
            'created' => $createdUtc,
            'verificationMethod' => $verificationMethod,
            'proofPurpose' => 'assertionMethod',
        ];

        $hashData = hash('sha256', $canonicalizer->canonicalize($proofConfig), true)
            . hash('sha256', $canonicalizer->canonicalize($documentWithoutProof), true);

        $sigHex = $signer->sign($hashData);
        $sigBytes = hex2bin($sigHex);
        if ($sigBytes === false || strlen($sigBytes) !== 64) {
            throw new DomainException('INVALID_ED25519_SIGNATURE_LENGTH');
        }

        $signed = $documentWithoutProof;
        $signed['proof'] = [
            'type' => 'DataIntegrityProof',
            'cryptosuite' => self::CRYPTOSUITE,
            'created' => $createdUtc,
            'verificationMethod' => $verificationMethod,
            'proofPurpose' => 'assertionMethod',
            'proofValue' => 'z' . Base58Btc::encode($sigBytes),
        ];

        return $signed;
    }

    /**
     * @param array<string, mixed> $vc
     */
    public static function verifyEddsaJcs2022(
        array $vc,
        CanonicalizerInterface $canonicalizer,
        CredentialSignerInterface $verifier,
        string $publicKeyHex
    ): bool {
        $proof = $vc['proof'] ?? null;
        if (!is_array($proof)) {
            return false;
        }
        if (($proof['type'] ?? '') !== 'DataIntegrityProof'
            || ($proof['cryptosuite'] ?? '') !== self::CRYPTOSUITE
            || ($proof['proofPurpose'] ?? '') !== 'assertionMethod') {
            return false;
        }

        $created = $proof['created'] ?? null;
        $verificationMethod = $proof['verificationMethod'] ?? null;
        $proofValue = $proof['proofValue'] ?? null;
        if (!is_string($created) || $created === ''
            || !is_string($verificationMethod) || $verificationMethod === ''
            || !is_string($proofValue) || !str_starts_with($proofValue, 'z') || strlen($proofValue) < 2) {
            return false;
        }

        try {
            $sigBytes = Base58Btc::decode(substr($proofValue, 1));
        } catch (InvalidArgumentException) {
            return false;
        }
        if (strlen($sigBytes) !== 64) {
            return false;
        }

        $docWithoutProof = $vc;
        unset($docWithoutProof['proof']);

        $proofConfig = $proof;
        unset($proofConfig['proofValue']);
        $proofConfig['@context'] = $docWithoutProof['@context'] ?? [self::CONTEXT_V2];

        try {
            $hashData = hash('sha256', $canonicalizer->canonicalize($proofConfig), true)
                . hash('sha256', $canonicalizer->canonicalize($docWithoutProof), true);
        } catch (\Throwable) {
            return false;
        }

        return $verifier->verify($hashData, bin2hex($sigBytes), $publicKeyHex);
    }

    private static function assertUtcTimestamp(string $timestamp): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $timestamp);
        if ($parsed === false || $parsed->format('Y-m-d\TH:i:s\Z') !== $timestamp) {
            throw new InvalidArgumentException('INVALID_RFC3339_UTC_TIMESTAMP');
        }
    }
}
