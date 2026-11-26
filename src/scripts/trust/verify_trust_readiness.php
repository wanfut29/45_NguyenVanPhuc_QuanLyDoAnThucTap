<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once dirname(__DIR__, 2) . '/bootstrap.php';
require_once __DIR__ . '/sepolia_preflight.php';

use SmartThesis\Modules\Trust\Domain\Model\DidWebDocument;
use SmartThesis\Modules\Trust\Domain\Model\EvmNetworkProfile;
use SmartThesis\Modules\Trust\Domain\Model\MerkleProof;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Persistence\FileAnchorEvidenceRepository;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
use SmartThesis\Modules\Trust\Infrastructure\Timestamp\CurlRfc3161Transport;
use SmartThesis\Modules\Trust\Infrastructure\Timestamp\FailoverRfc3161Provider;

$options = getopt('', ['batch-dir:']);
$repoRoot = dirname(__DIR__, 3);
$batchDir = (string)($options['batch-dir'] ?? (getenv('TRUST_ANCHOR_EVIDENCE_DIR') ?: ''));

// 1. Ed25519 signer readiness (zero key bytes ever emitted)
$secretHex = (string)(getenv('TRUST_SIGNER_PRIVATE_KEY') ?: (getenv('TRUST_ED25519_SECRET_KEY_HEX') ?: ''));
$publicHex = (string)(getenv('TRUST_SIGNER_PUBLIC_KEY') ?: (getenv('TRUST_ED25519_PUBLIC_KEY_HEX') ?: ''));
$refKey = (string)(getenv('TRUST_CREDENTIAL_REFERENCE_KEY') ?: '');
$ed25519Status = 'UNCONFIGURED';
$ed25519Detail = null;
if ($secretHex !== '' && $publicHex !== '') {
    try {
        $signer = new ConfiguredEd25519CredentialSigner($secretHex, $publicHex);
        $sig = $signer->sign('trust-readiness-self-check');
        $ok = $signer->verify('trust-readiness-self-check', $sig);
        $ed25519Status = ($ok && strlen($refKey) >= 32) ? 'READY' : ($ok ? 'MISSING_REFERENCE_KEY' : 'VERIFY_FAILED');
    } catch (Throwable $e) {
        $ed25519Status = 'INVALID_CONFIGURATION';
        $ed25519Detail = $e->getMessage();
    }
}

// 2. RFC 8785 canonicalizer self-check
$canonStatus = 'FAILED';
try {
    $canon = new Rfc8785Canonicalizer();
    $a = $canon->canonicalize(['b' => 2, 'a' => 'Tiếng Việt']);
    $b = $canon->canonicalize(['a' => 'Tiếng Việt', 'b' => 2]);
    if ($a === $b && hash('sha256', $a) === $canon->hash(['b' => 2, 'a' => 'Tiếng Việt'])) {
        $canonStatus = 'READY';
    }
} catch (Throwable) {
    $canonStatus = 'FAILED';
}

// 3. RFC 3161 TSA configuration check (zero network calls)
$tsaUrl = (string)(getenv('TSA_URL') ?: 'https://freetsa.org/tsr');
$defaultAnchors = $repoRoot . '/src/tests/fixtures/freetsa/cacert.pem';
if (!is_file($defaultAnchors) || !is_readable($defaultAnchors)) {
    foreach (['/twin-storage/tsa-public/ca.crt', '/etc/ssl/certs/ca-certificates.crt'] as $sysCa) {
        if (is_file($sysCa) && is_readable($sysCa)) {
            $defaultAnchors = $sysCa;
            break;
        }
    }
}
$tsaAnchors = (string)(getenv('TSA_TRUST_ANCHORS') ?: $defaultAnchors);
$tsaCaBundle = getenv('TSA_TLS_CA_BUNDLE') ?: null;
$tsaStatus = 'UNAVAILABLE';
$tsaReason = null;
try {
    new CurlRfc3161Transport($tsaUrl, is_string($tsaCaBundle) && $tsaCaBundle !== '' ? $tsaCaBundle : null);
    if (is_file($tsaAnchors) && is_readable($tsaAnchors)) {
        $tsaStatus = 'READY';
    } else {
        $tsaStatus = 'ANCHOR_UNCONFIGURED';
        $tsaReason = 'TSA_TRUST_ANCHORS_MISSING';
    }
} catch (Throwable $e) {
    $tsaReason = $e->getMessage();
}

// 4. Sepolia toolchain & offline anchor store verification
$signingToolReady = tr04SigningToolAvailable($repoRoot);
$batchesChecked = 0;
$batchesValid = 0;
$batchesFailed = 0;
$piiLeaksDetected = 0;
$storeStatus = 'NOT_CONFIGURED';
$forbiddenPiiFields = ['student_name', 'student_id', 'email', 'phone', 'gpa', 'private_key', 'raw_transaction'];

