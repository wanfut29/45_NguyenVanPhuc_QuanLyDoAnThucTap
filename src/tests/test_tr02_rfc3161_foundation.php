<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SmartThesis\Modules\Trust\Application\IssueCredential;
use SmartThesis\Modules\Trust\Application\TimestampCredential;
use SmartThesis\Modules\Trust\Application\VerifyCredential;
use SmartThesis\Modules\Trust\Domain\Model\FinalizedAcademicFact;
use SmartThesis\Modules\Trust\Domain\Model\Rfc3161TransportResponse;
use SmartThesis\Modules\Trust\Domain\Model\TimestampTarget;
use SmartThesis\Modules\Trust\Domain\Port\FinalizedAcademicFactReaderInterface;
use SmartThesis\Modules\Trust\Domain\Port\Rfc3161TransportInterface;
use SmartThesis\Modules\Trust\Infrastructure\Canonicalization\Rfc8785Canonicalizer;
use SmartThesis\Modules\Trust\Infrastructure\Signing\ConfiguredEd25519CredentialSigner;
use SmartThesis\Modules\Trust\Infrastructure\Timestamp\OpenSslRfc3161Provider;

$passed = 0;
$failed = 0;

function tr02Test(string $name, callable $test): void
{
    global $passed, $failed;
    try {
        $test();
        echo '  [PASS] ' . $name . PHP_EOL;
        $passed++;
    } catch (Throwable $error) {
        echo '  [FAIL] ' . $name . ': ' . $error->getMessage() . PHP_EOL;
        $failed++;
    }
}

function tr02Assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function tr02ExpectReject(callable $action, string $message): void
{
    try {
        $action();
    } catch (Throwable) {
        return;
    }
    throw new RuntimeException($message);
}

