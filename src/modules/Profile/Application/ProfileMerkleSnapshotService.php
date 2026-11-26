<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Profile\Application;

use Closure;
use DomainException;
use InvalidArgumentException;
use RuntimeException;
use SmartThesis\Modules\Profile\Application\ReadModel\ElectronicAcademicProfile;
use SmartThesis\Modules\Profile\Domain\ProfileMerkleRuntimePortInterface;
use SmartThesis\Modules\Trust\Application\VerifyAcademicProof;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Domain\Model\MerkleTree;
use SmartThesis\Modules\Trust\Domain\Port\AnchorEvidenceRepositoryInterface;
use SmartThesis\Modules\Trust\Domain\Port\CanonicalizerInterface;
use SmartThesis\Modules\Trust\Domain\Port\ChainEvidencePortInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignatureVerifierInterface;
use SmartThesis\Modules\Trust\Domain\Port\CredentialSignerInterface;
use SmartThesis\Shared\Infrastructure\Trust\ProfileMerkleRuntimeFactory;
use Throwable;

/**
 * Post-fact 4-leaf sectioned Merkle snapshot builder & live verifier (EP-MERKLE-SNAPSHOT-V1).
 *
 * Strictly excludes SELF_DECLARED skills, AI_SUGGESTED items, and SUPERVISOR projections.
 * Never writes Academic Core tables or stores private keys / PII in batch commitments.
 */
final class ProfileMerkleSnapshotService
{
    public const SNAPSHOT_SCHEMA = 'EP-MERKLE-SNAPSHOT-V1';
    public const LEAF_SCHEMA = 'EP-LEAF-V1';
    public const COMMITMENT_SCHEMA = 'EP-MERKLE-COMMITMENT-V1';
    public const WORKLOAD = 'PROFILE_MERKLE_SNAPSHOT_V1';
    public const SIGNATURE_DOMAIN_PREFIX = "smart-thesis-profile-merkle-snapshot/v1\n";

    /** @var string[] */
    public const SECTIONS = [
        'academic_summary',
        'course_projects_lineage',
        'capstone_record',
        'integrity_manifest',
    ];

    /** @var array<string, string> */
    public const SECTION_LABELS_VI = [
        'academic_summary' => 'Tổng kết học vụ',
        'course_projects_lineage' => 'Chuỗi Đồ án HP',
        'capstone_record' => 'Công trình tốt nghiệp',
        'integrity_manifest' => 'Bảo chứng TSA & Bản quyền',
    ];

    /** @var array<string, array<string, mixed>> */
    private static array $verifyCache = [];

    private readonly CanonicalizerInterface $canonicalizer;
    private readonly ProfileMerkleRuntimePortInterface $runtime;

    public function __construct(
        private readonly ?string $evidenceDir = null,
        private readonly ?string $referenceKey = null,
        ?CanonicalizerInterface $canonicalizer = null,
        private readonly ?ChainEvidencePortInterface $chain = null,
        private readonly ?Closure $credentialResolver = null,
        private readonly ?CredentialSignerInterface $signer = null,
        private readonly ?CredentialSignatureVerifierInterface $verifier = null,
        ?ProfileMerkleRuntimePortInterface $runtime = null,
    ) {
        $this->runtime = $runtime ?? ProfileMerkleRuntimeFactory::createDefault();
        $this->canonicalizer = $canonicalizer ?? $this->runtime->createCanonicalizer();
    }

    public static function clearCache(): void
    {
        self::$verifyCache = [];
        ProfileMerkleRuntimeFactory::clearCache();
    }

    public function snapshotExists(int $studentId): bool
    {
        if ($studentId <= 0) {
            return false;
        }
        $dir = $this->resolveEvidenceDir();
        if ($dir === '') {
            return false;
        }

        return is_file($dir . '/profile-snapshot-' . $studentId . '.json');
    }

    public function attachToProfile(ElectronicAcademicProfile $profile, ?array $credentials = null): ElectronicAcademicProfile
    {
        if (!$this->snapshotExists($profile->studentId())) {
            return $profile;
        }

        $sections = $profile->sections();
        $sections['profile_merkle_trust'] = $this->verifyForProfile($profile, $credentials);

        return new ElectronicAcademicProfile(
            $profile->studentId(),
            $profile->projection(),
            $sections,
            $profile->metadata()
        );
    }