if ($batchDir !== '') {
    try {
        $repo = new FileAnchorEvidenceRepository($batchDir);
        $batchFiles = glob($batchDir . '/batch-*.json') ?: [];
        foreach ($batchFiles as $file) {
            if (preg_match('/batch-(\d+)\.json$/', basename($file), $m)) {
                $batchesChecked++;
                $batchData = $repo->loadBatch((int)$m[1]);
                if (!is_array($batchData)) {
                    $batchesFailed++;
                    continue;
                }
                $jsonText = json_encode($batchData, JSON_UNESCAPED_UNICODE) ?: '';
                foreach ($forbiddenPiiFields as $badField) {
                    if (str_contains($jsonText, $badField)) {
                        $piiLeaksDetected++;
                    }
                }
                $proofs = $batchData['proofs'] ?? [];
                $allProofsValid = is_array($proofs) && count($proofs) > 0;
                if ($allProofsValid) {
                    foreach ($proofs as $p) {
                        $mp = new MerkleProof(
                            (string)($p['leaf_hash'] ?? ''),
                            (string)($p['root_hash'] ?? ''),
                            is_array($p['path'] ?? null) ? $p['path'] : [],
                            (int)($p['leaf_index'] ?? -1)
                        );
                        if (!$mp->verify() || $mp->toArray()['root_hash'] !== ($batchData['root'] ?? '')) {
                            $allProofsValid = false;
                            break;
                        }
                    }
                }
                if ($allProofsValid && $piiLeaksDetected === 0) {
                    $batchesValid++;
                } else {
                    $batchesFailed++;
                }
            }
        }
        $storeStatus = $batchesFailed === 0 && $piiLeaksDetected === 0 ? 'READY' : 'EVIDENCE_TAMPERED_OR_INVALID';
    } catch (Throwable $e) {
        $storeStatus = 'INVALID_EVIDENCE_DIR';
    }
}

$report = [
    'execution' => 'READ_ONLY_TRUST_READINESS',
    'external_requests' => 0,
    'ed25519_signer' => [
        'status' => $ed25519Status,
        'reference_key_configured' => strlen($refKey) >= 32,
        'detail' => $ed25519Detail,
    ],
    'rfc8785_canonicalizer' => [
        'status' => $canonStatus,
    ],
    'rfc3161_tsa' => [
        'status' => $tsaStatus,
        'https_enforced' => str_starts_with(strtolower($tsaUrl), 'https://'),
        'anchors_readable' => is_file($tsaAnchors) && is_readable($tsaAnchors),
        'reason' => $tsaReason,
    ],
    'did_web' => (static function () use ($publicHex): array {
        $domain = trim((string) (getenv('TRUST_DID_WEB_DOMAIN') ?: 'smart-thesis.edu.vn'));
        try {
            $did = DidWebDocument::didFromDomain($domain);
        } catch (Throwable) {
            $did = null;
        }
        $multibaseReady = false;
        if (preg_match('/^[a-fA-F0-9]{64}$/D', $publicHex) === 1 && $did !== null) {
            try {
                DidWebDocument::ed25519PublicKeyToMultibase($publicHex);
                $multibaseReady = true;
            } catch (Throwable) {
                $multibaseReady = false;
            }
        }
        return [
            'domain' => $domain,
            'did' => $did,
            'public_key_multibase_ready' => $multibaseReady,
            'status' => $multibaseReady ? 'READY' : 'SIGNER_UNCONFIGURED',
        ];
    })(),
    'multi_tsa' => (static function (): array {
        try {
            $configs = FailoverRfc3161Provider::parseProviderConfigsFromEnvironment();
            $names = array_column($configs, 'name');
            return [
                'provider_count' => count($configs),
                'provider_names' => $names,
                'status' => count($configs) > 1 ? 'MULTI_TSA_READY' : 'SINGLE_TSA_READY',
            ];
        } catch (Throwable $e) {
            return [
                'provider_count' => 0,
                'provider_names' => [],
                'status' => 'ANCHOR_UNCONFIGURED',
                'reason' => $e->getMessage(),
            ];
        }
    })(),
    'evm_network_profile' => (static function (): array {
        $requested = trim((string) (getenv('TRUST_EVM_NETWORK') ?: 'sepolia'));
        $allowMainnet = strtolower(trim((string) (getenv('TRUST_ALLOW_MAINNET') ?: ''))) === 'true';
        try {
            $profile = EvmNetworkProfile::fromName($requested);
            return [
                'active_network' => $profile->name,
                'chain_id' => $profile->chainId,
                'tier' => $profile->tier,
                'mainnet_guard' => ($profile->mainnet && !$allowMainnet) ? 'LOCKED' : ($profile->mainnet ? 'AUTHORIZED' : 'TESTNET_UNLOCKED'),
                'available_profiles' => array_keys(EvmNetworkProfile::all()),
            ];
        } catch (Throwable $e) {
            return [
                'active_network' => $requested,
                'chain_id' => null,
                'tier' => 'INVALID',
                'mainnet_guard' => 'LOCKED',
                'available_profiles' => array_keys(EvmNetworkProfile::all()),
                'reason' => $e->getMessage(),
            ];
        }
    })(),
    'sepolia_anchor_store' => [
        'status' => $storeStatus,
        'signing_tool_available' => $signingToolReady,
        'rpc_configured' => (string)(getenv('SEPOLIA_RPC_URL') ?: '') !== '',
        'contract_configured' => (bool)preg_match('/^0x[a-fA-F0-9]{40}$/D', (string)(getenv('SEPOLIA_CONTRACT_ADDRESS') ?: getenv('ANCHOR_CONTRACT_ADDRESS') ?: '')),
        'batches_checked' => $batchesChecked,
        'batches_valid' => $batchesValid,
        'batches_failed' => $batchesFailed,
        'pii_leaks_detected' => $piiLeaksDetected,
    ],
];

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
$hardFailure = $canonStatus !== 'READY' || $tsaStatus === 'UNAVAILABLE' || !$signingToolReady || $batchesFailed > 0 || $piiLeaksDetected > 0;
exit($hardFailure ? 1 : 0);
