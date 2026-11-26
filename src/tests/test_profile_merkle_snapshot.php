<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use SmartThesis\Modules\Profile\Application\ProfileMerkleSnapshotService;
use SmartThesis\Modules\Profile\Application\ProfileProjectionPolicy;
use SmartThesis\Modules\Profile\Application\ReadModel\ElectronicAcademicProfile;
use SmartThesis\Modules\Profile\Presentation\ElectronicProfileView;
use SmartThesis\Modules\Trust\Application\VerifyAcademicProof;
use SmartThesis\Modules\Trust\Domain\Model\AnchorRecord;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Domain\Port\ChainEvidencePortInterface;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;

$passed = 0;
$failed = 0;

$check = static function (string $label, bool $ok, string $detail = '') use (&$passed, &$failed): void {
    if ($ok) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        fwrite(STDERR, "[FAIL] {$label}" . ($detail !== '' ? " ({$detail})" : '') . "\n");
    }
};

$tempDir = sys_get_temp_dir() . '/st_pm_snapshot_test_' . bin2hex(random_bytes(6));
mkdir($tempDir, 0700, true);

try {
    $kp = sodium_crypto_sign_keypair();
    $secretHex = bin2hex(sodium_crypto_sign_secretkey($kp));
    $publicHex = bin2hex(sodium_crypto_sign_publickey($kp));
    $signer = new ConfiguredEd25519CredentialSigner($secretHex, $publicHex);
    $refKey = str_repeat('k', 64);

    $fakeTxHash = '0x' . str_repeat('cd', 32);
    $fakeContract = '0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da';
    $mockChain = new class($tempDir, $fakeTxHash, $fakeContract) implements ChainEvidencePortInterface {
        public function __construct(
            private readonly string $dir,
            private readonly string $txHash,
            private readonly string $contract
        ) {}
        public function getNetwork(): string { return 'sepolia'; }
        public function anchorRoot(string $rootHash, int $batchId, int $recordCount): AnchorRecord {
            return new AnchorRecord($rootHash, $batchId, $recordCount, 'sepolia', $this->txHash, 12211400, 500000, '2026-11-26T07:30:00.000Z');
        }
        public function evidence(string $root): ?array {
            $repo = new FileAnchorEvidenceRepository($this->dir);
            $batch = $repo->loadRoot($root);
            if (!$batch || !isset($batch['evidence'])) {
                return null;
            }
            return $batch['evidence'];
        }
        public function getAnchor(string $rootHash): ?AnchorRecord { return null; }
        public function verifyRoot(string $rootHash): bool { return $this->evidence($rootHash) !== null; }
    };

    $credId = 6;
    $credSnapHash = hash('sha256', '{"schema":"smart-thesis-academic-credential/v1","final_score":"9.30"}');
    $liveCredState = [
        'id' => $credId,
        'status' => 'ACTIVE',
        'snapshot_hash' => $credSnapHash,
        'tampered' => false,
        'revoked' => false,
    ];
    $credResolver = static function (int $studentId) use (&$liveCredState): ?array {
        return $studentId === 121 ? $liveCredState : null;
    };

    $service = new ProfileMerkleSnapshotService(
        $tempDir,
        $refKey,
        null,
        $mockChain,
        $credResolver,
        $signer,
        $signer
    );

    $makeProfile = static function (array $overrides = [], string $projection = ProfileProjectionPolicy::STUDENT): ElectronicAcademicProfile {
        $baseSections = [
            'identity' => [
                'student_code' => 'CNTT2210001',
                'full_name' => 'Trần Minh Khôi',
                'class_name' => 'CNTT2210A',
                'department' => 'Khoa Công nghệ thông tin',
            ],
            'academic_summary' => [
                'availability' => 'AVAILABLE',
                'credits_accumulated' => 150,
                'total_credits_required' => 150,
                'gpa' => 3.78,
                'thesis_eligible' => true,
            ],
            'graduation_path' => ['value' => 'THESIS', 'authority' => 'REGISTRATION_EVIDENCE'],
            'academic_projects' => [
                'availability' => 'AVAILABLE',
                'authority' => 'SCHOOL_AUTHORITATIVE',
                'items' => [
                    ['registration_id' => 663, 'course_code' => 'KTPM3202', 'section_code' => 'KTPM3202-01', 'credits' => 3, 'final_score' => 9.10, 'tsa_record_count' => 1],
                    ['registration_id' => 661, 'course_code' => 'KTPM3101', 'section_code' => 'KTPM3101-01', 'credits' => 2, 'final_score' => 8.80, 'tsa_record_count' => 1],
                ],
            ],
            'skills_evidence' => [
                'availability' => 'NOT_AUTHORITATIVE',
                'items' => ['SELF_DECLARED_RUST'],
            ],
            'ai_evidence' => [
                'availability' => 'AVAILABLE',
                'authority' => 'ADVISORY_ONLY',
                'suggestion_count' => 99,
            ],
            'integrity_evidence' => [
                'availability' => 'AVAILABLE',
                'mode' => 'VERIFICATION_ONLY',
                'tsa' => ['record_count' => 4, 'integrity_evidence_available' => true],
                'copyright_record_count' => 1,
            ],
            'thesis' => [
                'availability' => 'AVAILABLE',
                'topic_title' => 'Nghiên cứu kiến trúc Hồ sơ học thuật hậu kiểm',
                'supervisor_name' => 'PGS.TS. Nguyễn Quang Hải',
                'grading_status' => 'finalized',
                'final_result' => ['type' => 'thesis', 'final_score' => '9.30'],
            ],
            'internship' => ['availability' => 'NOT_APPLICABLE'],
            'learning_journey' => ['availability' => 'AVAILABLE', 'events' => []],
        ];
        foreach ($overrides as $k => $v) {
            $baseSections[$k] = $v;
        }
        return new ElectronicAcademicProfile(121, $projection, $baseSections, ['status' => 'AVAILABLE', 'schema_version' => 'EP02-V1']);
    };

    // 1. Determinism + exclusion of SELF_DECLARED/AI_SUGGESTED
    $profileA = $makeProfile();
    $profileReordered = $makeProfile([
        'academic_projects' => [
            'availability' => 'AVAILABLE',
            'items' => [
                ['registration_id' => 661, 'course_code' => 'KTPM3101', 'section_code' => 'KTPM3101-01', 'credits' => 2, 'final_score' => 8.80, 'tsa_record_count' => 1],
                ['registration_id' => 663, 'course_code' => 'KTPM3202', 'section_code' => 'KTPM3202-01', 'credits' => 3, 'final_score' => 9.10, 'tsa_record_count' => 1],
            ],
        ],
        'skills_evidence' => ['items' => ['MUTATED_SELF_DECLARED_SKILL']],
        'ai_evidence' => ['suggestion_count' => 9999],
    ]);
    $fixedSalts = [
        'academic_summary' => str_repeat('1', 64),
        'course_projects_lineage' => str_repeat('2', 64),
        'capstone_record' => str_repeat('3', 64),
        'integrity_manifest' => str_repeat('4', 64),
    ];
    $treeA = $service->buildProfileMerkleTree($profileA->sections(), $liveCredState, $fixedSalts);
    $treeB = $service->buildProfileMerkleTree($profileReordered->sections(), $liveCredState, $fixedSalts);
    $check('1a. 4-leaf Merkle tree is deterministic regardless of course project input order & ignores SELF_DECLARED/AI',
        $treeA['profile_merkle_root'] === $treeB['profile_merkle_root']
        && count($treeA['section_hashes']) === 4
        && count($treeA['section_proofs']) === 4);

    // 2. Unanchored fallback NOT_AVAILABLE
    $unanchoredAttached = $service->attachToProfile($profileA);
    $unanchoredHtml = ElectronicProfileView::render($unanchoredAttached, false, [['status' => 'ACTIVE']], 'student');
    $check('2. Unanchored profile leaves sections untouched and renders NOT_AVAILABLE scope box',
        !array_key_exists('profile_merkle_trust', $unanchoredAttached->sections())
        && ($service->verifyForProfile($profileA)['status'] ?? '') === 'NOT_AVAILABLE'
        && str_contains($unanchoredHtml, '<dt>Merkle tổng thể hồ sơ</dt><dd data-raw-value="NOT_AVAILABLE">')
        && str_contains($unanchoredHtml, 'không đồng nghĩa toàn bộ hồ sơ đã được neo'));

    // 3. Prepare batch + Zero-PII check + 0600 permissions
    $prepared = $service->prepareBatch([$profileA], 108, [121 => [$liveCredState]], null, '2026-11-26T07:30:00Z');
    $batchFile = $tempDir . '/batch-108.json';
    $snapshotFile = $tempDir . '/profile-snapshot-121.json';
    $batchRaw = (string)file_get_contents($batchFile);
    $factRef = $prepared['students'][0]['academic_fact_ref'];
    $factFile = $tempDir . '/fact-' . hash('sha256', $factRef) . '.json';
    $factRaw = (string)file_get_contents($factFile);
    $check('1b. Prepared batch-108 & fact file contain ZERO PII / scores / secrets and 0600 snapshot perms',
        ($prepared['status'] ?? '') === 'READY_TO_ANCHOR'
        && ($prepared['record_count'] ?? 0) === 1
        && (fileperms($snapshotFile) & 0777) === 0600
        && !str_contains($batchRaw, 'Trần Minh Khôi')
        && !str_contains($batchRaw, 'CNTT2210001')
        && !str_contains($batchRaw, '3.78')
        && !str_contains($batchRaw, '9.30')
        && !str_contains($batchRaw, 'private_key')
        && !str_contains($batchRaw, 'raw_transaction')
        && !str_contains($factRaw, 'CNTT2210001'));

    // 4. Attach verified Sepolia evidence onto batch-108 & root & verify end-to-end
    $repo = new FileAnchorEvidenceRepository($tempDir);
    $batchData = $repo->loadBatch(108);
    $batchData['status'] = 'VERIFIED_ON_CHAIN';
    $batchData['evidence'] = [
        'status' => 'VERIFIED_ON_CHAIN',
        'network' => 'sepolia',
        'chain_id' => 11155111,
        'contract_address' => $fakeContract,
        'wallet_address' => '0xD6D7B8a98b1cF4D350f5Ee9b80282109c36C89E7',
        'batch_id' => 108,
        'record_count' => 1,
        'merkle_root' => '0x' . $batchData['root'],
        'read_back_root' => '0x' . $batchData['root'],
        'root_match' => true,
        'batch_match' => true,
        'event_verified' => true,
        'tx_hash' => $fakeTxHash,
        'block_number' => 12211400,
        'block_hash' => '0x' . str_repeat('ef', 32),
        'receipt_status' => 1,
        'gas_used' => '520000',
        'effective_gas_price' => '17',
        'actual_fee_wei' => '8840000',
        'actual_fee_eth' => '0.00000000000884',
        'block_timestamp' => '2026-11-26T07:31:00.000Z',
        'timestamp_type' => 'BLOCKCHAIN_TIMESTAMP',
        'evidence_class' => 'MEASURED_REAL_SEPOLIA',
    ];
    $repo->saveBatch(108, $batchData);

    // VerifyAcademicProof (verify-e-profile.php path) on fact proof JSON
    $factDecoded = json_decode($factRaw, true, 32, JSON_THROW_ON_ERROR);
    $proofObj = new MerkleProof(
        $factDecoded['proof']['leaf_hash'],
        $factDecoded['proof']['root_hash'],
        $factDecoded['proof']['path'],
        $factDecoded['proof']['leaf_index']
    );
    $apRes = (new VerifyAcademicProof($mockChain, $repo))->execute($proofObj);
    $check('3a. VerifyAcademicProof verifies outer batch commitment & workload PROFILE_MERKLE_SNAPSHOT_V1',
        ($apRes['local'] ?? '') === 'LOCAL_PROOF_VALID'
        && ($apRes['chain'] ?? '') === 'CHAIN_ANCHOR_VERIFIED'
        && ($apRes['workload'] ?? '') === 'PROFILE_MERKLE_SNAPSHOT_V1');

    // Attach to profile & render VERIFIED_ON_CHAIN HTML
    ProfileMerkleSnapshotService::clearCache();
    $verifiedProfile = $service->attachToProfile($profileA, [$liveCredState]);
    $verifiedCreds = [['status' => 'ACTIVE', 'version' => 1, 'trust' => ['local' => 'LOCAL_PROOF_VALID', 'chain' => 'CHAIN_ANCHOR_VERIFIED', 'evidence' => $batchData['evidence']]]];
    $verifiedHtml = ElectronicProfileView::render($verifiedProfile, false, $verifiedCreds, 'student');
    $check('3b. ElectronicProfileView renders VERIFIED_ON_CHAIN 4/4 sections + Sepolia link + preserved scope substring',
        ($verifiedProfile->sections()['profile_merkle_trust']['status'] ?? '') === 'VERIFIED_ON_CHAIN'
        && str_contains($verifiedHtml, 'data-profile-merkle-state="VERIFIED_ON_CHAIN"')
        && str_contains($verifiedHtml, 'Khớp toàn vẹn 4/4 phân vùng')
        && str_contains($verifiedHtml, 'Đã xác thực trên chuỗi (Ethereum Sepolia)')
        && str_contains($verifiedHtml, 'Tổng kết học vụ')
        && str_contains($verifiedHtml, 'Chuỗi Đồ án HP')
        && str_contains($verifiedHtml, 'Công trình tốt nghiệp')
        && str_contains($verifiedHtml, 'Bảo chứng TSA &amp; Bản quyền')
        && str_contains($verifiedHtml, $prepared['students'][0]['profile_merkle_root'])
        && str_contains($verifiedHtml, 'https://sepolia.etherscan.io/tx/' . $fakeTxHash)
        && str_contains($verifiedHtml, 'không đồng nghĩa toàn bộ hồ sơ đã được neo'));

    // 4. Tamper detection across all 4 leaves
    $gpaTampered = $makeProfile([
        'academic_summary' => ['availability' => 'AVAILABLE', 'credits_accumulated' => 150, 'total_credits_required' => 150, 'gpa' => 3.99, 'thesis_eligible' => true],
    ]);
    $resGpa = $service->verifyForProfile($gpaTampered, [$liveCredState]);
    $check('4a. GPA mutation triggers DATA_TAMPERED on academic_summary',
        ($resGpa['status'] ?? '') === 'DATA_TAMPERED' && in_array('academic_summary', $resGpa['tampered_sections'] ?? [], true));

    $cpTampered = $makeProfile([
        'academic_projects' => [
            'availability' => 'AVAILABLE',
            'items' => [
                ['registration_id' => 661, 'course_code' => 'KTPM3101', 'section_code' => 'KTPM3101-01', 'credits' => 2, 'final_score' => 9.95, 'tsa_record_count' => 1],
                ['registration_id' => 663, 'course_code' => 'KTPM3202', 'section_code' => 'KTPM3202-01', 'credits' => 3, 'final_score' => 9.10, 'tsa_record_count' => 1],
            ],
        ],
    ]);
    $resCp = $service->verifyForProfile($cpTampered, [$liveCredState]);
    $check('4b. Course Project score mutation triggers DATA_TAMPERED on course_projects_lineage',
        ($resCp['status'] ?? '') === 'DATA_TAMPERED' && in_array('course_projects_lineage', $resCp['tampered_sections'] ?? [], true));

    $capTampered = $makeProfile([
        'thesis' => [
            'availability' => 'AVAILABLE',
            'topic_title' => 'Nghiên cứu kiến trúc Hồ sơ học thuật hậu kiểm',
            'grading_status' => 'finalized',
            'final_result' => ['type' => 'thesis', 'final_score' => '9.90'],
        ],
    ]);
    $resCap = $service->verifyForProfile($capTampered, [$liveCredState]);
    $check('4c. Capstone score mutation triggers DATA_TAMPERED on capstone_record',
        ($resCap['status'] ?? '') === 'DATA_TAMPERED' && in_array('capstone_record', $resCap['tampered_sections'] ?? [], true));

    $tsaTampered = $makeProfile([
        'integrity_evidence' => [
            'availability' => 'AVAILABLE',
            'tsa' => ['record_count' => 5],
            'copyright_record_count' => 1,
        ],
    ]);
    $resTsa = $service->verifyForProfile($tsaTampered, [$liveCredState]);
    $check('4d. TSA count mutation triggers DATA_TAMPERED on integrity_manifest',
        ($resTsa['status'] ?? '') === 'DATA_TAMPERED' && in_array('integrity_manifest', $resTsa['tampered_sections'] ?? [], true));

    // Render tampered HTML and verify zero green pills/tx link in scope box
    $tamperedAttached = $service->attachToProfile($gpaTampered, [$liveCredState]);
    $tamperedHtml = ElectronicProfileView::render($tamperedAttached, false, [['status' => 'ACTIVE']], 'student');
    $check('4e. Tampered profile renders ep-vault-scope-box--tampered with zero green verified scope or Etherscan tx',
        str_contains($tamperedHtml, 'data-profile-merkle-state="DATA_TAMPERED"')
        && str_contains($tamperedHtml, 'Không khớp (Phát hiện chỉnh sửa sau đóng băng)')
        && str_contains($tamperedHtml, 'Tổng kết học vụ')
        && !str_contains($tamperedHtml, 'ep-vault-scope-box--verified')
        && !str_contains($tamperedHtml, 'https://sepolia.etherscan.io/tx/' . $fakeTxHash)
        && str_contains($tamperedHtml, 'không đồng nghĩa toàn bộ hồ sơ đã được neo'));

    // 5. SUPERVISOR projection redaction
    $supProfile = $makeProfile([
        'academic_summary' => ['availability' => 'AVAILABLE', 'thesis_eligible' => true],
    ], ProfileProjectionPolicy::SUPERVISOR);
    $supElig = $service->isEligibleForSnapshot($supProfile, [$liveCredState]);
    $supAttached = $service->attachToProfile($supProfile, [$liveCredState]);
    $supHtml = ElectronicProfileView::render($supAttached, false, null, 'lecturer');
    $check('5. SUPERVISOR projection redacts snapshot to NOT_AVAILABLE (SUPERVISOR_REDACTED)',
        ($supElig['eligible'] ?? true) === false
        && ($supElig['reason'] ?? '') === 'SUPERVISOR_REDACTED'
        && ($supAttached->sections()['profile_merkle_trust']['status'] ?? '') === 'NOT_AVAILABLE'
        && !str_contains($supHtml, 'VERIFIED_ON_CHAIN')
        && str_contains($supHtml, '<dt>Merkle tổng thể hồ sơ</dt><dd data-raw-value="NOT_AVAILABLE">'));

    // 6. BUILDING profile & REVOKED credential rejected
    $buildingProfile = $makeProfile([
        'thesis' => ['availability' => 'NOT_AVAILABLE', 'final_result' => null],
        'graduation_path' => ['value' => 'UNKNOWN'],
    ]);
    $buildingElig = $service->isEligibleForSnapshot($buildingProfile, [$liveCredState]);
    $buildingThrew = false;
    try {
        $service->prepareBatch([$buildingProfile], 109, [121 => [$liveCredState]]);
    } catch (DomainException) {
        $buildingThrew = true;
    }
    $check('6a. BUILDING profile rejected from snapshot eligibility and prepareBatch',
        ($buildingElig['eligible'] ?? true) === false
        && ($buildingElig['reason'] ?? '') === 'CAPSTONE_NOT_FINALIZED'
        && $buildingThrew);

    $revokedCred = $liveCredState;
    $revokedCred['status'] = 'REVOKED';
    $revokedCred['revoked'] = true;
    $revokedCred['revocation'] = ['revoked_at' => '2026-11-26 07:45:00', 'reason' => 'Test revoke'];
    $liveCredState = $revokedCred;
    ProfileMerkleSnapshotService::clearCache();
    $revElig = $service->isEligibleForSnapshot($profileA, [$revokedCred]);
    $revAttached = $service->attachToProfile($profileA, [$revokedCred]);
    $revHtml = ElectronicProfileView::render($revAttached, false, [$revokedCred], 'student');
    $check('6b. REVOKED credential fails snapshot eligibility and renders REVOKED state cleanly',
        ($revElig['eligible'] ?? true) === false
        && ($revElig['status'] ?? '') === 'REVOKED'
        && ($revAttached->sections()['profile_merkle_trust']['status'] ?? '') === 'REVOKED'
        && str_contains($revHtml, 'data-profile-merkle-state="REVOKED"')
        && !str_contains($revHtml, 'https://sepolia.etherscan.io/tx/' . $fakeTxHash));

    // 7. Snapshot signature tamper + XSS label escaping
    $liveCredState['status'] = 'ACTIVE';
    $liveCredState['revoked'] = false;
    ProfileMerkleSnapshotService::clearCache();
    $snapDecoded = json_decode((string)file_get_contents($snapshotFile), true, 64, JSON_THROW_ON_ERROR);
    $snapDecoded['signature']['signature'] = str_repeat('0', 128);
    file_put_contents($snapshotFile, json_encode($snapDecoded, JSON_PRETTY_PRINT));
    $sigTamperRes = $service->verifyForProfile($profileA, [$liveCredState]);
    $xssProfile = new ElectronicAcademicProfile(999, 'STUDENT', [
        'identity' => ['full_name' => 'Test'],
        'profile_merkle_trust' => [
            'status' => 'DATA_TAMPERED',
            'tampered' => true,
            'tampered_labels_vi' => ['<script>alert(1)</script>'],
        ],
    ], ['status' => 'AVAILABLE']);
    $xssHtml = ElectronicProfileView::render($xssProfile, false, [], 'student');
    $check('7. Forged Ed25519 snapshot signature rejected & hostile tampered labels escaped',
        ($sigTamperRes['status'] ?? '') === 'DATA_TAMPERED'
        && in_array('ED25519_SIGNATURE_INVALID', $sigTamperRes['reasons'] ?? [], true)
        && !str_contains($xssHtml, '<script>alert')
        && str_contains($xssHtml, '&lt;script&gt;'));
} finally {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($tempDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $file) {
        $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
    }
    @rmdir($tempDir);
}

$total = $passed + $failed;
echo "\nPROFILE_MERKLE_SNAPSHOT: {$passed}/{$total} PASS, {$failed} FAIL\n";
exit($failed === 0 ? 0 : 1);