    /**
     * Checks graduation and active non-revoked, non-tampered credential eligibility.
     *
     * @return array<string, mixed>
     */
    public function isEligibleForSnapshot(ElectronicAcademicProfile $profile, ?array $credentials = null): array
    {
        if ($profile->projection() === ProfileProjectionPolicy::SUPERVISOR) {
            return ['eligible' => false, 'status' => 'NOT_AVAILABLE', 'reason' => 'SUPERVISOR_REDACTED'];
        }

        $sections = $profile->sections();
        $thesisFinal = $sections['thesis']['final_result'] ?? null;
        $internFinal = $sections['internship']['final_result'] ?? null;
        $hasFinalScore = ($thesisFinal !== null && (!is_array($thesisFinal) || ($thesisFinal['final_score'] ?? null) !== null))
            || ($internFinal !== null && (!is_array($internFinal) || ($internFinal['final_score'] ?? null) !== null));

        if (!$hasFinalScore) {
            return ['eligible' => false, 'status' => 'NOT_AVAILABLE', 'reason' => 'CAPSTONE_NOT_FINALIZED'];
        }

        $cred = $this->resolveGraduationCredential($profile->studentId(), $credentials);
        if ($cred === null) {
            return ['eligible' => false, 'status' => 'NOT_AVAILABLE', 'reason' => 'CREDENTIAL_NOT_FOUND'];
        }

        if (!empty($cred['revoked']) || ($cred['status'] ?? '') === 'REVOKED') {
            return ['eligible' => false, 'status' => 'REVOKED', 'reason' => 'CREDENTIAL_REVOKED'];
        }

        if (!in_array((string)($cred['status'] ?? ''), ['ISSUED', 'ACTIVE'], true)) {
            return ['eligible' => false, 'status' => 'NOT_AVAILABLE', 'reason' => 'CREDENTIAL_NOT_ISSUED'];
        }

        if (!empty($cred['tampered'])) {
            return ['eligible' => false, 'status' => 'DATA_TAMPERED', 'reason' => 'CREDENTIAL_TAMPERED'];
        }

        $credId = (int)($cred['id'] ?? 0);
        $snapHash = (string)($cred['snapshot_hash'] ?? '');
        if ($credId <= 0 || preg_match('/^[a-f0-9]{64}$/D', $snapHash) !== 1) {
            return ['eligible' => false, 'status' => 'NOT_AVAILABLE', 'reason' => 'CREDENTIAL_SNAPSHOT_INVALID'];
        }

        return ['eligible' => true, 'status' => 'ELIGIBLE', 'credential' => $cred];
    }

