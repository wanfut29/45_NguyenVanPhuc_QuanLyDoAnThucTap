<?php

declare(strict_types=1);

/**
 * Automated Verification Suite for ĐỢT 4.3 Trust Interoperability & Governance Hard Stops.
 * Zero external network calls; tests W3C VC 2.0, did:web, BitstringStatusList,
 * Multi-TSA failover, Multi-network EVM profiles, Clean Architecture, Security, and Hard Stops.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/services/DocumentGeneratorService.php';

use App\Services\DocumentGeneratorService;
use SmartThesis\Modules\Evaluation\Domain\GradingPolicyResolver;
use SmartThesis\Modules\Trust\Domain\Exception\TimestampVerificationException;
use SmartThesis\Modules\Trust\Domain\Model\Base58Btc;
use SmartThesis\Modules\Trust\Domain\Model\BitstringStatusList;
use SmartThesis\Modules\Trust\Domain\Model\DidWebDocument;
use SmartThesis\Modules\Trust\Domain\Model\EvmNetworkProfile;
use SmartThesis\Modules\Trust\Domain\Model\TimestampEvidence;
use SmartThesis\Modules\Trust\Domain\Model\TimestampTarget;
use SmartThesis\Modules\Trust\Domain\Model\TimestampVerificationStatus;
use SmartThesis\Modules\Trust\Domain\Model\W3cVerifiableCredentialV2;
use SmartThesis\Modules\Trust\Domain\Port\TrustedTimestampPortInterface;
use SmartThesis\Modules\Trust\Infrastructure\Blockchain\MultiNetworkEvmAdapter;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
use SmartThesis\Modules\Trust\Infrastructure\Timestamp\FailoverRfc3161Provider;

$passed = 0;
$failed = 0;
$total = 0;
$tempDirs = [];

register_shutdown_function(static function () use (&$tempDirs): void {
    $rmTree = static function (string $dir) use (&$rmTree): void {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_dir($path)) {
                $rmTree($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    };
    foreach ($tempDirs as $d) {
        $rmTree($d);
    }
});

function p4Test(string $name, callable $fn): void
{
    global $passed, $failed, $total;
    $total++;
    try {
        $fn();
        echo "  [PASS] {$name}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "  [FAIL] {$name}: {$e->getMessage()}\n";
        $failed++;
    }
}

function p4Assert(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

function p4ExpectThrows(callable $fn, string $expectedCode, ?string $expectedClass = null): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($expectedClass !== null && !$e instanceof $expectedClass) {
            throw new RuntimeException("Expected {$expectedClass}, got " . $e::class . ": {$e->getMessage()}");
        }
        if ($expectedCode !== '' && !str_contains($e->getMessage(), $expectedCode)) {
            throw new RuntimeException("Expected message containing '{$expectedCode}', got '{$e->getMessage()}'");
        }
        return;
    }
    throw new RuntimeException("Expected exception containing '{$expectedCode}' was not thrown");
}

function p4FixtureKeypair(string $label): array
{
    $seed = hash('sha256', 'PHASE4_TEST_KEY:' . $label, true);
    $kp = sodium_crypto_sign_seed_keypair($seed);
    return [
        'secret' => bin2hex(sodium_crypto_sign_secretkey($kp)),
        'public' => bin2hex(sodium_crypto_sign_publickey($kp)),
    ];
}

function p4SamplePortableProof(): array
{
    $factRef = 'urn:smart-thesis:academic-fact:hmac-sha256:' . str_repeat('a', 64);
    $subjectRef = 'urn:smart-thesis:subject:hmac-sha256:' . str_repeat('b', 64);
    $canon = new Rfc8785Canonicalizer();
    $payload = [
        'academic_claims' => ['completion_status' => 'COMPLETED', 'track' => 'ACADEMIC_CREDENTIAL'],
        'academic_fact_ref' => $factRef,
        'academic_fact_type' => 'ACADEMIC_CREDENTIAL',
        'subject_ref' => $subjectRef,
    ];
    $payloadJson = $canon->canonicalize($payload);
    $leafHash = hash('sha256', $payloadJson);
    $sibling = str_repeat('c', 64);
    $rootHash = hash('sha256', hex2bin($leafHash) . hex2bin($sibling));

    return [
        'schema' => 'SmartThesis-Portable-Proof-V1',
        'exported_at' => '2026-11-21T09:00:00Z',
        'zero_pii_notice' => 'No personally identifiable information or internal database IDs appear.',
        'credential_status_at_export' => 'ACTIVE',
        'canonical_payload' => $payload,
        'canonical_payload_json' => $payloadJson,
        'merkle' => [
            'algorithm' => 'SHA-256-BINARY-ODD-DUPLICATE-NO-PREFIX',
            'leaf_hash' => $leafHash,
            'leaf_index' => 0,
            'path_depth' => 1,
            'root_hash' => $rootHash,
            'path' => [['direction' => 'right', 'sibling' => $sibling]],
            'solidity_verify_args' => [
                'root' => '0x' . $rootHash,
                'leaf' => '0x' . $leafHash,
                'proof' => ['0x' . $sibling],
                'index' => 0,
            ],
        ],
        'blockchain' => [
            'network' => 'sepolia',
            'chain_id' => 11155111,
            'contract_address' => '0x' . str_repeat('2', 40),
            'batch_id' => 7,
            'record_count' => 2,
            'tx_hash' => '0x' . str_repeat('1', 64),
            'block_number' => 7123456,
            'block_timestamp' => '2026-11-21T08:30:00Z',
            'evidence_class' => 'MEASURED_REAL_SEPOLIA',
        ],
    ];
}

echo "============================================================\n";
echo " SMART-THESIS: PHASE 4.3 TRUST INTEROPERABILITY TEST SUITE\n";
echo "============================================================\n\n";

p4Test('P4-01: Base58Btc & DidWebDocument build valid DID Core 1.0 JSON-LD and reject malformed inputs', function (): void {
    $rawZeroPrefixed = "\x00\x00\x01\xfe\x7f" . random_bytes(16);
    $encoded = Base58Btc::encode($rawZeroPrefixed);
    p4Assert(str_starts_with($encoded, '11'), 'Leading zero bytes must map to leading 1s');
    p4Assert(Base58Btc::decode($encoded) === $rawZeroPrefixed, 'Base58Btc must exact-roundtrip binary bytes');
    p4ExpectThrows(fn() => Base58Btc::decode('0OIl'), 'INVALID_BASE58BTC');

    $kp = p4FixtureKeypair('didweb');
    $multibase = DidWebDocument::ed25519PublicKeyToMultibase($kp['public']);
    p4Assert(str_starts_with($multibase, 'z6Mk'), 'Ed25519 multicodec multibase must start with z6Mk');
    p4Assert(DidWebDocument::multibaseToEd25519PublicKeyHex($multibase) === $kp['public'], 'Multibase round-trip failed');

    p4Assert(DidWebDocument::didFromDomain('verify.ctut.edu.vn:8443', ['trust', 'issuer']) === 'did:web:verify.ctut.edu.vn%3A8443:trust:issuer', 'did:web port/path encoding mismatch');
    p4ExpectThrows(fn() => DidWebDocument::didFromDomain('https://ctut.edu.vn'), 'INVALID_DID_WEB_DOMAIN');
    p4ExpectThrows(fn() => DidWebDocument::didFromDomain('ctut.edu.vn', ['..']), 'INVALID_DID_WEB_PATH');
    p4ExpectThrows(fn() => DidWebDocument::build('ctut.edu.vn', $kp['public'], 'key-1', 'http://insecure.local/status'), 'INVALID_HTTPS_STATUS_LIST_URL');

    $doc = DidWebDocument::build('verify.ctut.edu.vn', $kp['public'], 'key-1', 'https://verify.ctut.edu.vn/api/trust/status-list.php');
    p4Assert($doc['id'] === 'did:web:verify.ctut.edu.vn', 'DID id mismatch');
    p4Assert($doc['verificationMethod'][0]['type'] === 'Multikey', 'Multikey type expected');
    p4Assert($doc['verificationMethod'][0]['publicKeyMultibase'] === $multibase, 'Multikey value mismatch');
    p4Assert($doc['service'][0]['type'] === 'BitstringStatusListService', 'Status service entry missing');
});

p4Test('P4-02: W3cVerifiableCredentialV2 generates compliant W3C VC 2.0 JSON-LD with eddsa-jcs-2022 proof', function (): void {
    $kp = p4FixtureKeypair('vc2-issue');
    $signer = new ConfiguredEd25519CredentialSigner($kp['secret'], $kp['public']);
    $canon = new Rfc8785Canonicalizer();
    $portable = p4SamplePortableProof();

    $vc = W3cVerifiableCredentialV2::fromPortableProof(
        $portable,
        'did:web:verify.ctut.edu.vn',
        'CTUT University',
        'did:web:verify.ctut.edu.vn#key-1',
        'https://verify.ctut.edu.vn/api/trust/status-list.php',
        str_repeat('d', 64),
        $canon,
        $signer,
        '2026-11-21T09:10:00Z'
    );

    p4Assert($vc['@context'][0] === W3cVerifiableCredentialV2::CONTEXT_V2, 'VC 2.0 @context missing');
    p4Assert($vc['type'] === ['VerifiableCredential', 'AcademicCompletionCredential'], 'VC type array mismatch');
    p4Assert($vc['issuer']['id'] === 'did:web:verify.ctut.edu.vn', 'Issuer did:web mismatch');
    p4Assert($vc['credentialStatus']['type'] === 'BitstringStatusListEntry', 'credentialStatus type mismatch');
    p4Assert($vc['proof']['type'] === 'DataIntegrityProof', 'DataIntegrityProof missing');
    p4Assert($vc['proof']['cryptosuite'] === 'eddsa-jcs-2022', 'eddsa-jcs-2022 cryptosuite missing');
    p4Assert(str_starts_with($vc['proof']['proofValue'], 'z'), 'proofValue must be multibase z-prefixed');
    p4Assert($vc['evidence'][0]['merkle']['root_hash'] === $portable['merkle']['root_hash'], 'Evidence Merkle root mismatch');
});

p4Test('P4-03: W3cVerifiableCredentialV2 verifies valid signatures and rejects any tampered claim/evidence/proof', function (): void {
    $kp = p4FixtureKeypair('vc2-verify');
    $wrongKp = p4FixtureKeypair('vc2-wrong');
    $signer = new ConfiguredEd25519CredentialSigner($kp['secret'], $kp['public']);
    $canon = new Rfc8785Canonicalizer();

    $vc = W3cVerifiableCredentialV2::fromPortableProof(
        p4SamplePortableProof(),
        'did:web:verify.ctut.edu.vn',
        'CTUT University',
        'did:web:verify.ctut.edu.vn#key-1',
        'https://verify.ctut.edu.vn/api/trust/status-list.php',
        str_repeat('e', 64),
        $canon,
        $signer,
        '2026-11-21T09:10:00Z'
    );

    p4Assert(W3cVerifiableCredentialV2::verifyEddsaJcs2022($vc, $canon, $signer, $kp['public']) === true, 'Valid VC 2.0 failed verification');
    p4Assert(W3cVerifiableCredentialV2::verifyEddsaJcs2022($vc, $canon, $signer, $wrongKp['public']) === false, 'Wrong public key must fail verification');

    $tamperSubject = $vc;
    $tamperSubject['credentialSubject']['track'] = 'THESIS';
    p4Assert(W3cVerifiableCredentialV2::verifyEddsaJcs2022($tamperSubject, $canon, $signer, $kp['public']) === false, 'Tampered subject must fail');

    $tamperValidFrom = $vc;
    $tamperValidFrom['validFrom'] = '2026-11-22T09:10:00Z';
    p4Assert(W3cVerifiableCredentialV2::verifyEddsaJcs2022($tamperValidFrom, $canon, $signer, $kp['public']) === false, 'Tampered validFrom must fail');

    $tamperStatus = $vc;
    $tamperStatus['credentialStatus']['statusListIndex'] = '99';
    p4Assert(W3cVerifiableCredentialV2::verifyEddsaJcs2022($tamperStatus, $canon, $signer, $kp['public']) === false, 'Tampered credentialStatus must fail');

    $tamperEvidence = $vc;
    $tamperEvidence['evidence'][0]['blockchain']['batch_id'] = 999;
    p4Assert(W3cVerifiableCredentialV2::verifyEddsaJcs2022($tamperEvidence, $canon, $signer, $kp['public']) === false, 'Tampered evidence must fail');

    $tamperProof = $vc;
    $lastChar = substr($vc['proof']['proofValue'], -1);
    $tamperProof['proof']['proofValue'] = substr($vc['proof']['proofValue'], 0, -1) . ($lastChar === '1' ? '2' : '1');
    p4Assert(W3cVerifiableCredentialV2::verifyEddsaJcs2022($tamperProof, $canon, $signer, $kp['public']) === false, 'Tampered proofValue must fail');
});

p4Test('P4-04: W3cVerifiableCredentialV2 strictly blocks PII fields prior to signing', function (): void {
    $kp = p4FixtureKeypair('vc2-pii');
    $signer = new ConfiguredEd25519CredentialSigner($kp['secret'], $kp['public']);
    $canon = new Rfc8785Canonicalizer();

    foreach (['student_name', 'student_id', 'email', 'gpa', 'final_score'] as $piiKey) {
        $bad = p4SamplePortableProof();
        $bad['canonical_payload'][$piiKey] = 'SECRET';
        p4ExpectThrows(
            fn() => W3cVerifiableCredentialV2::fromPortableProof(
                $bad,
                'did:web:verify.ctut.edu.vn',
                'CTUT',
                'did:web:verify.ctut.edu.vn#key-1',
                'https://verify.ctut.edu.vn/api/trust/status-list.php',
                str_repeat('f', 64),
                $canon,
                $signer
            ),
            'VC_PII_FIELD_REJECTED',
            DomainException::class
        );
    }
});

p4Test('P4-05: BitstringStatusList encodes >=131072 bits accurately and supports eddsa-jcs-2022 signing', function (): void {
    $revokedToken = str_repeat('1', 64);
    $activeToken = str_repeat('2', 64);
    $revokedIdx = BitstringStatusList::indexForOpaqueRef($revokedToken);
    $activeIdx = BitstringStatusList::indexForOpaqueRef($activeToken);
    p4Assert($revokedIdx !== $activeIdx, 'Distinct opaque tokens should map to distinct sample slots');
    p4Assert($revokedIdx === BitstringStatusList::indexForOpaqueRef($revokedToken), 'Status index mapping must be deterministic');

    $encoded = BitstringStatusList::encodeRevokedIndices([$revokedIdx, 0, BitstringStatusList::MIN_BIT_LENGTH - 1]);
    p4Assert(str_starts_with($encoded, 'u'), 'Bitstring encodedList must use base64url multibase u prefix');
    p4Assert(BitstringStatusList::isRevoked($encoded, $revokedIdx) === true, 'Revoked bit must be 1');
    p4Assert(BitstringStatusList::isRevoked($encoded, 0) === true, 'Boundary index 0 bit must be 1');
    p4Assert(BitstringStatusList::isRevoked($encoded, BitstringStatusList::MIN_BIT_LENGTH - 1) === true, 'Upper boundary bit must be 1');
    p4Assert(BitstringStatusList::isRevoked($encoded, $activeIdx) === false, 'Active bit must be 0');

    p4ExpectThrows(fn() => BitstringStatusList::isRevoked($encoded, BitstringStatusList::MIN_BIT_LENGTH), 'STATUS_LIST_INDEX_OUT_OF_RANGE');
    p4ExpectThrows(fn() => BitstringStatusList::encodeRevokedIndices([BitstringStatusList::MIN_BIT_LENGTH]), 'STATUS_LIST_INDEX_OUT_OF_RANGE');
    p4ExpectThrows(fn() => BitstringStatusList::isRevoked('xInvalid', 0), 'INVALID_ENCODED_STATUS_LIST');

    $kp = p4FixtureKeypair('status-list');
    $signer = new ConfiguredEd25519CredentialSigner($kp['secret'], $kp['public']);
    $canon = new Rfc8785Canonicalizer();
    $cred = BitstringStatusList::buildCredential(
        'https://verify.ctut.edu.vn/api/trust/status-list.php',
        'did:web:verify.ctut.edu.vn',
        $encoded,
        '2026-11-21T09:15:00Z'
    );
    $signed = W3cVerifiableCredentialV2::signEddsaJcs2022($cred, 'did:web:verify.ctut.edu.vn#key-1', '2026-11-21T09:15:00Z', $canon, $signer);
    p4Assert(W3cVerifiableCredentialV2::verifyEddsaJcs2022($signed, $canon, $signer, $kp['public']) === true, 'Signed BitstringStatusListCredential failed verification');
});

p4Test('P4-06: FailoverRfc3161Provider fails over offline to healthy secondary TSA and fails closed when all fail', function (): void {
    $imprint = hash('sha256', 'phase4-tsa-test');
    $failingPrimary = new class implements TrustedTimestampPortInterface {
        public function timestampSha256(string $messageImprintHex, string $targetVersion): TimestampEvidence
        {
            throw new TimestampVerificationException('TSA_TRANSPORT_FAILED');
        }
        public function verifyResponseDer(string $rawResponseDer, string $expectedMessageImprintHex): bool
        {
            return false;
        }
    };
    $healthySecondary = new class implements TrustedTimestampPortInterface {
        public function timestampSha256(string $messageImprintHex, string $targetVersion): TimestampEvidence
        {
            return new TimestampEvidence(
                $targetVersion,
                'sha256',
                $messageImprintHex,
                '0x1234',
                'granted',
                '1.2.3.4',
                '2026-11-21T09:20:00Z',
                'CN=SecondaryMockTSA',
                str_repeat('A', 64),
                base64_encode('MOCK_DER'),
                'OpenSSL 3.0',
                TimestampVerificationStatus::VERIFIED
            );
        }
        public function verifyResponseDer(string $rawResponseDer, string $expectedMessageImprintHex): bool
        {
            return $rawResponseDer === 'MOCK_DER' && strlen($expectedMessageImprintHex) === 64;
        }
    };

    $failover = new FailoverRfc3161Provider(['primary' => $failingPrimary, 'secondary' => $healthySecondary]);
    $evidence = $failover->timestampSha256($imprint, TimestampTarget::TARGET_VERSION_V1);
    p4Assert($evidence->tsaSubject === 'CN=SecondaryMockTSA', 'Did not fail over to healthy secondary TSA');
    p4Assert($failover->getLastSuccessfulProvider() === 'secondary', 'Last successful provider mismatch');
    $log = $failover->getLastAttemptLog();
    p4Assert(count($log) === 2 && $log[0]['status'] === 'FAILED' && $log[0]['error_code'] === 'TSA_TRANSPORT_FAILED' && $log[1]['status'] === 'OK', 'Attempt log mismatch');
    p4Assert($failover->verifyResponseDer('MOCK_DER', $imprint) === true, 'Cross-provider verifyResponseDer must pass');
    p4Assert($failover->verifyResponseDer('TAMPERED', $imprint) === false, 'Invalid DER must fail verification');

    $allFailing = new FailoverRfc3161Provider(['primary' => $failingPrimary, 'backup' => $failingPrimary]);
    p4ExpectThrows(fn() => $allFailing->timestampSha256($imprint, TimestampTarget::TARGET_VERSION_V1), 'TSA_ALL_PROVIDERS_UNAVAILABLE', TimestampVerificationException::class);
});

p4Test('P4-07: FailoverRfc3161Provider parses JSON and comma failover configs and enforces HTTPS + CA anchors', function () use (&$tempDirs): void {
    $dir = sys_get_temp_dir() . '/p4-tsa-' . bin2hex(random_bytes(5));
    mkdir($dir, 0700, true);
    $tempDirs[] = $dir;
    $ca1 = $dir . '/ca1.pem';
    $ca2 = $dir . '/ca2.pem';
    file_put_contents($ca1, 'DUMMY_PEM_1');
    file_put_contents($ca2, 'DUMMY_PEM_2');

    $env1 = [
        'TSA_URL' => 'https://tsa1.example.test/tsr',
        'TSA_TRUST_ANCHORS' => $ca1,
        'TSA_FAILOVER_URLS' => 'https://tsa2.example.test/tsr, https://tsa3.example.test/tsr',
        'TSA_FAILOVER_TRUST_ANCHORS' => "{$ca1}, {$ca2}",
    ];
    $cfgs1 = FailoverRfc3161Provider::parseProviderConfigsFromEnvironment(fn(string $k): string => $env1[$k] ?? '');
    p4Assert(count($cfgs1) === 3 && $cfgs1[1]['url'] === 'https://tsa2.example.test/tsr' && $cfgs1[2]['trust_anchors'] === $ca2, 'Comma failover config parsing failed');

    $envJson = [
        'TSA_PROVIDERS_JSON' => json_encode([
            ['name' => 'vn-tsa', 'url' => 'https://tsa.vn.test/tsr', 'trust_anchors' => $ca1],
            ['name' => 'eu-tsa', 'url' => 'https://tsa.eu.test/tsr', 'trust_anchors' => $ca2],
        ], JSON_THROW_ON_ERROR),
    ];
    $cfgs2 = FailoverRfc3161Provider::parseProviderConfigsFromEnvironment(fn(string $k): string => $envJson[$k] ?? '');
    p4Assert(count($cfgs2) === 2 && $cfgs2[0]['name'] === 'vn-tsa' && $cfgs2[1]['name'] === 'eu-tsa', 'JSON failover config parsing failed');

    $badHttp = ['TSA_URL' => 'http://plain.tsa.test/tsr', 'TSA_TRUST_ANCHORS' => $ca1];
    p4ExpectThrows(fn() => FailoverRfc3161Provider::parseProviderConfigsFromEnvironment(fn(string $k): string => $badHttp[$k] ?? ''), 'TSA_PROVIDER_HTTPS_REQUIRED');

    $badAnchor = ['TSA_URL' => 'https://tsa.test/tsr', 'TSA_TRUST_ANCHORS' => $dir . '/missing.pem'];
    p4ExpectThrows(fn() => FailoverRfc3161Provider::parseProviderConfigsFromEnvironment(fn(string $k): string => $badAnchor[$k] ?? ''), 'TSA_TRUST_ANCHORS_UNREADABLE');
});

p4Test('P4-08: EvmNetworkProfile & MultiNetworkEvmAdapter enforce L2/Sepolia chain isolation and mainnet guard', function () use (&$tempDirs): void {
    $dir = sys_get_temp_dir() . '/p4-evm-' . bin2hex(random_bytes(5));
    $tempDirs[] = $dir;
    $repo = new FileAnchorEvidenceRepository($dir);

    $baseSepolia = EvmNetworkProfile::fromName('base_sepolia');
    p4Assert($baseSepolia->chainId === 84532 && $baseSepolia->tier === EvmNetworkProfile::TIER_PUBLIC_L2_TESTNET, 'base_sepolia profile mismatch');
    p4Assert(EvmNetworkProfile::fromChainId(421614)->name === 'arbitrum_sepolia', 'arbitrum_sepolia chainId lookup failed');
    p4Assert(str_starts_with($baseSepolia->explorerTxUrl('0x' . str_repeat('a', 64)), 'https://sepolia.basescan.org/tx/0x'), 'Explorer URL mismatch');
    p4ExpectThrows(fn() => $baseSepolia->explorerTxUrl('javascript:alert(1)'), 'INVALID_TX_HASH');
    p4ExpectThrows(fn() => EvmNetworkProfile::fromName('unknown_net'), 'UNSUPPORTED_EVM_NETWORK_PROFILE');

    $root = hash('sha256', 'l2-root');
    $repo->saveBatch(10, ['batch_id' => 10, 'root' => $root, 'record_count' => 2, 'finalized_gate' => true, 'canonical_payloads' => []]);

    $mockEvidence = fn(array $req): array => [
        'status' => 'VERIFIED_ON_CHAIN',
        'network' => 'base_sepolia',
        'chain_id' => 84532,
        'batch_id' => $req['batch_id'],
        'record_count' => $req['record_count'],
        'merkle_root' => '0x' . $req['root'],
        'read_back_root' => '0x' . $req['root'],
        'root_match' => true,
        'batch_match' => true,
        'event_verified' => true,
        'tx_hash' => '0x' . str_repeat('4', 64),
        'contract_address' => '0x' . str_repeat('5', 40),
        'block_number' => 98765,
        'block_hash' => '0x' . str_repeat('6', 64),
        'receipt_status' => 1,
        'gas_used' => '45437',
        'block_timestamp' => '2026-11-21T09:25:00Z',
        'evidence_class' => 'MEASURED_REAL_BASE_SEPOLIA',
    ];

    $adapter = new MultiNetworkEvmAdapter($repo, $baseSepolia, $mockEvidence);
    $rec = $adapter->anchorRoot($root, 10, 2);
    p4Assert($rec->getNetwork() === 'base_sepolia' && $adapter->verifyRoot($root) === true, 'base_sepolia anchor & verify failed');

    $wrongChainAdapter = new MultiNetworkEvmAdapter($repo, EvmNetworkProfile::fromName('polygon_amoy'), $mockEvidence);
    p4ExpectThrows(fn() => $wrongChainAdapter->verifyRoot($root), 'CHAIN_MISMATCH', RuntimeException::class);

    $simAdapter = new MultiNetworkEvmAdapter($repo, $baseSepolia, fn(array $r): array => array_replace($mockEvidence($r), ['evidence_class' => 'SIMULATION']));
    p4ExpectThrows(fn() => $simAdapter->verifyRoot($root), 'CHAIN_MISMATCH', RuntimeException::class);

    $mainnetAdapter = new MultiNetworkEvmAdapter($repo, EvmNetworkProfile::fromName('base_mainnet'), $mockEvidence, false);
    p4ExpectThrows(fn() => $mainnetAdapter->anchorRoot($root, 10, 2), 'MAINNET_ANCHORING_NOT_AUTHORIZED', RuntimeException::class);
});

p4Test('P4-09: New Trust Domain models remain 100% infrastructure-pure', function (): void {
    $domainFiles = [
        dirname(__DIR__) . '/modules/Trust/Domain/Model/Base58Btc.php',
        dirname(__DIR__) . '/modules/Trust/Domain/Model/DidWebDocument.php',
        dirname(__DIR__) . '/modules/Trust/Domain/Model/BitstringStatusList.php',
        dirname(__DIR__) . '/modules/Trust/Domain/Model/W3cVerifiableCredentialV2.php',
        dirname(__DIR__) . '/modules/Trust/Domain/Model/EvmNetworkProfile.php',
    ];
    foreach ($domainFiles as $file) {
        p4Assert(is_file($file), "Missing Domain file {$file}");
        $code = '';
        foreach (token_get_all((string) file_get_contents($file)) as $tok) {
            if (is_array($tok) && in_array($tok[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $code .= is_array($tok) ? $tok[1] : $tok;
        }
        foreach (['PDO', '$_GET', '$_POST', '$_SESSION', 'header(', 'http_response_code(', '\\Infrastructure\\', '\\Presentation\\'] as $forbidden) {
            p4Assert(!str_contains($code, $forbidden), basename($file) . " contains forbidden reference '{$forbidden}'");
        }
    }
});

p4Test('P4-10: Approved QĐ 369/QĐ-ĐHKTCN (4.1) & BM 2.1 (4.2) policies are active while forged/ambiguous candidates fail closed', function (): void {
    $resolver = new GradingPolicyResolver();
    $defaultApproved = $resolver->resolve(['round_id' => 1]);
    p4Assert($defaultApproved['status'] === 'POLICY_APPROVED' && $defaultApproved['policy_id'] === 'CTUT-QD369-BM25', 'Default QĐ 369 policy must resolve approved');

    $forged = $resolver->resolve(['round_id' => 1], [['policy_id' => '339', 'version' => 'draft', 'source_hash' => str_repeat('a', 64), 'OFFICIAL_CONFIRMED' => true]]);
    p4Assert($forged['status'] === 'POLICY_PENDING' && $forged['reason'] === 'BLOCKED_AUTHORITY' && $forged['total'] === null, 'Forged policy candidate must fail closed as POLICY_PENDING');

    $ambig = $resolver->resolve(['round_id' => 1], [
        ['policy_id' => '339', 'version' => 'art9', 'source_hash' => str_repeat('a', 64)],
        ['policy_id' => '339', 'version' => 'bm25', 'source_hash' => str_repeat('b', 64)],
    ]);
    p4Assert($ambig['status'] === 'POLICY_AMBIGUOUS' && $ambig['reason'] === 'BLOCKED_AUTHORITY', 'POLICY_AMBIGUOUS lock broken');

    $bulkCode = (string) file_get_contents(dirname(__DIR__) . '/api/export_bulk.php');
    p4Assert(!str_contains($bulkCode, 'SOURCE_TEMPLATE_REQUIRED') && str_contains($bulkCode, 'generateCouncilListBM21'), 'BM 2.1 export must be unlocked via DocumentGeneratorService');
});

p4Test('P4-11: Public DID/StatusList APIs & Opt-In Sharing UI enforce bootstrap, headers, method guards, and ACTIVE-only scope', function (): void {
    $didApi = (string) file_get_contents(dirname(__DIR__) . '/api/trust/did.php');
    $statusApi = (string) file_get_contents(dirname(__DIR__) . '/api/trust/status-list.php');
    foreach (['did.php' => $didApi, 'status-list.php' => $statusApi] as $name => $code) {
        p4Assert(str_contains($code, "bootstrap.php"), "{$name} missing bootstrap.php");
        p4Assert(str_contains($code, "X-Content-Type-Options: nosniff"), "{$name} missing nosniff");
        p4Assert(str_contains($code, "Referrer-Policy: no-referrer"), "{$name} missing Referrer-Policy");
        p4Assert(str_contains($code, "http_response_code(405)"), "{$name} missing 405 method guard");
        p4Assert(str_contains($code, "http_response_code(503)"), "{$name} missing fail-closed 503");
    }

    $verifyPage = (string) file_get_contents(dirname(__DIR__) . '/verify-academic-credential.php');
    p4Assert(str_contains($verifyPage, "exportPublicW3cVc2") && str_contains($verifyPage, "download=vc2") && str_contains($verifyPage, "application/vc+ld+json"), 'Public VC 2.0 export endpoint wiring missing');

    $credPage = (string) file_get_contents(dirname(__DIR__) . '/student/academic-credential.php');
    $activeGatePos = strpos($credPage, "\$c['status'] === 'ACTIVE'");
    $copyBtnPos = strpos($credPage, 'data-copy-verify-url=');
    $ifEndPos = $activeGatePos !== false ? strpos($credPage, '<?php endif; ?>', strpos($credPage, '<?php if ($isChainVerified): ?>', $activeGatePos) + 1) : false;
    p4Assert($activeGatePos !== false && $copyBtnPos !== false && $copyBtnPos > $activeGatePos, 'Opt-in copy link must live inside ACTIVE credential branch');
});

echo "\n============================================================\n";
echo "PHASE 4.3 TRUST INTEROP RESULTS: {$passed}/{$total} PASS, {$failed} FAIL\n";
echo "============================================================\n";
exit($failed === 0 ? 0 : 1);