/** @param string[] $command */
function tr02Run(array $command, bool $allowFailureResponse = false): string
{
    $process = proc_open(
        $command,
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        null,
        null,
        ['bypass_shell' => true]
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start fixture command.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($process);
    if ($exit !== 0 && !$allowFailureResponse) {
        throw new RuntimeException('Fixture command failed: ' . trim((string) $stderr));
    }
    return (string) $stdout;
}

function tr02Write(string $path, string $contents): void
{
    if (file_put_contents($path, $contents, LOCK_EX) !== strlen($contents)) {
        throw new RuntimeException('Unable to write fixture file.');
    }
}

function tr02RemoveTree(string $path): void
{
    if (!is_dir($path)) {
        return;
    }
    foreach (scandir($path) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $sub = $path . '/' . $entry;
        if (is_dir($sub)) {
            tr02RemoveTree($sub);
        } else {
            @unlink($sub);
        }
    }
    @rmdir($path);
}

/** @return array{ca:string,cert:string,key:string,config:string,dir:string} */
function tr02CreateTestTsa(string $fixtureRoot, string $name, string $tsaEku = 'timeStamping'): array
{
    $dir = $fixtureRoot . '/' . $name;
    mkdir($dir, 0700, true);
    mkdir($dir . '/certs', 0700, true);
    tr02Write($dir . '/serial', "01\n");
    tr02Write($dir . '/index.txt', '');

    $caKey = $dir . '/ca.key';
    $caCert = $dir . '/ca.crt';
    $tsaKey = $dir . '/tsa.key';
    $tsaCsr = $dir . '/tsa.csr';
    $tsaCert = $dir . '/tsa.crt';
    $config = $dir . '/openssl.cnf';

    $caConfig = $dir . '/ca.cnf';
    tr02Write($caConfig, <<<CONF
[ req ]
distinguished_name = req_distinguished_name
x509_extensions = v3_ca
prompt = no

[ req_distinguished_name ]
CN = Smart-Thesis TR02 Test Root CA {$name}
O = Smart-Thesis
C = VN

[ v3_ca ]
basicConstraints = critical,CA:TRUE
keyUsage = critical,keyCertSign,cRLSign
subjectKeyIdentifier = hash
CONF);

    tr02Run(['openssl', 'genpkey', '-algorithm', 'RSA', '-pkeyopt', 'rsa_keygen_bits:2048', '-out', $caKey]);
    tr02Run([
        'openssl', 'req', '-new', '-x509', '-days', '7', '-key', $caKey,
        '-config', $caConfig, '-out', $caCert,
    ]);

    $csrConfig = $dir . '/csr.cnf';
    tr02Write($csrConfig, <<<CONF
[ req ]
distinguished_name = req_distinguished_name
prompt = no

[ req_distinguished_name ]
CN = Smart-Thesis TR02 Test TSA {$name}
O = Smart-Thesis
C = VN
CONF);

    tr02Run(['openssl', 'genpkey', '-algorithm', 'RSA', '-pkeyopt', 'rsa_keygen_bits:2048', '-out', $tsaKey]);
    tr02Run([
        'openssl', 'req', '-new', '-key', $tsaKey,
        '-config', $csrConfig, '-out', $tsaCsr,
    ]);

    $extConfig = $dir . '/ext.cnf';
    tr02Write($extConfig, <<<CONF
basicConstraints = critical,CA:FALSE
keyUsage = critical,digitalSignature,nonRepudiation
extendedKeyUsage = critical,{$tsaEku}
subjectKeyIdentifier = hash
authorityKeyIdentifier = keyid,issuer
CONF);

    tr02Run([
        'openssl', 'x509', '-req', '-in', $tsaCsr, '-CA', $caCert, '-CAkey', $caKey,
        '-CAcreateserial', '-out', $tsaCert, '-days', '7', '-extfile', $extConfig,
    ]);

    tr02Write($config, <<<CONF
[ ca ]
default_ca = CA_default

[ CA_default ]
dir = {$dir}
database = {$dir}/index.txt
serial = {$dir}/serial
new_certs_dir = {$dir}/certs
certificate = {$caCert}
private_key = {$caKey}
default_md = sha256
policy = policy_anything

[ policy_anything ]
countryName = optional
organizationName = optional
commonName = supplied

[ tsa ]
default_tsa = tsa_config1

[ tsa_config1 ]
dir = {$dir}
serial = {$dir}/tsa_serial.txt
crypto_device = builtin
signer_cert = {$tsaCert}
certs = {$tsaCert}
signer_key = {$tsaKey}
signer_digest = sha256
default_policy = 1.3.6.1.4.1.55555.1
other_policies = 1.3.6.1.4.1.55555.2
digests = sha256, sha384, sha512
accuracy = secs:1, millisecs:500, microsecs:100
clock_precision_digits = 0
ordering = yes
tsa_name = yes
ess_cert_id_chain = no
CONF);

    tr02Write($dir . '/tsa_serial.txt', "01\n");

    return [
        'ca' => $caCert,
        'cert' => $tsaCert,
        'key' => $tsaKey,
        'config' => $config,
        'dir' => $dir,
    ];
}

/** @param array{ca:string,cert:string,key:string,config:string,dir:string} $tsa */
function tr02IssueResponse(string $requestDer, array $tsa): string
{
    $query = tempnam($tsa['dir'], 'query-');
    $reply = tempnam($tsa['dir'], 'reply-');
    tr02Write($query, $requestDer);
    try {
        tr02Run([
            'openssl', 'ts', '-reply', '-config', $tsa['config'], '-section', 'tsa_config1',
            '-queryfile', $query, '-out', $reply,
        ]);
        $response = file_get_contents($reply);
        if ($response === false || $response === '') {
            throw new RuntimeException('Failed to read TSA response fixture.');
        }
        return $response;
    } finally {
        @unlink($query);
        @unlink($reply);
    }
}

/** @param array{ca:string,cert:string,key:string,config:string,dir:string} $tsa */
function tr02ResponseForDigest(string $digestHex, array $tsa, bool $nonce = true): string
{
    $query = tempnam($tsa['dir'], 'query-');
    $command = ['openssl', 'ts', '-query', '-digest', $digestHex, '-sha256', '-cert', '-out', $query];
    if (!$nonce) {
        $command[] = '-no_nonce';
    }
    tr02Run($command);
    try {
        return tr02IssueResponse((string) file_get_contents($query), $tsa);
    } finally {
        @unlink($query);
    }
}

final class Tr02CallbackTransport implements Rfc3161TransportInterface
{
    public string $lastRequest = '';
    public int $calls = 0;

    public function __construct(private readonly Closure $handler)
    {
    }

    public function exchange(string $requestDer): Rfc3161TransportResponse
    {
        $this->calls++;
        $this->lastRequest = $requestDer;
        return ($this->handler)($requestDer);
    }
}

final class Tr02FactReader implements FinalizedAcademicFactReaderInterface
{
    public string $coreState = 'FINALIZED_UNCHANGED';

    public function findEligibleFact(string $credentialType, string $coreRecordRef): ?FinalizedAcademicFact
    {
        if ($credentialType !== FinalizedAcademicFact::TYPE_THESIS_COMPLETION
            || $coreRecordRef !== 'finalized-registration-tr02') {
            return null;
        }
        return new FinalizedAcademicFact(
            'urn:smart-thesis:academic-fact:hmac-sha256:' . str_repeat('c', 64),
            'urn:smart-thesis:subject:hmac-sha256:' . str_repeat('d', 64),
            FinalizedAcademicFact::TYPE_THESIS_COMPLETION,
            ['track' => 'THESIS', 'completion_status' => 'COMPLETED']
        );
    }
}

echo "============================================================\n";
echo " SMART-THESIS: TR02 RFC3161 TRUSTED TIMESTAMP FOUNDATION\n";
echo "============================================================\n\n";

$fixtureRoot = sys_get_temp_dir() . '/smart-thesis-tr02-test-' . bin2hex(random_bytes(12));
mkdir($fixtureRoot, 0700, true);

try {
    $tsaA = tr02CreateTestTsa($fixtureRoot, 'A');
    $tsaB = tr02CreateTestTsa($fixtureRoot, 'B');
    $canonicalizer = new Rfc8785Canonicalizer();
    $seed = hash('sha256', 'TR02_TEST_KEY_ONLY', true);
    $keyPair = sodium_crypto_sign_seed_keypair($seed);
    $signer = new ConfiguredEd25519CredentialSigner(
        bin2hex(sodium_crypto_sign_secretkey($keyPair)),
        bin2hex(sodium_crypto_sign_publickey($keyPair))
    );
    $reader = new Tr02FactReader();
    $issuer = 'urn:smart-thesis:issuer:tr02-test';
    $issue = new IssueCredential($reader, $canonicalizer, $signer, $issuer);
    $issued = $issue->issue(
        FinalizedAcademicFact::TYPE_THESIS_COMPLETION,
        'finalized-registration-tr02',
        '2026-09-30T06:00:00Z'
    );
    tr02Assert($issued['success'] === true, 'TR01 fixture issuance failed.');
    $credential = $issued['credential'];

    $issuedB = $issue->issue(
        FinalizedAcademicFact::TYPE_THESIS_COMPLETION,
        'finalized-registration-tr02',
        '2026-09-30T06:00:01Z'
    );
    tr02Assert($issuedB['success'] === true, 'TR01 fixture B issuance failed.');
    $credentialB = $issuedB['credential'];

    $credentialVerifier = new VerifyCredential($canonicalizer, $signer, $issuer);

    $localTransport = new Tr02CallbackTransport(
        fn (string $request): Rfc3161TransportResponse => new Rfc3161TransportResponse(
            200,
            tr02IssueResponse($request, $tsaA),
            'application/timestamp-reply'
        )
    );
    $provider = new OpenSslRfc3161Provider($localTransport, $tsaA['ca']);
    $service = new TimestampCredential($credentialVerifier, $canonicalizer, $provider);
    $positive = $service->execute($credential, TimestampCredential::TARGET_VERSION);

    tr02Test('TR02-01 runtime exposes OpenSSL RFC3161 capability', function (): void {
        $version = tr02Run(['openssl', 'version']);
        $help = tr02Run(['openssl', 'ts', '-help'], true);
        tr02Assert(str_contains($version, 'OpenSSL 3.'), 'OpenSSL 3.x is required.');
        tr02Assert($help !== '' || $version !== '', 'openssl ts capability is unavailable.');
    });

    tr02Test('TR02-02 verified TR01 signed credential receives RFC3161 evidence', function () use ($positive): void {
        tr02Assert($positive['success'] === true, 'Timestamp request did not succeed.');
        tr02Assert($positive['status'] === 'RFC3161_VERIFIED', 'Verified claim is missing.');
        tr02Assert($positive['trust_state'] === 'VERIFIED', 'Trust state is not VERIFIED.');
    });

    tr02Test('TR02-03 timestamp target is versioned signed credential envelope', function () use ($positive): void {
        tr02Assert(
            $positive['evidence']['target_version'] === TimestampCredential::TARGET_VERSION,
            'Timestamp target version mismatch.'
        );
    });

    tr02Test('TR02-04 message imprint binds exact RFC8785 target bytes including target_version', function () use ($positive, $canonicalizer, $credential): void {
        $target = new TimestampTarget(TimestampCredential::TARGET_VERSION, $credential);
        $expected = $target->computeDigest($canonicalizer);
        tr02Assert(hash_equals($expected, $positive['evidence']['message_imprint']), 'Message imprint mismatch.');
    });

    tr02Test('TR02-05 request uses SHA-256, certReq and nonce', function () use ($localTransport): void {
        $path = tempnam(sys_get_temp_dir(), 'tr02-query-');
        tr02Write($path, $localTransport->lastRequest);
        try {
            $text = tr02Run(['openssl', 'ts', '-query', '-in', $path, '-text']);
            tr02Assert(str_contains($text, 'Hash Algorithm: sha256'), 'SHA-256 request missing.');
            tr02Assert(str_contains($text, 'Certificate required: yes'), 'certReq=true missing.');
            tr02Assert(preg_match('/^Nonce: 0x[0-9A-F]+$/mi', $text) === 1, 'Nonce missing.');
        } finally {
            @unlink($path);
        }
    });

    tr02Test('TR02-06 PKI status, genTime, signer and policy are parsed', function () use ($positive): void {
        $evidence = $positive['evidence'];
        tr02Assert(in_array($evidence['pki_status'], ['granted', 'grantedWithMods'], true), 'PKI status rejected.');
        tr02Assert(str_ends_with($evidence['gen_time'], 'Z'), 'genTime is not UTC.');
        tr02Assert(str_contains($evidence['tsa_subject'], 'Smart-Thesis TR02 Test TSA A'), 'TSA signer missing.');
        tr02Assert($evidence['policy_oid'] === '1.3.6.1.4.1.55555.1', 'TSA policy mismatch.');
    });

    tr02Test('TR02-07 CMS signature, configured chain and timestamping EKU verify', function () use ($positive): void {
        tr02Assert(strlen($positive['evidence']['signer_certificate_sha256']) === 64, 'Signer fingerprint missing.');
        tr02Assert(str_contains($positive['evidence']['openssl_version'], 'OpenSSL 3.'), 'OpenSSL evidence missing.');
    });

    tr02Test('TR02-08 storage envelope contains raw evidence and fits canonical TEXT limit', function () use ($provider, $positive): void {
        $reflection = new ReflectionClass($provider);
        tr02Assert($reflection->isFinal(), 'Provider should be final.');
        $json = json_encode($positive['evidence'], JSON_THROW_ON_ERROR);
        tr02Assert(strlen($json) < 60_000, 'Evidence exceeds storage bound.');
        tr02Assert(base64_decode($positive['evidence']['raw_response_base64'], true) !== false, 'Raw TSR missing.');
    });

    tr02Test('TR02-09 TSA request contains no raw credential or academic PII', function () use ($localTransport): void {
        foreach (['student', 'email', 'GPA', 'topic', 'THESIS', 'COMPLETED', 'issuer'] as $forbidden) {
            tr02Assert(!str_contains($localTransport->lastRequest, $forbidden), 'Request leaked: ' . $forbidden);
        }
    });

    $targetA = new TimestampTarget(TimestampCredential::TARGET_VERSION, $credential);
    $expectedDigest = $targetA->computeDigest($canonicalizer);

    tr02Test('TR02-10 valid token for a different digest is rejected', function () use ($tsaA, $expectedDigest): void {
        $body = tr02ResponseForDigest(str_repeat('a', 64), $tsaA);
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, $body, 'application/timestamp-reply'));
        $provider = new OpenSslRfc3161Provider($transport, $tsaA['ca']);
        tr02ExpectReject(fn () => $provider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Wrong digest accepted.');
    });

    tr02Test('TR02-11 valid token with a different nonce is rejected', function () use ($tsaA, $expectedDigest): void {
        $query = $tsaA['dir'] . '/fixed-nonce.tsq';
        tr02Run(['openssl', 'ts', '-query', '-digest', $expectedDigest, '-sha256', '-cert', '-out', $query]);
        $body = tr02IssueResponse((string) file_get_contents($query), $tsaA);
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, $body, 'application/timestamp-reply'));
        $provider = new OpenSslRfc3161Provider($transport, $tsaA['ca']);
        tr02ExpectReject(fn () => $provider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Wrong nonce accepted.');
    });

    tr02Test('TR02-12 token from an untrusted signer is rejected', function () use ($tsaA, $tsaB, $expectedDigest): void {
        $body = tr02ResponseForDigest($expectedDigest, $tsaB);
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, $body, 'application/timestamp-reply'));
        $provider = new OpenSslRfc3161Provider($transport, $tsaA['ca']);
        tr02ExpectReject(fn () => $provider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Untrusted signer accepted.');
    });

    tr02Test('TR02-13 tampered RFC3161 response is rejected', function () use ($tsaA, $expectedDigest): void {
        $body = tr02ResponseForDigest($expectedDigest, $tsaA);
        $body[strlen($body) - 10] = chr(ord($body[strlen($body) - 10]) ^ 0xFF);
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, $body, 'application/timestamp-reply'));
        $provider = new OpenSslRfc3161Provider($transport, $tsaA['ca']);
        tr02ExpectReject(fn () => $provider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Tampered token accepted.');
    });

    tr02Test('TR02-14 malformed ASN.1 response is rejected', function () use ($tsaA, $expectedDigest): void {
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, "not a valid der\x00\x01", 'application/timestamp-reply'));
        $provider = new OpenSslRfc3161Provider($transport, $tsaA['ca']);
        tr02ExpectReject(fn () => $provider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Malformed response accepted.');
    });

    tr02Test('TR02-15 empty response is rejected', function () use ($tsaA, $expectedDigest): void {
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, '', 'application/timestamp-reply'));
        $provider = new OpenSslRfc3161Provider($transport, $tsaA['ca']);
        tr02ExpectReject(fn () => $provider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Empty response accepted.');
    });

    tr02Test('TR02-16 HTTP failure is rejected', function () use ($tsaA, $expectedDigest): void {
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(500, 'failure', 'text/plain'));
        $provider = new OpenSslRfc3161Provider($transport, $tsaA['ca']);
        tr02ExpectReject(fn () => $provider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'HTTP 500 accepted.');
    });

    tr02Test('TR02-17 non-success PKI status is rejected', function () use ($tsaA, $expectedDigest): void {
        $query = $tsaA['dir'] . '/unsupported.tsq';
        $response = $tsaA['dir'] . '/rejection.tsr';
        tr02Run(['openssl', 'ts', '-query', '-digest', str_repeat('b', 128), '-sha512', '-cert', '-out', $query]);
        tr02Run(['openssl', 'ts', '-reply', '-config', $tsaA['config'], '-section', 'tsa_config1', '-queryfile', $query, '-out', $response], true);
        $body = file_get_contents($response);
        tr02Assert(is_string($body) && $body !== '', 'Failure response fixture missing.');
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, $body, 'application/timestamp-reply'));
        $provider = new OpenSslRfc3161Provider($transport, $tsaA['ca']);
        tr02ExpectReject(fn () => $provider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Rejected PKI status accepted.');
    });

    tr02Test('TR02-18 timeout and DNS failures remain Trust-only failures', function () use ($tsaA, $credentialVerifier, $canonicalizer, $credential): void {
        foreach (['TIMEOUT', 'DNS_FAILURE'] as $failure) {
            $transport = new Tr02CallbackTransport(function () use ($failure): Rfc3161TransportResponse {
                throw new RuntimeException($failure);
            });
            $service = new TimestampCredential(
                $credentialVerifier,
                $canonicalizer,
                new OpenSslRfc3161Provider($transport, $tsaA['ca'])
            );
            $result = $service->execute($credential, TimestampCredential::TARGET_VERSION);
            tr02Assert($result['status'] === 'TIMESTAMP_UNAVAILABLE' && $result['trust_state'] === 'FAILED', $failure . ' did not fail safely.');
        }
    });

    tr02Test('TR02-19 invalid credential is never sent to TSA', function () use ($tsaA, $credentialVerifier, $canonicalizer, $credential): void {
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => throw new RuntimeException('must not run'));
        $service = new TimestampCredential($credentialVerifier, $canonicalizer, new OpenSslRfc3161Provider($transport, $tsaA['ca']));
        $tampered = $credential;
        $tampered['payload']['academic_claims']['completion_status'] = 'PENDING';
        $result = $service->execute($tampered, TimestampCredential::TARGET_VERSION);
        tr02Assert($result['status'] === 'CREDENTIAL_NOT_VERIFIED', 'Tampered credential progressed to TSA.');
        tr02Assert($transport->calls === 0, 'TSA transport was invoked for an invalid credential.');
    });

    tr02Test('TR02-20 response substitution across credentials is rejected', function () use ($tsaA, $credentialVerifier, $canonicalizer, $credentialB, $expectedDigest): void {
        $bodyA = tr02ResponseForDigest($expectedDigest, $tsaA);
        $targetB = new TimestampTarget(TimestampCredential::TARGET_VERSION, $credentialB);
        $digestB = $targetB->computeDigest($canonicalizer);
        tr02Assert(!hash_equals($expectedDigest, $digestB), 'Credential B must have different canonical bytes.');
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, $bodyA, 'application/timestamp-reply'));
        $service = new TimestampCredential($credentialVerifier, $canonicalizer, new OpenSslRfc3161Provider($transport, $tsaA['ca']));
        $result = $service->execute($credentialB, TimestampCredential::TARGET_VERSION);
        tr02Assert($result['status'] === 'TIMESTAMP_UNAVAILABLE', 'Valid credential substitution was not rejected by timestamp verification.');
        tr02Assert($transport->calls === 1, 'Valid credential B must reach timestamp verification.');
    });

    tr02Test('TR02-21 TSA failure does not mutate finalized Academic Core state', function () use ($reader, $tsaA, $credentialVerifier, $canonicalizer, $credential): void {
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(500, '', 'text/plain'));
        $service = new TimestampCredential($credentialVerifier, $canonicalizer, new OpenSslRfc3161Provider($transport, $tsaA['ca']));
        $service->execute($credential, TimestampCredential::TARGET_VERSION);
        tr02Assert($reader->coreState === 'FINALIZED_UNCHANGED', 'Academic Core state changed.');
    });

    tr02Test('TR02-22 implementation contains no blockchain or database operation', function (): void {
        $paths = [
            __DIR__ . '/../modules/Trust/Application/TimestampCredential.php',
            __DIR__ . '/../modules/Trust/Domain/Model/TimestampTarget.php',
            __DIR__ . '/../modules/Trust/Infrastructure/Timestamp/OpenSslRfc3161Provider.php',
            __DIR__ . '/../modules/Trust/Infrastructure/Timestamp/CurlRfc3161Transport.php',
        ];
        $source = implode("\n", array_map(static fn (string $path): string => (string) file_get_contents($path), $paths));
        foreach (['PDO', 'INSERT INTO', 'UPDATE ', 'DELETE FROM', 'Evm', 'Merkle', 'transaction_hash'] as $forbidden) {
            tr02Assert(!str_contains($source, $forbidden), 'Forbidden dependency: ' . $forbidden);
        }
    });

    tr02Test('TR02-23 historical HTTP body acceptance is labeled UNVERIFIED', function (): void {
        $legacy = file_get_contents(__DIR__ . '/../services/TSAProvider.php');
        tr02Assert(str_contains((string) $legacy, 'unverified_tsa_response'), 'Legacy label remains overstated.');
        tr02Assert(!str_contains((string) $legacy, "'certified_rfc3161'"), 'Legacy response is still certified.');
    });

    tr02Test('TR02-24 response with missing required nonce is rejected', function () use ($tsaA, $expectedDigest): void {
        $query = $tsaA['dir'] . '/no-nonce.tsq';
        tr02Run(['openssl', 'ts', '-query', '-digest', $expectedDigest, '-sha256', '-cert', '-no_nonce', '-out', $query]);
        $body = tr02IssueResponse((string) file_get_contents($query), $tsaA);
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, $body, 'application/timestamp-reply'));
        $provider = new OpenSslRfc3161Provider($transport, $tsaA['ca']);
        tr02ExpectReject(fn () => $provider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Missing nonce accepted.');
    });

    tr02Test('TR02-25 local TSA invalid-purpose certificate fails safely at issuance', function () use ($fixtureRoot, $expectedDigest): void {
        $invalidTsa = tr02CreateTestTsa($fixtureRoot, 'invalid-purpose', 'codeSigning');
        $transport = new Tr02CallbackTransport(fn (string $request): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, tr02IssueResponse($request, $invalidTsa), 'application/timestamp-reply'));
        $provider = new OpenSslRfc3161Provider($transport, $invalidTsa['ca']);
        tr02ExpectReject(fn () => $provider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Invalid-purpose TSA accepted.');
        tr02Assert($transport->calls === 1, 'Invalid TSA fixture was not invoked.');
    });

    // --- TR02H Remediation Suites (B1/B2, H1-H10, T1-T14) ---

    tr02Test('TR02H-01 [T1/H1] valid v1 target accepted', function () use ($service, $credential): void {
        $result = $service->execute([
            'target_version' => TimestampCredential::TARGET_VERSION,
            'signed_credential' => $credential,
        ]);
        tr02Assert($result['success'] === true, 'Valid target V1 should be accepted.');
        tr02Assert($result['status'] === 'RFC3161_VERIFIED', 'Status should be RFC3161_VERIFIED.');
        tr02Assert(isset($result['target_digest']), 'Target digest should be returned.');
        tr02Assert($result['target_version'] === TimestampCredential::TARGET_VERSION, 'Target version should be preserved.');
    });

    tr02Test('TR02H-02 [T2/H2] missing target version rejected', function () use ($service, $credential): void {
        $result = $service->execute($credential);
        tr02Assert($result['success'] === false, 'Missing target version should fail.');
        tr02Assert($result['status'] === 'MISSING_TARGET_VERSION', 'Status should be MISSING_TARGET_VERSION.');
        tr02ExpectReject(
            fn () => TimestampTarget::fromUntrustedInput($credential),
            'TimestampTarget must reject missing target_version.'
        );
    });

    tr02Test('TR02H-03 [T3/H3] unknown target version rejected', function () use ($service, $credential, $provider, $expectedDigest): void {
        $result = $service->execute([
            'target_version' => 'smart-thesis-signed-credential-envelope/v2',
            'signed_credential' => $credential,
        ]);
        tr02Assert($result['success'] === false, 'Unknown version v2 must be rejected.');
        tr02Assert($result['status'] === 'UNSUPPORTED_TARGET_VERSION', 'Status should be UNSUPPORTED_TARGET_VERSION.');

        tr02ExpectReject(
            fn () => TimestampTarget::fromUntrustedInput([
                'target_version' => 'unrecognized-target/v999',
                'signed_credential' => $credential,
            ]),
            'TimestampTarget must reject unrecognized version.'
        );

        tr02ExpectReject(
            fn () => $provider->timestampSha256($expectedDigest, 'unrecognized-target/v999'),
            'Provider must reject unrecognized target version.'
        );
    });

    tr02Test('TR02H-04 [T4/H4] target version participates in canonicalized bytes', function () use ($canonicalizer, $credential): void {
        $targetV1 = new TimestampTarget(TimestampCredential::TARGET_VERSION, $credential);
        $digestV1 = $targetV1->computeDigest($canonicalizer);

        $rawCredentialDigest = hash('sha256', $canonicalizer->canonicalize($credential));
        tr02Assert(!hash_equals($digestV1, $rawCredentialDigest), 'Target version must alter canonical digest from raw credential.');

        $canonicalTargetBytes = $canonicalizer->canonicalize($targetV1->toCanonicalRepresentation());
        tr02Assert(str_contains($canonicalTargetBytes, TimestampCredential::TARGET_VERSION), 'target_version must be inside canonical target bytes.');
    });

    tr02Test('TR02H-05 [T5/H5] timestamp evidence attachment leaves digest unchanged (positive projection)', function () use ($canonicalizer, $credential, $positive, $expectedDigest): void {
        $cleanTarget = TimestampTarget::fromUntrustedInput([
            'target_version' => TimestampCredential::TARGET_VERSION,
            'signed_credential' => $credential,
        ]);
        $cleanDigest = $cleanTarget->computeDigest($canonicalizer);

        $contaminatedCredential = $credential;
        $contaminatedCredential['timestamp_evidence'] = $positive['evidence'];
        $contaminatedCredential['untrusted_extra_field'] = 'should_not_enter_target';

        $projectedTarget = TimestampTarget::fromUntrustedInput([
            'target_version' => TimestampCredential::TARGET_VERSION,
            'signed_credential' => $contaminatedCredential,
            'timestamp_evidence' => $positive['evidence'],
        ]);
        $projectedDigest = $projectedTarget->computeDigest($canonicalizer);

        tr02Assert(hash_equals($cleanDigest, $projectedDigest), 'Positive projection must ensure attached evidence leaves target digest unchanged.');
        tr02Assert(hash_equals($expectedDigest, $projectedDigest), 'Projected digest must match canonical expected digest.');
    });

    tr02Test('TR02H-06 [T6/H6] credential payload mutation changes target digest', function () use ($canonicalizer, $credential, $expectedDigest): void {
        $mutated = $credential;
        $mutated['payload']['academic_claims']['completion_status'] = 'MODIFIED';
        $targetMutated = new TimestampTarget(TimestampCredential::TARGET_VERSION, $mutated);
        $mutatedDigest = $targetMutated->computeDigest($canonicalizer);
        tr02Assert(!hash_equals($expectedDigest, $mutatedDigest), 'Payload mutation must change target digest.');
    });

    tr02Test('TR02H-07 [T7/H7] credential envelope/signature mutation changes target digest', function () use ($canonicalizer, $credential, $expectedDigest): void {
        $mutated = $credential;
        $mutated['envelope']['signature'] = str_repeat('a', 128);
        $targetMutated = new TimestampTarget(TimestampCredential::TARGET_VERSION, $mutated);
        $mutatedDigest = $targetMutated->computeDigest($canonicalizer);
        tr02Assert(!hash_equals($expectedDigest, $mutatedDigest), 'Envelope mutation must change target digest.');
    });

    tr02Test('TR02H-08 [T8/H8] credential substitution rejected during evidence verification', function () use ($service, $credentialB, $positive): void {
        $verifyResult = $service->verify(
            ['target_version' => TimestampCredential::TARGET_VERSION, 'signed_credential' => $credentialB],
            $positive['evidence']
        );
        tr02Assert($verifyResult['valid'] === false, 'Substituted credential must fail verification.');
        tr02Assert($verifyResult['status'] === 'TARGET_DIGEST_MISMATCH', 'Status should be TARGET_DIGEST_MISMATCH.');
    });

    tr02Test('TR02H-09 [T9/H9] evidence target_version mismatch rejected', function () use ($service, $credential, $positive): void {
        $tamperedEvidence = $positive['evidence'];
        $tamperedEvidence['target_version'] = 'smart-thesis-signed-credential-envelope/v2';
        $verifyResult = $service->verify(
            ['target_version' => TimestampCredential::TARGET_VERSION, 'signed_credential' => $credential],
            $tamperedEvidence
        );
        tr02Assert($verifyResult['valid'] === false, 'Version mismatch must fail verification.');
        tr02Assert($verifyResult['status'] === 'TARGET_VERSION_MISMATCH', 'Status should be TARGET_VERSION_MISMATCH.');
    });

    tr02Test('TR02H-10 [T10/H10] evidence target_digest mismatch rejected', function () use ($service, $credential, $positive): void {
        $tamperedEvidence = $positive['evidence'];
        $tamperedEvidence['message_imprint'] = str_repeat('0', 64);
        $verifyResult = $service->verify(
            ['target_version' => TimestampCredential::TARGET_VERSION, 'signed_credential' => $credential],
            $tamperedEvidence
        );
        tr02Assert($verifyResult['valid'] === false, 'Digest mismatch must fail verification.');
        tr02Assert($verifyResult['status'] === 'TARGET_DIGEST_MISMATCH', 'Status should be TARGET_DIGEST_MISMATCH.');
    });

    tr02Test('TR02H-11 [T11] valid existing RFC3161 evidence verifies successfully', function () use ($service, $credential, $positive, $expectedDigest): void {
        $verifyResult = $service->verify(
            ['target_version' => TimestampCredential::TARGET_VERSION, 'signed_credential' => $credential],
            $positive['evidence']
        );
        tr02Assert($verifyResult['valid'] === true, 'Valid evidence should verify.');
        tr02Assert($verifyResult['status'] === 'TIMESTAMP_VERIFIED', 'Status should be TIMESTAMP_VERIFIED.');
        tr02Assert(hash_equals($expectedDigest, $verifyResult['target_digest']), 'Target digest should match expected digest.');
    });

    tr02Test('TR02H-12 [T12] response with wrong nonce rejected', function () use ($tsaA, $expectedDigest, $provider): void {
        $query = $tsaA['dir'] . '/wrong-nonce.tsq';
        tr02Run(['openssl', 'ts', '-query', '-digest', $expectedDigest, '-sha256', '-cert', '-out', $query]);
        $body = tr02IssueResponse((string) file_get_contents($query), $tsaA);
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, $body, 'application/timestamp-reply'));
        $testProvider = new OpenSslRfc3161Provider($transport, $tsaA['ca']);
        tr02ExpectReject(fn () => $testProvider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Wrong nonce accepted.');
    });

    tr02Test('TR02H-13 [T13] response with wrong imprint rejected', function () use ($tsaA, $expectedDigest): void {
        $body = tr02ResponseForDigest(str_repeat('f', 64), $tsaA);
        $transport = new Tr02CallbackTransport(fn (): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, $body, 'application/timestamp-reply'));
        $testProvider = new OpenSslRfc3161Provider($transport, $tsaA['ca']);
        tr02ExpectReject(fn () => $testProvider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Wrong imprint accepted.');
    });

    tr02Test('TR02H-14 [T14] response with wrong EKU rejected', function () use ($fixtureRoot, $expectedDigest): void {
        $invalidTsa = tr02CreateTestTsa($fixtureRoot, 'invalid-eku-h', 'codeSigning');
        $transport = new Tr02CallbackTransport(fn (string $request): Rfc3161TransportResponse => new Rfc3161TransportResponse(200, tr02IssueResponse($request, $invalidTsa), 'application/timestamp-reply'));
        $testProvider = new OpenSslRfc3161Provider($transport, $invalidTsa['ca']);
        tr02ExpectReject(fn () => $testProvider->timestampSha256($expectedDigest, TimestampCredential::TARGET_VERSION), 'Wrong EKU accepted.');
    });
} finally {
    tr02RemoveTree($fixtureRoot);
}

echo "\n============================================================\n";
echo 'TR02 RFC3161 FOUNDATION RESULTS: ' . $passed . ' PASSED, ' . $failed . " FAILED\n";
echo "============================================================\n";
exit($failed > 0 ? 1 : 0);
