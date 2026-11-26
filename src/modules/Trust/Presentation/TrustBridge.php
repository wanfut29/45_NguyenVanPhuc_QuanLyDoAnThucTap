<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Presentation;

use SmartThesis\Modules\Trust\Application\CredentialIssuanceService;
use SmartThesis\Modules\Trust\Application\CredentialVerificationService;
use SmartThesis\Modules\Trust\Application\MerkleBatchService;
use SmartThesis\Modules\Trust\Domain\Model\AcademicCredential;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Domain\Port\BlockchainAnchorPortInterface;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\EvmBlockchainAdapter;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\OpenSslCredentialSigner;

/**
 * TrustBridge — Presentation boundary bridge for the M9 Trust & Provenance subsystem.
 */
class TrustBridge
{
    private static ?CanonicalizerInterface $canonicalizer = null;
    private static ?CredentialSignerInterface $signer = null;
    private static ?BlockchainAnchorPortInterface $blockchain = null;
    /** @var array<string, array<string, mixed>> */
    private static array $verifyIssuedCache = [];

    public static function configure(
        ?CanonicalizerInterface $canonicalizer = null,
        ?CredentialSignerInterface $signer = null,
        ?BlockchainAnchorPortInterface $blockchain = null
    ): void {
        self::$canonicalizer = $canonicalizer;
        self::$signer = $signer;
        self::$blockchain = $blockchain;
        self::$verifyIssuedCache = [];
    }

    public static function clearVerificationCache(): void
    {
        self::$verifyIssuedCache = [];
    }

    public static function issueCredential(
        int $studentId,
        string $topicTitle,
        string $degreeLevel,
        string $faculty,
        float $finalGrade,
        string $defenseDate,
        string $councilDecision = 'APPROVED'
    ): AcademicCredential {
        self::initDefaults();
        $service = new CredentialIssuanceService(self::$canonicalizer, self::$signer);
        return $service->issueCredential(
            $studentId,
            $topicTitle,
            $degreeLevel,
            $faculty,
            $finalGrade,
            $defenseDate,
            $councilDecision
        );
    }

    public static function batchAndAnchor(array $credentials, int $batchId): array
    {
        self::initDefaults();
        $service = new MerkleBatchService(self::$canonicalizer, self::$blockchain);
        return $service->batchAndAnchor($credentials, $batchId);
    }

    public static function verifyCredential(
        AcademicCredential $credential,
        ?MerkleProof $merkleProof = null,
        ?string $expectedLeafHash = null
    ): array {
        self::initDefaults();
        $service = new CredentialVerificationService(self::$canonicalizer, self::$signer, self::$blockchain);
        return $service->verifyCredential($credential, $merkleProof, $expectedLeafHash);
    }

    private static function initDefaults(): void
    {
        if (self::$canonicalizer === null) {
            self::$canonicalizer = new Rfc8785Canonicalizer();
        }
        if (self::$signer === null) {
            $privKey = getenv('TRUST_SIGNER_PRIVATE_KEY');
            $pubKey = getenv('TRUST_SIGNER_PUBLIC_KEY');
            if (is_string($privKey) && is_string($pubKey) && strlen($privKey) === 128 && strlen($pubKey) === 64) {
                try {
                    self::$signer = new \SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner($privKey, $pubKey);
                } catch (\Throwable) {
                    self::$signer = new OpenSslCredentialSigner();
                }
            } else {
                self::$signer = new OpenSslCredentialSigner();
            }
        }
        if (self::$blockchain === null) {
            self::$blockchain = new EvmBlockchainAdapter('sepolia');
        }
    }

    /**
     * Returns configured reference keys in priority order when primary TRUST_CREDENTIAL_REFERENCE_KEY is valid (>=32 chars).
     *
     * @return string[]
     */
    private static function candidateReferenceKeys(): array
    {
        $primary = (string)(getenv('TRUST_CREDENTIAL_REFERENCE_KEY') ?: '');
        if (strlen($primary) < 32) {
            return [];
        }
        $candidates = [$primary];
        foreach ([
            (string)($_ENV['TRUST_CREDENTIAL_REFERENCE_KEY'] ?? ''),
            (string)(getenv('TRUST_PSEUDONYM_KEY') ?: ''),
            (string)($_ENV['TRUST_PSEUDONYM_KEY'] ?? ''),
        ] as $alt) {
            if (strlen($alt) >= 32 && !in_array($alt, $candidates, true)) {
                $candidates[] = $alt;
            }
        }
        return $candidates;
    }