    /**
     * Builds the deterministic 4-leaf sectioned Merkle tree for an eligible profile.
     *
     * @param array<string, mixed> $activeCred
     * @param array<string, string> $salts
     * @return array{
     *     leaves: array<int, array<string, mixed>>,
     *     section_hashes: array<string, string>,
     *     section_proofs: array<string, array<string, mixed>>,
     *     profile_merkle_root: string,
     *     tree: MerkleTree
     * }
     */
    public function buildProfileMerkleTree(array $sections, array $activeCred, array $salts): array
    {
        foreach (self::SECTIONS as $sectionName) {
            $salt = $salts[$sectionName] ?? '';
            if (!is_string($salt) || preg_match('/^[a-f0-9]{64}$/D', $salt) !== 1) {
                throw new InvalidArgumentException("Invalid 64-hex salt for section {$sectionName}");
            }
        }

        $gpa = $sections['academic_summary']['gpa'] ?? null;
        $creditsAcc = $sections['academic_summary']['credits_accumulated'] ?? null;
        $creditsReq = $sections['academic_summary']['total_credits_required'] ?? null;
        $leaf0 = [
            'schema' => self::LEAF_SCHEMA,
            'section' => 'academic_summary',
            'salt' => $salts['academic_summary'],
            'graduation_path' => (string)($sections['graduation_path']['value'] ?? 'UNKNOWN'),
            'gpa' => ($gpa !== null && $gpa !== '') ? number_format((float)$gpa, 2, '.', '') : null,
            'credits_accumulated' => ($creditsAcc !== null && $creditsAcc !== '') ? (int)$creditsAcc : null,
            'total_credits_required' => ($creditsReq !== null && $creditsReq !== '') ? (int)$creditsReq : null,
        ];

        $rawItems = is_array($sections['academic_projects']['items'] ?? null)
            ? array_values(array_filter($sections['academic_projects']['items'], 'is_array'))
            : [];
        usort($rawItems, static function (array $a, array $b): int {
            $cmp = strcmp((string)($a['course_code'] ?? ''), (string)($b['course_code'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmp = strcmp((string)($a['section_code'] ?? ''), (string)($b['section_code'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }

            return (int)($a['registration_id'] ?? 0) <=> (int)($b['registration_id'] ?? 0);
        });
        $normalizedItems = array_map(static function (array $item): array {
            $score = $item['final_score'] ?? null;

            return [
                'course_code' => (string)($item['course_code'] ?? ''),
                'section_code' => (string)($item['section_code'] ?? ''),
                'credits' => (int)($item['credits'] ?? 0),
                'final_score' => ($score !== null && $score !== '') ? number_format((float)$score, 2, '.', '') : null,
                'tsa_record_count' => (int)($item['tsa_record_count'] ?? 0),
            ];
        }, $rawItems);
        $leaf1 = [
            'schema' => self::LEAF_SCHEMA,
            'section' => 'course_projects_lineage',
            'salt' => $salts['course_projects_lineage'],
            'items' => $normalizedItems,
        ];

        $path = (string)($sections['graduation_path']['value'] ?? 'UNKNOWN');
        $cap = ($path === 'INTERNSHIP')
            ? (is_array($sections['internship'] ?? null) ? $sections['internship'] : [])
            : (is_array($sections['thesis'] ?? null) ? $sections['thesis'] : []);
        $capScore = $cap['final_result']['final_score'] ?? null;
        $leaf2 = [
            'schema' => self::LEAF_SCHEMA,
            'section' => 'capstone_record',
            'salt' => $salts['capstone_record'],
            'path' => $path,
            'topic_title' => (string)($cap['topic_title'] ?? ''),
            'grading_status' => (string)($cap['grading_status'] ?? ''),
            'final_score' => ($capScore !== null && $capScore !== '') ? number_format((float)$capScore, 2, '.', '') : null,
            'credential_id' => (int)($activeCred['id'] ?? 0),
            'credential_snapshot_hash' => (string)($activeCred['snapshot_hash'] ?? ''),
        ];

        $tsaCount = (int)($sections['integrity_evidence']['tsa']['record_count'] ?? 0);
        $copyCount = (int)($sections['integrity_evidence']['copyright_record_count']
            ?? ($sections['integrity_evidence']['copyright']['record_count'] ?? 0));
        $leaf3 = [
            'schema' => self::LEAF_SCHEMA,
            'section' => 'integrity_manifest',
            'salt' => $salts['integrity_manifest'],
            'tsa_record_count' => $tsaCount,
            'copyright_record_count' => $copyCount,
            'credential_status' => (string)($activeCred['status'] ?? ''),
        ];

        $leaves = [$leaf0, $leaf1, $leaf2, $leaf3];
        $leafHashes = [];
        $sectionHashes = [];
        foreach (self::SECTIONS as $idx => $sectionName) {
            $hash = hash('sha256', $this->canonicalizer->canonicalize($leaves[$idx]));
            $leafHashes[] = $hash;
            $sectionHashes[$sectionName] = $hash;
        }

        $tree = new MerkleTree($leafHashes);
        $sectionProofs = [];
        foreach (self::SECTIONS as $idx => $sectionName) {
            $sectionProofs[$sectionName] = $tree->getProof($idx)->toArray();
        }

        return [
            'leaves' => $leaves,
            'section_hashes' => $sectionHashes,
            'section_proofs' => $sectionProofs,
            'profile_merkle_root' => $tree->getRoot(),
            'tree' => $tree,
        ];
    }

    /**
     * Prepares Zero-PII batch commitment + per-student private snapshot files for Sepolia anchoring.
     *
     * @param ElectronicAcademicProfile[] $profiles
     * @param array<int, array<int, array<string, mixed>>> $credentialsByStudent
     * @param array<int, array<string, string>>|null $saltsByStudent
     * @return array<string, mixed>
     */
    public function prepareBatch(
        array $profiles,
        int $batchId,
        array $credentialsByStudent = [],
        ?array $saltsByStudent = null,
        ?string $issuedAt = null
    ): array {
        if ($batchId <= 0) {
            throw new InvalidArgumentException('INVALID_BATCH_ID');
        }
        if ($profiles === []) {
            throw new InvalidArgumentException('EMPTY_PROFILE_BATCH');
        }

        $dir = $this->resolveEvidenceDir();
        if ($dir === '') {
            throw new RuntimeException('TRUST_ANCHOR_EVIDENCE_DIR_REQUIRED');
        }
        $repo = $this->runtime->createEvidenceRepository($dir);

        $refKeys = $this->resolveReferenceKeys();
        if ($refKeys === []) {
            throw new RuntimeException('TRUST_CREDENTIAL_REFERENCE_KEY_REQUIRED');
        }
        $referenceKey = $refKeys[0];

        $signer = $this->resolveSigner();
        $issuedAtStamp = $issuedAt ?? gmdate('Y-m-d\TH:i:s\Z');

        $preparedStudents = [];
        $commitmentsByFactRef = [];
        $seenStudents = [];

        foreach ($profiles as $profile) {
            if (!$profile instanceof ElectronicAcademicProfile) {
                throw new InvalidArgumentException('INVALID_PROFILE_INSTANCE');
            }
            $studentId = $profile->studentId();
            if (isset($seenStudents[$studentId])) {
                throw new InvalidArgumentException('DUPLICATE_STUDENT_IN_BATCH');
            }
            $seenStudents[$studentId] = true;

            $credOverride = $credentialsByStudent[$studentId] ?? null;
            $eligibility = $this->isEligibleForSnapshot($profile, $credOverride);
            if (!($eligibility['eligible'] ?? false)) {
                throw new DomainException('SNAPSHOT_INELIGIBLE_' . ($eligibility['reason'] ?? 'UNKNOWN'));
            }
            $activeCred = $eligibility['credential'];
            $credId = (int)$activeCred['id'];

            $salts = $saltsByStudent[$studentId] ?? [
                'academic_summary' => bin2hex(random_bytes(32)),
                'course_projects_lineage' => bin2hex(random_bytes(32)),
                'capstone_record' => bin2hex(random_bytes(32)),
                'integrity_manifest' => bin2hex(random_bytes(32)),
            ];

            $built = $this->buildProfileMerkleTree($profile->sections(), $activeCred, $salts);
            $profileRoot = $built['profile_merkle_root'];

            $factRef = $this->buildFactRef($studentId, $credId, $referenceKey);
            $subjectRef = $this->buildSubjectRef($studentId, $referenceKey);

            $commitmentPayload = [
                'schema' => self::COMMITMENT_SCHEMA,
                'academic_fact_ref' => $factRef,
                'subject_ref' => $subjectRef,
                'profile_merkle_root' => $profileRoot,
                'section_count' => 4,
                'issued_at' => $issuedAtStamp,
            ];
            $commitmentCanonical = $this->canonicalizer->canonicalize($commitmentPayload);
            $sigHex = $signer->sign(self::SIGNATURE_DOMAIN_PREFIX . $commitmentCanonical);
            if ($signer instanceof CredentialSignatureVerifierInterface) {
                if (!$signer->verifySignature(
                    self::SIGNATURE_DOMAIN_PREFIX . $commitmentCanonical,
                    $sigHex,
                    $signer->getAlgorithm(),
                    $signer->getVerificationKeyId()
                )) {
                    throw new RuntimeException('SNAPSHOT_SIGNATURE_SELF_CHECK_FAILED');
                }
                $keyId = $signer->getVerificationKeyId();
            } else {
                $keyId = 'ed25519-sha256:configured';
            }

            $snapshotData = [
                'schema' => self::SNAPSHOT_SCHEMA,
                'student_id' => $studentId,
                'batch_id' => $batchId,
                'academic_fact_ref' => $factRef,
                'subject_ref' => $subjectRef,
                'credential_id' => $credId,
                'credential_snapshot_hash' => (string)$activeCred['snapshot_hash'],
                'issued_at' => $issuedAtStamp,
                'section_salts' => $salts,
                'section_hashes' => $built['section_hashes'],
                'section_proofs' => $built['section_proofs'],
                'profile_merkle_root' => $profileRoot,
                'commitment_canonical' => $commitmentCanonical,
                'signature' => [
                    'algorithm' => $signer->getAlgorithm(),
                    'key_id' => $keyId,
                    'signature' => $sigHex,
                ],
            ];

            $commitmentsByFactRef[$factRef] = $commitmentCanonical;
            $preparedStudents[$studentId] = [
                'student_id' => $studentId,
                'fact_ref' => $factRef,
                'subject_ref' => $subjectRef,
                'profile_merkle_root' => $profileRoot,
                'snapshot_data' => $snapshotData,
            ];
        }

        ksort($commitmentsByFactRef, SORT_STRING);
        $canonicalPayloads = array_values($commitmentsByFactRef);
        $batchLeafHashes = array_map(static fn(string $bytes): string => hash('sha256', $bytes), $canonicalPayloads);
        $batchTree = new MerkleTree($batchLeafHashes);
        $batchRoot = $batchTree->getRoot();

        $batchProofs = [];
        $proofByFactRef = [];
        foreach (array_keys($commitmentsByFactRef) as $idx => $factRef) {
            $proofArr = $batchTree->getProof($idx)->toArray();
            $batchProofs[] = $proofArr;
            $proofByFactRef[$factRef] = $proofArr;
        }

        $repo->withLock(function () use ($repo, $dir, $batchId, $batchRoot, $canonicalPayloads, $batchProofs, &$preparedStudents): void {
            $existing = $repo->loadBatch($batchId);
            if ($existing && ($existing['root'] !== $batchRoot || ($existing['record_count'] ?? null) !== count($canonicalPayloads))) {
                throw new RuntimeException('ANCHOR_CONFLICT');
            }
            $repo->saveBatch($batchId, [
                'batch_id' => $batchId,
                'workload' => self::WORKLOAD,
                'finalized_gate' => true,
                'status' => $existing['status'] ?? 'READY_TO_ANCHOR',
                'root' => $batchRoot,
                'record_count' => count($canonicalPayloads),
                'canonical_payloads' => $canonicalPayloads,
                'proofs' => $batchProofs,
            ]);

            foreach ($preparedStudents as &$entry) {
                $entry['snapshot_data']['batch_merkle_root'] = $batchRoot;
                $this->writePrivateJson(
                    $dir . '/profile-snapshot-' . $entry['student_id'] . '.json',
                    $entry['snapshot_data']
                );
            }
            unset($entry);
        });

        self::clearCache();

        return [
            'status' => 'READY_TO_ANCHOR',
            'workload' => self::WORKLOAD,
            'batch_id' => $batchId,
            'root' => $batchRoot,
            'record_count' => count($canonicalPayloads),
            'students' => array_values(array_map(static fn(array $entry): array => [
                'student_id' => $entry['student_id'],
                'academic_fact_ref' => $entry['fact_ref'],
                'subject_ref' => $entry['subject_ref'],
                'profile_merkle_root' => $entry['profile_merkle_root'],
                'batch_leaf_index' => $proofByFactRef[$entry['fact_ref']]['leaf_index'],
            ], $preparedStudents)),
        ];
    }

    /**
     * Recomputes all 4 section leaves live from current DB/ReadModel sections and verifies
     * Ed25519 signature, outer batch commitment, and live Sepolia anchor proof.
     *
     * @return array<string, mixed>
     */
    public function verifyForProfile(ElectronicAcademicProfile $profile, ?array $credentials = null): array
    {
        if ($profile->projection() === ProfileProjectionPolicy::SUPERVISOR) {
            return ['status' => 'NOT_AVAILABLE', 'reason' => 'SUPERVISOR_REDACTED'];
        }

        $studentId = $profile->studentId();
        $dir = $this->resolveEvidenceDir();
        if ($dir === '') {
            return ['status' => 'NOT_AVAILABLE', 'reason' => 'TRUST_EVIDENCE_UNCONFIGURED'];
        }

        $snapshotPath = $dir . '/profile-snapshot-' . $studentId . '.json';
        if (!is_file($snapshotPath) || !is_readable($snapshotPath)) {
            return ['status' => 'NOT_AVAILABLE', 'reason' => 'SNAPSHOT_NOT_FOUND'];
        }

        $sections = $profile->sections();
        $sectionsForCache = $sections;
        unset($sectionsForCache['profile_merkle_trust'], $sectionsForCache['skills_evidence'], $sectionsForCache['ai_evidence']);
        $pubHint = (string)(getenv('TRUST_CREDENTIAL_SIGNING_PUBLIC_HEX') ?: (getenv('TRUST_SIGNER_PUBLIC_KEY') ?: ''));
        $cacheKey = implode('|', [
            (string)$studentId,
            $profile->projection(),
            $dir,
            (string)@filemtime($snapshotPath),
            (string)@filesize($snapshotPath),
            hash('sha256', (string)json_encode($sectionsForCache, JSON_UNESCAPED_UNICODE)),
            hash('sha256', (string)json_encode($credentials, JSON_UNESCAPED_UNICODE)),
            $pubHint,
        ]);
        if (isset(self::$verifyCache[$cacheKey])) {
            return self::$verifyCache[$cacheKey];
        }

        $remember = static function (array $result) use ($cacheKey): array {
            if (count(self::$verifyCache) > 256) {
                self::$verifyCache = [];
            }

            return self::$verifyCache[$cacheKey] = $result;
        };

        try {
            $rawSnapshot = file_get_contents($snapshotPath);
            if (!is_string($rawSnapshot) || $rawSnapshot === '' || strlen($rawSnapshot) > 200000) {
                return $remember($this->tamperedResult([], ['SNAPSHOT_FILE_CORRUPT'], ''));
            }
            $snapshot = json_decode($rawSnapshot, true, 64, JSON_THROW_ON_ERROR);
            if (!is_array($snapshot)) {
                return $remember($this->tamperedResult([], ['SNAPSHOT_FILE_CORRUPT'], ''));
            }
        } catch (Throwable) {
            return $remember($this->tamperedResult([], ['SNAPSHOT_FILE_CORRUPT'], ''));
        }

        $storedRoot = (string)($snapshot['profile_merkle_root'] ?? '');
        if (($snapshot['schema'] ?? '') !== self::SNAPSHOT_SCHEMA
            || (int)($snapshot['student_id'] ?? 0) !== $studentId
            || preg_match('/^[a-f0-9]{64}$/D', $storedRoot) !== 1
            || !is_array($snapshot['section_salts'] ?? null)
            || !is_array($snapshot['section_hashes'] ?? null)
            || preg_match('/^urn:smart-thesis:academic-fact:hmac-sha256:[a-f0-9]{64}$/D', (string)($snapshot['academic_fact_ref'] ?? '')) !== 1
            || preg_match('/^urn:smart-thesis:subject:hmac-sha256:[a-f0-9]{64}$/D', (string)($snapshot['subject_ref'] ?? '')) !== 1
            || !is_string($snapshot['commitment_canonical'] ?? null)
            || !is_array($snapshot['signature'] ?? null)) {
            return $remember($this->tamperedResult([], ['SNAPSHOT_SCHEMA_INVALID'], $storedRoot));
        }

        $salts = $snapshot['section_salts'];
        foreach (self::SECTIONS as $secName) {
            if (!is_string($salts[$secName] ?? null)
                || preg_match('/^[a-f0-9]{64}$/D', $salts[$secName]) !== 1
                || !is_string($snapshot['section_hashes'][$secName] ?? null)
                || preg_match('/^[a-f0-9]{64}$/D', $snapshot['section_hashes'][$secName]) !== 1) {
                return $remember($this->tamperedResult([], ['SNAPSHOT_SALT_OR_HASH_INVALID'], $storedRoot));
            }
        }

        $cred = $this->resolveGraduationCredential($studentId, $credentials);

        $path = (string)($sections['graduation_path']['value'] ?? 'UNKNOWN');
        $cap = ($path === 'INTERNSHIP')
            ? (is_array($sections['internship'] ?? null) ? $sections['internship'] : [])
            : (is_array($sections['thesis'] ?? null) ? $sections['thesis'] : []);
        $capGradingStatus = (string)($cap['grading_status'] ?? '');

        // Verify snapshot's own commitment canonical + URN refs + Ed25519 signature first
        // so forged/tampered snapshots NEVER get misclassified as REVOKED or STALE_REANCHOR_REQUIRED.
        $ownReasons = [];
        $factRef = (string)$snapshot['academic_fact_ref'];
        $subjectRef = (string)$snapshot['subject_ref'];
        $expectedCommitment = [
            'schema' => self::COMMITMENT_SCHEMA,
            'academic_fact_ref' => $factRef,
            'subject_ref' => $subjectRef,
            'profile_merkle_root' => $storedRoot,
            'section_count' => 4,
            'issued_at' => (string)($snapshot['issued_at'] ?? ''),
        ];
        $expectedCanonical = $this->canonicalizer->canonicalize($expectedCommitment);
        if (!hash_equals($expectedCanonical, (string)$snapshot['commitment_canonical'])) {
            $ownReasons[] = 'COMMITMENT_CANONICAL_MISMATCH';
        }

        $refKeys = $this->resolveReferenceKeys();
        if ($refKeys !== []) {
            $expectedCredId = (int)($snapshot['credential_id'] ?? 0);
            $refMatch = false;
            foreach ($refKeys as $candidateKey) {
                if (hash_equals($this->buildFactRef($studentId, $expectedCredId, $candidateKey), $factRef)
                    && hash_equals($this->buildSubjectRef($studentId, $candidateKey), $subjectRef)) {
                    $refMatch = true;
                    break;
                }
            }
            if (!$refMatch) {
                $ownReasons[] = 'URN_BINDING_MISMATCH';
            }
        }

        $verifier = $this->resolveVerifier();
        $sigEnv = $snapshot['signature'];
        if ($verifier === null
            || empty($sigEnv['algorithm'])
            || empty($sigEnv['key_id'])
            || empty($sigEnv['signature'])
            || !$verifier->verifySignature(
                self::SIGNATURE_DOMAIN_PREFIX . (string)$snapshot['commitment_canonical'],
                (string)$sigEnv['signature'],
                (string)$sigEnv['algorithm'],
                (string)$sigEnv['key_id']
            )) {
            $ownReasons[] = 'ED25519_SIGNATURE_INVALID';
        }

        if ($ownReasons === []) {
            $isSupersededCred = $cred !== null
                && empty($cred['tampered'])
                && empty($cred['revoked'])
                && (int)($cred['id'] ?? 0) !== (int)($snapshot['credential_id'] ?? -1)
                && ((int)($cred['version'] ?? 1) > 1 || ($cred['status'] ?? '') === 'BUILDING');
            $isUnlockedAfterAnchor = $capGradingStatus !== ''
                && $capGradingStatus !== 'finalized'
                && ($cred === null || empty($cred['tampered']));
            if ($isSupersededCred || $isUnlockedAfterAnchor) {
                return $remember([
                    'status' => 'STALE_REANCHOR_REQUIRED',
                    'local' => 'STALE_REANCHOR_REQUIRED',
                    'chain' => 'REANCHOR_REQUIRED',
                    'stale' => true,
                    'tampered' => false,
                    'revoked' => !empty($cred['revoked']),
                    'reasons' => [$isSupersededCred ? 'CREDENTIAL_SUPERSEDED_REANCHOR_REQUIRED' : 'GRADE_UNLOCKED_REANCHOR_REQUIRED'],
                    'profile_merkle_root' => $storedRoot,
                ]);
            }
        }

        if ($cred !== null && (!empty($cred['revoked']) || ($cred['status'] ?? '') === 'REVOKED')) {
            return $remember([
                'status' => 'REVOKED',
                'local' => 'REVOKED',
                'chain' => 'REVOKED_AUTHORITATIVE',
                'revoked' => true,
                'tampered' => false,
                'revocation' => $cred['revocation'] ?? null,
                'profile_merkle_root' => $storedRoot,
            ]);
        }

        $reasons = $ownReasons;
        $tamperedSections = [];

        if ($cred === null) {
            $reasons[] = 'CREDENTIAL_MISSING';
            $tamperedSections[] = 'capstone_record';
            $tamperedSections[] = 'integrity_manifest';
            $credForLeaves = ['id' => 0, 'snapshot_hash' => '', 'status' => 'MISSING'];
        } else {
            $credForLeaves = $cred;
            if (!in_array((string)($cred['status'] ?? ''), ['ISSUED', 'ACTIVE'], true)) {
                $reasons[] = 'CREDENTIAL_NOT_ACTIVE';
                $tamperedSections[] = 'capstone_record';
                $tamperedSections[] = 'integrity_manifest';
            }
            if (!empty($cred['tampered'])) {
                $reasons[] = 'CREDENTIAL_TAMPERED';
                $tamperedSections[] = 'capstone_record';
            }
            if ((int)($cred['id'] ?? 0) !== (int)($snapshot['credential_id'] ?? -1)
                || !hash_equals((string)($snapshot['credential_snapshot_hash'] ?? ''), (string)($cred['snapshot_hash'] ?? ''))) {
                $reasons[] = 'CREDENTIAL_BINDING_MISMATCH';
                $tamperedSections[] = 'capstone_record';
            }
        }

        // Recompute all 4 section leaves from LIVE profile sections + live credential
        $liveBuilt = $this->buildProfileMerkleTree($sections, $credForLeaves, $salts);
        foreach (self::SECTIONS as $secName) {
            if (!hash_equals($snapshot['section_hashes'][$secName], $liveBuilt['section_hashes'][$secName])) {
                $tamperedSections[] = $secName;
                $reasons[] = 'SECTION_DRIFT_' . strtoupper($secName);
            }
        }
        if (!hash_equals($storedRoot, $liveBuilt['profile_merkle_root'])) {
            $reasons[] = 'PROFILE_MERKLE_ROOT_MISMATCH';
        }

        if ($ownReasons === [] && $reasons !== [] && ($cred === null || empty($cred['tampered']))) {
            if ($this->hasPostAnchorCoreMutation($studentId, (string)($snapshot['issued_at'] ?? ''))) {
                return $remember([
                    'status' => 'STALE_REANCHOR_REQUIRED',
                    'local' => 'STALE_REANCHOR_REQUIRED',
                    'chain' => 'REANCHOR_REQUIRED',
                    'stale' => true,
                    'tampered' => false,
                    'revoked' => false,
                    'reasons' => ['ACADEMIC_CORE_UPDATED_AFTER_ANCHOR'],
                    'profile_merkle_root' => $storedRoot,
                ]);
            }
        }

        if ($reasons !== [] || $tamperedSections !== []) {
            return $remember($this->tamperedResult($tamperedSections, $reasons, $storedRoot, $liveBuilt['profile_merkle_root']));
        }

        // Load batch inclusion proof & verify against Ethereum Sepolia
        try {
            $repo = $this->runtime->createEvidenceRepository($dir);
            $factEntry = $repo->loadFactProof($factRef);
            if (!is_array($factEntry) || !is_array($factEntry['proof'] ?? null)) {
                return $remember([
                    'status' => 'NOT_ANCHORED',
                    'local' => 'NOT_AVAILABLE',
                    'chain' => 'NOT_ANCHORED',
                    'tampered' => false,
                    'profile_merkle_root' => $storedRoot,
                ]);
            }

            $p = $factEntry['proof'];
            $merkleProof = new MerkleProof(
                (string)($p['leaf_hash'] ?? ''),
                (string)($p['root_hash'] ?? ''),
                is_array($p['path'] ?? null) ? $p['path'] : [],
                (int)($p['leaf_index'] ?? -1)
            );

            $batch = $repo->loadRoot($merkleProof->getRootHash());
            $bytes = $batch['canonical_payloads'][$merkleProof->getLeafIndex()] ?? null;
            if (!is_string($bytes)) {
                return $remember($this->tamperedResult(self::SECTIONS, ['BATCH_PAYLOAD_MISSING'], $storedRoot));
            }
            $decodedCommitment = json_decode($bytes, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($decodedCommitment)
                || ($decodedCommitment['schema'] ?? '') !== self::COMMITMENT_SCHEMA
                || ($decodedCommitment['academic_fact_ref'] ?? '') !== $factRef
                || ($decodedCommitment['profile_merkle_root'] ?? '') !== $storedRoot) {
                return $remember($this->tamperedResult(self::SECTIONS, ['BATCH_COMMITMENT_MISMATCH'], $storedRoot));
            }

            $chain = $this->resolveChain($repo);
            $verified = (new VerifyAcademicProof($chain, $repo))->execute($merkleProof);
        } catch (Throwable) {
            return $remember([
                'status' => 'CHAIN_UNAVAILABLE',
                'local' => 'LOCAL_PROOF_VALID',
                'chain' => 'CHAIN_UNAVAILABLE',
                'tampered' => false,
                'profile_merkle_root' => $storedRoot,
            ]);
        }

        $localStatus = (string)($verified['local'] ?? 'NOT_AVAILABLE');
        $chainStatus = (string)($verified['chain'] ?? 'NOT_ANCHORED');
        if (in_array($localStatus, ['INVALID_PROOF', 'FACT_HASH_MISMATCH'], true)
            || $chainStatus === 'CHAIN_MISMATCH') {
            return $remember($this->tamperedResult(self::SECTIONS, [$localStatus, $chainStatus], $storedRoot));
        }

        if ($chainStatus === 'CHAIN_UNAVAILABLE') {
            return $remember([
                'status' => 'CHAIN_UNAVAILABLE',
                'local' => $localStatus,
                'chain' => 'CHAIN_UNAVAILABLE',
                'tampered' => false,
                'profile_merkle_root' => $storedRoot,
            ]);
        }

        $e = $verified['evidence'] ?? null;
        $validSepolia = $localStatus === 'LOCAL_PROOF_VALID'
            && $chainStatus === 'CHAIN_ANCHOR_VERIFIED'
            && is_array($e)
            && ($e['status'] ?? '') === 'VERIFIED_ON_CHAIN'
            && ($e['chain_id'] ?? null) === 11155111
            && ($e['receipt_status'] ?? null) === 1
            && ($e['root_match'] ?? false) === true
            && preg_match('/^0x[a-fA-F0-9]{64}$/D', (string)($e['tx_hash'] ?? '')) === 1;

        if (!$validSepolia) {
            return $remember([
                'status' => 'NOT_ANCHORED',
                'local' => $localStatus,
                'chain' => $chainStatus === 'CHAIN_ANCHOR_VERIFIED' ? 'NOT_VERIFIED' : $chainStatus,
                'tampered' => false,
                'profile_merkle_root' => $storedRoot,
            ]);
        }

        $sectionDetails = [];
        foreach (self::SECTIONS as $idx => $secName) {
            $sectionDetails[$secName] = [
                'verified' => true,
                'label_vi' => self::SECTION_LABELS_VI[$secName],
                'leaf_index' => $idx,
                'leaf_hash' => $liveBuilt['section_hashes'][$secName],
                'proof' => $liveBuilt['section_proofs'][$secName],
            ];
        }

        return $remember([
            'status' => 'VERIFIED_ON_CHAIN',
            'schema' => self::SNAPSHOT_SCHEMA,
            'local' => 'LOCAL_PROOF_VALID',
            'chain' => 'CHAIN_ANCHOR_VERIFIED',
            'tampered' => false,
            'revoked' => false,
            'verified_sections_count' => 4,
            'total_sections' => 4,
            'sections' => $sectionDetails,
            'course_projects_count' => count($sections['academic_projects']['items'] ?? []),
            'profile_merkle_root' => $storedRoot,
            'batch_merkle_root' => $merkleProof->getRootHash(),
            'batch_id' => (int)($e['batch_id'] ?? ($snapshot['batch_id'] ?? 0)),
            'block_number' => (int)($e['block_number'] ?? 0),
            'block_timestamp' => (string)($e['block_timestamp'] ?? ''),
            'tx_hash' => (string)$e['tx_hash'],
            'contract_address' => (string)($e['contract_address'] ?? ''),
            'chain_id' => 11155111,
            'evidence' => $e,
        ]);
    }

    /**
     * @param string[] $tamperedSections
     * @param string[] $reasons
     * @return array<string, mixed>
     */
    private function tamperedResult(
        array $tamperedSections,
        array $reasons,
        string $storedRoot,
        ?string $liveRoot = null
    ): array {
        $uniqueSections = array_values(array_unique($tamperedSections));
        $labelsVi = array_values(array_map(
            static fn(string $sec): string => self::SECTION_LABELS_VI[$sec] ?? $sec,
            $uniqueSections
        ));

        return [
            'status' => 'DATA_TAMPERED',
            'local' => 'DATA_TAMPERED',
            'chain' => 'DATA_TAMPERED',
            'tampered' => true,
            'revoked' => false,
            'tampered_sections' => $uniqueSections,
            'tampered_labels_vi' => $labelsVi,
            'reasons' => array_values(array_unique($reasons)),
            'profile_merkle_root' => $storedRoot,
            'live_merkle_root' => $liveRoot,
        ];
    }

    private function hasPostAnchorCoreMutation(int $studentId, string $issuedAtUtc): bool
    {
        if ($studentId <= 0 || $issuedAtUtc === '' || $this->credentialResolver !== null) {
            return false;
        }

        return $this->runtime->hasPostAnchorCoreMutation($studentId, $issuedAtUtc);
    }

    /** @return array<string, mixed>|null */
    private function resolveGraduationCredential(int $studentId, ?array $credentialsOverride): ?array
    {
        if ($this->credentialResolver !== null) {
            return ($this->credentialResolver)($studentId, $credentialsOverride);
        }

        return $this->runtime->resolveGraduationCredential($studentId, $credentialsOverride);
    }

    private function buildFactRef(int $studentId, int $credId, string $referenceKey): string
    {
        return 'urn:smart-thesis:academic-fact:hmac-sha256:'
            . hash_hmac('sha256', "EP-MERKLE-SNAPSHOT-V1|student:{$studentId}|cred:{$credId}", $referenceKey);
    }

    private function buildSubjectRef(int $studentId, string $referenceKey): string
    {
        return 'urn:smart-thesis:subject:hmac-sha256:'
            . hash_hmac('sha256', "EP-SUBJECT-V1|student:{$studentId}", $referenceKey);
    }

    private function resolveEvidenceDir(): string
    {
        if ($this->evidenceDir !== null) {
            return rtrim($this->evidenceDir, '/');
        }

        return rtrim((string)(getenv('TRUST_ANCHOR_EVIDENCE_DIR') ?: ($_ENV['TRUST_ANCHOR_EVIDENCE_DIR'] ?? '')), '/');
    }

    /** @return string[] */
    private function resolveReferenceKeys(): array
    {
        if ($this->referenceKey !== null) {
            return strlen($this->referenceKey) >= 32 ? [$this->referenceKey] : [];
        }

        $candidates = [];
        foreach ([
            (string)(getenv('TRUST_CREDENTIAL_REFERENCE_KEY') ?: ''),
            (string)($_ENV['TRUST_CREDENTIAL_REFERENCE_KEY'] ?? ''),
            (string)(getenv('TRUST_PSEUDONYM_KEY') ?: ''),
            (string)($_ENV['TRUST_PSEUDONYM_KEY'] ?? ''),
        ] as $key) {
            if (strlen($key) >= 32 && !in_array($key, $candidates, true)) {
                $candidates[] = $key;
            }
        }

        return $candidates;
    }

    private function resolveSigner(): CredentialSignerInterface
    {
        if ($this->signer !== null) {
            return $this->signer;
        }

        return $this->runtime->resolveSigner();
    }

    private function resolveVerifier(): ?CredentialSignatureVerifierInterface
    {
        if ($this->verifier !== null) {
            return $this->verifier;
        }
        if ($this->signer instanceof CredentialSignatureVerifierInterface) {
            return $this->signer;
        }

        return $this->runtime->resolveVerifier();
    }

    private function resolveChain(AnchorEvidenceRepositoryInterface $repo): ChainEvidencePortInterface
    {
        return $this->chain ?? $this->runtime->createChainAdapter($repo);
    }

    /** @param array<string, mixed> $data */
    private function writePrivateJson(string $file, array $data): void
    {
        $temp = $file . '.tmp';
        $handle = fopen($temp, 'wb');
        if (!$handle) {
            throw new RuntimeException('TRUST_EVIDENCE_STORAGE_UNAVAILABLE');
        }
        chmod($temp, 0600);
        if (function_exists('posix_getuid') && posix_getuid() === 0) {
            @chown($temp, 'www-data');
            @chgrp($temp, 'www-data');
        }
        try {
            $bytes = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
            if (fwrite($handle, $bytes) !== strlen($bytes) || !fflush($handle) || !fsync($handle)) {
                throw new RuntimeException('TRUST_EVIDENCE_STORAGE_UNAVAILABLE');
            }
        } finally {
            fclose($handle);
        }
        if (!rename($temp, $file)) {
            throw new RuntimeException('TRUST_EVIDENCE_STORAGE_UNAVAILABLE');
        }
    }
}