    /** Call only after the presentation's existing owner/credential authorization. Read-only chain RPC. */
    public static function verifyIssuedCredential(string $credentialRef): array
    {
        $revocation = null;
        $cacheKey = null;
        try {
            $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
            $revRow = $db->fetchOne(
                "SELECT setting_value FROM system_settings WHERE setting_key = ?",
                ['cred_revoked_' . (int)$credentialRef]
            );
            if ($revRow && !empty($revRow['setting_value'])) {
                $decoded = json_decode((string)$revRow['setting_value'], true);
                if (is_array($decoded) && !empty($decoded['revoked_at'])) {
                    $revocation = $decoded;
                }
            }
            if (ctype_digit($credentialRef) && (int)$credentialRef > 0) {
                $fp = $db->fetchOne(
                    'SELECT ac.status, ac.snapshot_hash, r.status AS reg_status, r.grading_status, g.final_score
                     FROM academic_credentials ac
                     LEFT JOIN registrations r ON r.id = ac.registration_id
                     LEFT JOIN grades g ON g.registration_id = ac.registration_id
                     WHERE ac.id = ? LIMIT 1',
                    [(int)$credentialRef]
                );
                if ($fp) {
                    $cacheKey = $credentialRef . '|' . (string)(getenv('TRUST_ANCHOR_EVIDENCE_DIR') ?: '')
                        . '|' . (string)(getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX') ?: (getenv('TRUST_SIGNER_PUBLIC_KEY') ?: ''))
                        . '|' . ($revocation !== null ? 'REV' : 'OK')
                        . '|' . ($fp['status'] ?? '') . '|' . ($fp['snapshot_hash'] ?? '')
                        . '|' . ($fp['reg_status'] ?? '') . '|' . ($fp['grading_status'] ?? '')
                        . '|' . (string)($fp['final_score'] ?? '');
                    if (isset(self::$verifyIssuedCache[$cacheKey])) {
                        return self::$verifyIssuedCache[$cacheKey];
                    }
                }
            }
        } catch (\Throwable) {
            $revocation = null;
        }

        $cacheResult = static function (array $res) use ($cacheKey): array {
            if ($cacheKey !== null) {
                if (count(self::$verifyIssuedCache) > 256) {
                    self::$verifyIssuedCache = [];
                }
                self::$verifyIssuedCache[$cacheKey] = $res;
            }
            return $res;
        };

        $integrity = null;
        if (ctype_digit($credentialRef) && (int)$credentialRef > 0) {
            try {
                $integrity = \SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge::inspectIntegrity((int)$credentialRef);
            } catch (\Throwable) {
                $integrity = null;
            }
        }
        $isTampered = $revocation === null && is_array($integrity) && !empty($integrity['tampered']);

        $keys = self::candidateReferenceKeys();
        if (!getenv('TRUST_ANCHOR_EVIDENCE_DIR') || $keys === []) {
            if ($isTampered) {
                return $cacheResult([
                    'local' => 'DATA_TAMPERED',
                    'chain' => 'DATA_TAMPERED',
                    'tampered' => true,
                    'tamper_reasons' => $integrity['reasons'] ?? [],
                    'tamper_drifts' => $integrity['drifts'] ?? [],
                    'prior_anchor_evidence' => null,
                ]);
            }
            $base = ['local' => 'NOT_AVAILABLE', 'chain' => 'NOT_ANCHORED'];
            if ($revocation !== null) {
                $base['revoked'] = true;
                $base['revocation'] = $revocation;
            }
            return $cacheResult($base);
        }
        try {
            $db=\SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
            $repo=new \SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository(getenv('TRUST_ANCHOR_EVIDENCE_DIR'));
            $chain=new \SmartThesis\Modules\Trust\Infrastructure\Blockchain\SepoliaBlockchainAdapter($repo);
            $verifier=new \SmartThesis\Modules\Trust\Application\VerifyAcademicProof($chain,$repo);
            $merkle=new MerkleBatchService(new Rfc8785Canonicalizer());
            $last=['local'=>'NOT_AVAILABLE','chain'=>'NOT_ANCHORED'];
            foreach ($keys as $referenceKey) {
                $reader=new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlIssuedAcademicCredentialFactReader($db,$referenceKey);
                $last=(new \SmartThesis\Modules\Trust\Application\VerifyFinalizedFactProof($reader,$repo,$verifier,$merkle,$chain))->execute($credentialRef);
                if (($last['local'] ?? 'NOT_AVAILABLE') !== 'NOT_AVAILABLE') {
                    break;
                }
            }
            if ($isTampered) {
                $priorEvidence = (($last['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED' && is_array($last['evidence'] ?? null))
                    ? $last['evidence']
                    : null;
                return $cacheResult([
                    'local' => 'DATA_TAMPERED',
                    'chain' => 'DATA_TAMPERED',
                    'tampered' => true,
                    'tamper_reasons' => $integrity['reasons'] ?? [],
                    'tamper_drifts' => $integrity['drifts'] ?? [],
                    'prior_anchor_evidence' => $priorEvidence,
                ]);
            }
            if ($revocation !== null) {
                $last['revoked'] = true;
                $last['revocation'] = $revocation;
            }
            return $cacheResult($last);
        } catch (\Throwable) {
            if ($isTampered) {
                return $cacheResult([
                    'local' => 'DATA_TAMPERED',
                    'chain' => 'DATA_TAMPERED',
                    'tampered' => true,
                    'tamper_reasons' => $integrity['reasons'] ?? [],
                    'tamper_drifts' => $integrity['drifts'] ?? [],
                    'prior_anchor_evidence' => null,
                ]);
            }
            $err = ['local' => 'NOT_AVAILABLE', 'chain' => 'CHAIN_UNAVAILABLE'];
            if ($revocation !== null) {
                $err['revoked'] = true;
                $err['revocation'] = $revocation;
            }
            return $err;
        }
    }

    /**
     * Classifies blockchain verification status cleanly for student/public presentation.
     * Enforces strict evidence validation before exposing any tx_hash or verified badge.
     *
     * @return array{state:string,label:string,message:string,tx_hash:?string,evidence:?array<string,mixed>}
     */
    public static function classifyAnchorDisplayState(?array $trust, ?array $credential = null, ?array $revocation = null): array
    {
        $isRevoked = $revocation !== null
            || !empty($trust['revoked'])
            || (($credential['status'] ?? '') === 'REVOKED');
        if ($isRevoked) {
            return [
                'state'    => 'REVOKED',
                'label'    => 'Đã thu hồi (REVOKED)',
                'message'  => 'Chứng nhận đã bị thu hồi theo quyết định học vụ; mọi bằng chứng phát hành hoặc neo trước đó không còn hiệu lực.',
                'tx_hash'  => null,
                'evidence' => null,
            ];
        }

        $isTampered = !empty($trust['tampered'])
            || !empty($credential['tampered'])
            || (($trust['local'] ?? '') === 'DATA_TAMPERED')
            || (($trust['chain'] ?? '') === 'DATA_TAMPERED');
        if ($isTampered) {
            return [
                'state'    => 'DATA_TAMPERED',
                'label'    => 'Phát hiện chỉnh sửa dữ liệu',
                'message'  => 'Dữ liệu hồ sơ sinh viên không khớp với bản ghi đóng băng đã ký số Ed25519 hoặc neo chuỗi khối Sepolia. Xác thực tự động đã bị khóa.',
                'tx_hash'  => null,
                'evidence' => null,
            ];
        }

        if ($credential !== null && !in_array((string)($credential['status'] ?? ''), ['ISSUED', 'ACTIVE'], true)) {
            return [
                'state'    => 'NOT_ANCHORED',
                'label'    => 'Chưa phát hành',
                'message'  => 'Chứng nhận chưa được ký phát hành chính thức nên chưa thực hiện neo blockchain.',
                'tx_hash'  => null,
                'evidence' => null,
            ];
        }

        if ($trust === null) {
            return [
                'state'    => 'CHAIN_UNAVAILABLE',
                'label'    => 'Dịch vụ tạm gián đoạn',
                'message'  => 'Dịch vụ xác minh blockchain tạm thời không khả dụng.',
                'tx_hash'  => null,
                'evidence' => null,
            ];
        }

        $chain = (string)($trust['chain'] ?? 'CHAIN_UNAVAILABLE');
        $local = (string)($trust['local'] ?? 'NOT_AVAILABLE');

        if (in_array($local, ['INVALID_PROOF', 'FACT_HASH_MISMATCH'], true)
            || in_array($chain, ['CHAIN_MISMATCH', 'NOT_VERIFIED'], true)) {
            return [
                'state'    => 'CHAIN_MISMATCH',
                'label'    => 'Proof không khớp',
                'message'  => 'Bằng chứng Merkle hoặc giao dịch blockchain không khớp với chứng nhận.',
                'tx_hash'  => null,
                'evidence' => null,
            ];
        }

        if ($chain === 'CHAIN_UNAVAILABLE') {
            return [
                'state'    => 'CHAIN_UNAVAILABLE',
                'label'    => 'Dịch vụ tạm gián đoạn',
                'message'  => 'Dịch vụ xác minh blockchain tạm thời không khả dụng.',
                'tx_hash'  => null,
                'evidence' => null,
            ];
        }

        if ($chain === 'CHAIN_ANCHOR_VERIFIED') {
            $e = $trust['evidence'] ?? null;
            $validEvidence = $local === 'LOCAL_PROOF_VALID'
                && is_array($e)
                && ($e['status'] ?? '') === 'VERIFIED_ON_CHAIN'
                && ($e['chain_id'] ?? null) === 11155111
                && ($e['receipt_status'] ?? null) === 1
                && ($e['root_match'] ?? false) === true
                && preg_match('/^0x[a-fA-F0-9]{64}$/D', (string)($e['tx_hash'] ?? '')) === 1;

            if ($validEvidence) {
                return [
                    'state'    => 'CHAIN_ANCHOR_VERIFIED',
                    'label'    => 'Đã xác minh neo chuỗi',
                    'message'  => 'Bằng chứng Merkle Root của chứng nhận đã được xác thực bất biến trên Ethereum Sepolia.',
                    'tx_hash'  => (string)$e['tx_hash'],
                    'evidence' => $e,
                ];
            }

            return [
                'state'    => 'MISSING_EVIDENCE',
                'label'    => 'Thiếu bằng chứng',
                'message'  => 'Bản ghi neo thiếu bằng chứng giao dịch hợp lệ để xác minh trực tiếp.',
                'tx_hash'  => null,
                'evidence' => null,
            ];
        }

        if ($chain === 'NOT_AVAILABLE' || $chain === 'MISSING_EVIDENCE') {
            return [
                'state'    => 'MISSING_EVIDENCE',
                'label'    => 'Thiếu bằng chứng',
                'message'  => 'Chưa có tệp bằng chứng Merkle cho chứng nhận này.',
                'tx_hash'  => null,
                'evidence' => null,
            ];
        }

        return [
            'state'    => 'NOT_ANCHORED',
            'label'    => 'Chưa neo chuỗi',
            'message'  => 'Chứng nhận chưa được neo blockchain.',
            'tx_hash'  => null,
            'evidence' => null,
        ];
    }

    public static function verifyPublicCredential(string $token): array
    {
        try {
            $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
            $reader = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlPublicCredentialFactReader($db);
            $ref = $reader->resolve($token);
            if ($ref === null) {
                return ['local' => 'NOT_AVAILABLE', 'chain' => 'NOT_ANCHORED'];
            }
            $result = self::verifyIssuedCredential($ref);
            if (!empty($result['revoked'])) {
                $result['chain_before_revocation'] = $result['chain'] ?? 'NOT_ANCHORED';
                $result['chain'] = 'REVOKED_AUTHORITATIVE';
                unset($result['evidence']);
                return $result;
            }
            if (!empty($result['tampered'])) {
                $prior = is_array($result['prior_anchor_evidence'] ?? null) ? $result['prior_anchor_evidence'] : null;
                $public = [
                    'local' => 'DATA_TAMPERED',
                    'chain' => 'DATA_TAMPERED',
                    'tampered' => true,
                    'tamper_reasons' => $result['tamper_reasons'] ?? [],
                ];
                if ($prior !== null && !empty($prior['tx_hash'])) {
                    $public['prior_anchor_tx_hash'] = (string)$prior['tx_hash'];
                    $public['prior_anchor_root'] = (string)($prior['merkle_root'] ?? '');
                    $public['prior_anchor_block'] = (int)($prior['block_number'] ?? 0);
                }
                return $public;
            }
            return $result;
        } catch (\Throwable) {return ['local'=>'NOT_AVAILABLE','chain'=>'CHAIN_UNAVAILABLE'];}
    }

    /** Exports a Zero-PII self-contained Merkle inclusion proof bundle for an ACTIVE public token. */
    public static function exportPublicPortableProof(string $token): ?array
    {
        $keys = self::candidateReferenceKeys();
        if (!getenv('TRUST_ANCHOR_EVIDENCE_DIR') || $keys === []) {
            return null;
        }
        try {
            $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
            $tokenReader = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlPublicCredentialFactReader($db);
            $ref = $tokenReader->resolve($token);
            if ($ref === null) {
                return null;
            }
            $revRow = $db->fetchOne(
                "SELECT id FROM system_settings WHERE setting_key = ? LIMIT 1",
                ['cred_revoked_' . (int)$ref]
            );
            if ($revRow) {
                return null;
            }
            $integrity = \SmartThesis\Modules\Profile\Presentation\AcademicCredentialBridge::inspectIntegrity((int)$ref);
            if (!empty($integrity['tampered'])) {
                return null;
            }
            $repo = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository(getenv('TRUST_ANCHOR_EVIDENCE_DIR'));
            $chain = new \SmartThesis\Modules\Trust\Infrastructure\Blockchain\SepoliaBlockchainAdapter($repo);
            $verifier = new \SmartThesis\Modules\Trust\Application\VerifyAcademicProof($chain, $repo);
            $merkle = new MerkleBatchService(new Rfc8785Canonicalizer());
            foreach ($keys as $referenceKey) {
                $factReader = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlIssuedAcademicCredentialFactReader($db, $referenceKey);
                $bundle = (new \SmartThesis\Modules\Trust\Application\VerifyFinalizedFactProof($factReader, $repo, $verifier, $merkle, $chain))->exportBundle($ref);
                if ($bundle !== null) {
                    return $bundle;
                }
            }
            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function finalizeTrustIssuance(int $registrationId): array
    {
        // Institutional issuance never uses the process-local legacy/demo signer.
        $referenceKey = getenv('TRUST_CREDENTIAL_REFERENCE_KEY') ?: '';
        if (strlen($referenceKey) < 32) {
            return ['success' => false, 'status' => 'REFERENCE_KEY_UNAVAILABLE'];
        }
        
        [$secretKey, $publicKey] = self::configuredEd25519Keys();
        try {
            $signer = new \SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner(
                $secretKey,
                $publicKey
            );
        } catch (\Throwable) {
            return ['success' => false, 'status' => 'SIGNER_UNAVAILABLE'];
        }
        self::initDefaults();

        $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
        $factReader = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlFinalizedAcademicFactReader($db, $referenceKey);
        
        $issuerId = getenv('TRUST_ISSUER_ID') ?: 'urn:smart-thesis:issuer:ctut';
        $issueCredential = new \SmartThesis\Modules\Trust\Application\IssueCredential(
            $factReader,
            self::$canonicalizer,
            $signer,
            $issuerId
        );
        
        $verifyCredential = new \SmartThesis\Modules\Trust\Application\VerifyCredential(
            self::$canonicalizer,
            $signer,
            $issuerId
        );
        
        try {
            $tsaProvider = \SmartThesis\Modules\Trust\Infrastructure\Timestamp\FailoverRfc3161Provider::fromEnvironment();
        } catch (\Throwable) {
            $tsaProvider = new class implements \SmartThesis\Modules\Trust\Domain\Port\TrustedTimestampPortInterface {
                public function timestampSha256(string $messageImprintHex, string $targetVersion): \SmartThesis\Modules\Trust\Domain\Model\TimestampEvidence {
                    throw new \RuntimeException('TSA_UNAVAILABLE');
                }
                public function verifyResponseDer(string $rawResponseDer, string $expectedMessageImprintHex): bool {
                    return false;
                }
            };
        }
        
        $timestampCredential = new \SmartThesis\Modules\Trust\Application\TimestampCredential(
            $verifyCredential,
            self::$canonicalizer,
            $tsaProvider
        );
        
        $tsaRepo = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlTsaRecordRepository($db);
        
        $service = new \SmartThesis\Modules\Trust\Application\FinalizeTrustIssuanceService(
            $issueCredential,
            $timestampCredential,
            $tsaRepo,
            $verifyCredential
        );
        
        return $service->execute($registrationId);
    }

    /**
     * Exports a W3C DID Core 1.0 did:web Document using only the configured institutional Ed25519 public key.
     *
     * @return array<string, mixed>|null
     */
    public static function exportDidWebDocument(?string $domain = null): ?array
    {
        [, $publicHex] = self::configuredEd25519Keys();
        if (preg_match('/^[a-fA-F0-9]{64}$/D', $publicHex) !== 1) {
            return null;
        }

        try {
            $targetDomain = trim((string) ($domain ?: (getenv('TRUST_DID_WEB_DOMAIN') ?: 'smart-thesis.edu.vn')));
            $statusListUrl = trim((string) (getenv('TRUST_STATUS_LIST_URL') ?: ('https://' . $targetDomain . '/api/trust/status-list.php')));

            return \SmartThesis\Modules\Trust\Domain\Model\DidWebDocument::build(
                $targetDomain,
                $publicHex,
                'key-1',
                $statusListUrl
            );
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Exports a Zero-PII W3C Verifiable Credential 2.0 (eddsa-jcs-2022) wrapping a verified ACTIVE portable proof.
     *
     * @return array<string, mixed>|null
     */
    public static function exportPublicW3cVc2(string $token): ?array
    {
        $portable = self::exportPublicPortableProof($token);
        if ($portable === null) {
            return null;
        }

        [$secretHex, $publicHex] = self::configuredEd25519Keys();
        if ($secretHex === '' || $publicHex === '') {
            return null;
        }

        try {
            $signer = new \SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner(
                $secretHex,
                $publicHex
            );
            $domain = trim((string) (getenv('TRUST_DID_WEB_DOMAIN') ?: 'smart-thesis.edu.vn'));
            $issuerDid = \SmartThesis\Modules\Trust\Domain\Model\DidWebDocument::didFromDomain($domain);
            $issuerName = trim((string) (getenv('TRUST_ISSUER_NAME') ?: 'Trường Đại học Kỹ thuật - Công nghệ Cần Thơ (CTUT)'));
            $statusListUrl = trim((string) (getenv('TRUST_STATUS_LIST_URL') ?: ('https://' . $domain . '/api/trust/status-list.php')));

            return \SmartThesis\Modules\Trust\Domain\Model\W3cVerifiableCredentialV2::fromPortableProof(
                $portable,
                $issuerDid,
                $issuerName,
                $issuerDid . '#key-1',
                $statusListUrl,
                $token,
                new Rfc8785Canonicalizer(),
                $signer
            );
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Exports a Zero-PII W3C Bitstring Status List v1.0 credential derived from academic_credentials.status.
     *
     * @return array<string, mixed>|null
     */
    public static function exportPublicBitstringStatusList(): ?array
    {
        try {
            $domain = trim((string) (getenv('TRUST_DID_WEB_DOMAIN') ?: 'smart-thesis.edu.vn'));
            $issuerDid = \SmartThesis\Modules\Trust\Domain\Model\DidWebDocument::didFromDomain($domain);
            $statusListUrl = trim((string) (getenv('TRUST_STATUS_LIST_URL') ?: ('https://' . $domain . '/api/trust/status-list.php')));

            $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
            $rows = $db->fetchAll('SELECT id, verification_id, status FROM academic_credentials WHERE issued_at IS NOT NULL AND verification_id IS NOT NULL');
            $revRows = $db->fetchAll("SELECT setting_key FROM system_settings WHERE setting_key LIKE 'cred_revoked_%'");
            $revokedIds = [];
            foreach ($revRows as $rr) {
                $idPart = (int)substr((string)($rr['setting_key'] ?? ''), strlen('cred_revoked_'));
                if ($idPart > 0) {
                    $revokedIds[$idPart] = true;
                }
            }

            $revokedIndices = [];
            foreach ($rows as $row) {
                $credId = (int)($row['id'] ?? 0);
                $token = (string) ($row['verification_id'] ?? '');
                $status = (string) ($row['status'] ?? '');
                if (preg_match('/^[a-f0-9]{64}$/D', $token) !== 1) {
                    continue;
                }
                if (isset($revokedIds[$credId]) || !in_array($status, ['ACTIVE', 'ISSUED'], true)) {
                    $revokedIndices[] = \SmartThesis\Modules\Trust\Domain\Model\BitstringStatusList::indexForOpaqueRef($token);
                }
            }

            $encoded = \SmartThesis\Modules\Trust\Domain\Model\BitstringStatusList::encodeRevokedIndices($revokedIndices);
            $cred = \SmartThesis\Modules\Trust\Domain\Model\BitstringStatusList::buildCredential(
                $statusListUrl,
                $issuerDid,
                $encoded,
                gmdate('Y-m-d\TH:i:s\Z')
            );

            [$secretHex, $publicHex] = self::configuredEd25519Keys();
            if (strlen($secretHex) === 128 && strlen($publicHex) === 64) {
                $signer = new \SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner(
                    $secretHex,
                    $publicHex
                );
                $cred = \SmartThesis\Modules\Trust\Domain\Model\W3cVerifiableCredentialV2::signEddsaJcs2022(
                    $cred,
                    $issuerDid . '#key-1',
                    $cred['validFrom'],
                    new Rfc8785Canonicalizer(),
                    $signer
                );
            }

            return $cred;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{0:string,1:string} */
    private static function configuredEd25519Keys(): array
    {
        $secret = trim((string) (getenv('TRUST_SIGNER_PRIVATE_KEY')
            ?: (getenv('TRUST_CREDENTIAL_SIGNING_SECRET_HEX')
            ?: (getenv('TRUST_ED25519_SECRET_KEY_HEX') ?: ''))));
        $public = trim((string) (getenv('TRUST_SIGNER_PUBLIC_KEY')
            ?: (getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX')
            ?: (getenv('TRUST_ED25519_PUBLIC_KEY_HEX') ?: ''))));

        return [$secret, $public];
    }

    /**
     * Issues (or reuses) a post-fact RFC 3161 TSA timestamp for a course project registration.
     *
     * @return array<string, mixed>
     */
    public static function timestampCourseProjectArtifact(int $registrationId): array
    {
        if ($registrationId <= 0) {
            return ['success' => false, 'status' => 'INVALID_REGISTRATION'];
        }

        try {
            $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
            $row = $db->fetchOne(
                "SELECT r.id, r.status, r.grading_status, r.approved_at, r.section_id, r.group_id,
                        COALESCE(cs.round_id, r.round_id) AS effective_round_id,
                        t.type AS topic_type,
                        cs.section_code,
                        c.course_code,
                        g.final_score
                 FROM registrations r
                 JOIN topics t ON t.id = r.topic_id
                 LEFT JOIN course_sections cs ON cs.id = r.section_id
                 LEFT JOIN courses c ON c.id = cs.course_id
                 LEFT JOIN grades g ON g.registration_id = r.id
                 WHERE r.id = ?
                 LIMIT 1",
                [$registrationId]
            );
            if (!$row || empty($row['section_id']) || ($row['topic_type'] ?? '') !== 'course_project') {
                return ['success' => false, 'status' => 'NOT_COURSE_PROJECT'];
            }

            $sub = $db->fetchOne(
                "SELECT copyright_hash, file_path
                 FROM submissions
                 WHERE registration_id = ?
                 ORDER BY id DESC
                 LIMIT 1",
                [$registrationId]
            );
            if (!$sub && !empty($row['group_id'])) {
                $sub = $db->fetchOne(
                    "SELECT s.copyright_hash, s.file_path
                     FROM submissions s
                     JOIN registrations r2 ON r2.id = s.registration_id
                     WHERE r2.group_id = ?
                     ORDER BY s.id DESC
                     LIMIT 1",
                    [(int) $row['group_id']]
                );
            }
            $artifactSha256 = null;
            if ($sub) {
                $cHash = strtolower(trim((string) ($sub['copyright_hash'] ?? '')));
                if (preg_match('/^[a-f0-9]{64}$/', $cHash) === 1) {
                    $artifactSha256 = $cHash;
                } elseif (!empty($sub['file_path'])) {
                    $rawPath = (string) $sub['file_path'];
                    $candidates = [
                        $rawPath,
                        dirname(__DIR__, 3) . '/' . ltrim($rawPath, '/'),
                        (getenv('STORAGE_LOCAL_PATH') ?: '/twin-storage') . '/' . ltrim($rawPath, '/'),
                    ];
                    foreach ($candidates as $cand) {
                        if (is_file($cand) && is_readable($cand)) {
                            $computed = hash_file('sha256', $cand);
                            if (is_string($computed) && preg_match('/^[a-f0-9]{64}$/', $computed) === 1) {
                                $artifactSha256 = $computed;
                                break;
                            }
                        }
                    }
                }
            }

            $metadata = [
                'course_code' => (string) ($row['course_code'] ?? ''),
                'section_code' => (string) ($row['section_code'] ?? ''),
                'round_id' => $row['effective_round_id'] !== null ? (int) $row['effective_round_id'] : null,
                'group_id' => $row['group_id'] !== null ? (int) $row['group_id'] : null,
                'final_score' => $row['final_score'] !== null ? number_format((float) $row['final_score'], 2, '.', '') : null,
                'grading_status' => (string) ($row['grading_status'] ?? 'pending'),
                'completed_at' => ($row['status'] ?? '') === 'completed' ? ($row['approved_at'] ?? null) : null,
            ];

            $useCase = new \SmartThesis\Modules\Trust\Application\TimestampCourseProjectArtifact(
                new Rfc8785Canonicalizer(),
                \SmartThesis\Modules\Trust\Infrastructure\Timestamp\FailoverRfc3161Provider::fromEnvironment(),
                new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlTsaRecordRepository($db)
            );

            return $useCase->execute($registrationId, $metadata, $artifactSha256);
        } catch (\Throwable) {
            return ['success' => false, 'status' => 'TSA_UNAVAILABLE'];
        }
    }

    /**
     * Verifies the persisted RFC 3161 timestamp record for a course project registration.
     *
     * @return array{valid:bool,status:string,imprint_sha256:?string,target:?array<string,mixed>,timestamp_at:?string}
     */
    public static function verifyCourseProjectTimestamp(int $registrationId): array
    {
        if ($registrationId <= 0) {
            return ['valid' => false, 'status' => 'INVALID_REGISTRATION', 'imprint_sha256' => null, 'target' => null, 'timestamp_at' => null];
        }

        try {
            $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
            $tsaRepo = new \SmartThesis\Modules\Trust\Infrastructure\Persistence\SqlTsaRecordRepository($db);
            $row = $tsaRepo->findRecordForRegistration($registrationId);
            if ($row === null) {
                return ['valid' => false, 'status' => 'NOT_TIMESTAMPED', 'imprint_sha256' => null, 'target' => null, 'timestamp_at' => null];
            }

            $decoded = json_decode((string) ($row['timestamp_token'] ?? ''), true);
            if (!is_array($decoded)
                || ($decoded['schema'] ?? '') !== \SmartThesis\Modules\Trust\Application\TimestampCourseProjectArtifact::TARGET_VERSION
                || ($decoded['status'] ?? '') !== 'VERIFIED'
                || !is_array($decoded['target'] ?? null)
                || !is_array($decoded['evidence'] ?? null)) {
                return ['valid' => false, 'status' => 'INVALID_TSA_ENVELOPE', 'imprint_sha256' => null, 'target' => null, 'timestamp_at' => null];
            }

            $target = $decoded['target'];
            $evidence = $decoded['evidence'];
            $canonical = (new Rfc8785Canonicalizer())->canonicalize($target);
            $computedImprint = hash('sha256', $canonical);
            $storedHash = strtolower((string) ($row['file_hash'] ?? ''));
            $evidenceImprint = strtolower((string) ($evidence['message_imprint'] ?? ''));
            $timestampAt = isset($evidence['gen_time']) && is_string($evidence['gen_time']) ? $evidence['gen_time'] : null;

            if (!hash_equals($computedImprint, $storedHash) || !hash_equals($computedImprint, $evidenceImprint)) {
                return ['valid' => false, 'status' => 'IMPRINT_MISMATCH', 'imprint_sha256' => $computedImprint, 'target' => $target, 'timestamp_at' => $timestampAt];
            }

            $respTokenSha = (string) ($evidence['response_token_sha256'] ?? '');
            $proofSecret = \SmartThesis\Modules\Trust\Application\TimestampCourseProjectArtifact::resolveProofSecret();
            $expectedProofSig = hash_hmac('sha256', $computedImprint . '|' . $respTokenSha, $proofSecret);
            if (!hash_equals($expectedProofSig, (string) ($row['proof_signature'] ?? ''))) {
                return ['valid' => false, 'status' => 'PROOF_SIGNATURE_MISMATCH', 'imprint_sha256' => $computedImprint, 'target' => $target, 'timestamp_at' => $timestampAt];
            }

            $rawDer = base64_decode((string) ($evidence['raw_response_base64'] ?? ''), true);
            if ($rawDer === false || $rawDer === '' || strlen($rawDer) > 32_768) {
                return ['valid' => false, 'status' => 'INVALID_TSA_TOKEN', 'imprint_sha256' => $computedImprint, 'target' => $target, 'timestamp_at' => $timestampAt];
            }
            if ($respTokenSha !== '' && !hash_equals(hash('sha256', $rawDer), $respTokenSha)) {
                return ['valid' => false, 'status' => 'TOKEN_HASH_MISMATCH', 'imprint_sha256' => $computedImprint, 'target' => $target, 'timestamp_at' => $timestampAt];
            }

            $provider = \SmartThesis\Modules\Trust\Infrastructure\Timestamp\FailoverRfc3161Provider::fromEnvironment();
            if (!$provider->verifyResponseDer($rawDer, $computedImprint)) {
                return ['valid' => false, 'status' => 'TSA_SIGNATURE_INVALID', 'imprint_sha256' => $computedImprint, 'target' => $target, 'timestamp_at' => $timestampAt];
            }

            return [
                'valid' => true,
                'status' => 'VERIFIED',
                'imprint_sha256' => $computedImprint,
                'target' => $target,
                'timestamp_at' => $timestampAt,
            ];
        } catch (\Throwable) {
            return ['valid' => false, 'status' => 'TSA_UNAVAILABLE', 'imprint_sha256' => null, 'target' => null, 'timestamp_at' => null];
        }
    }
}
