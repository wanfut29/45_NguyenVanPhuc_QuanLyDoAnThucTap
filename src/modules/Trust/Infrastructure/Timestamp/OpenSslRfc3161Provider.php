<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Infrastructure\Timestamp;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use SmartThesis\Modules\Trust\Domain\Exception\TimestampVerificationException;
use SmartThesis\Modules\Trust\Domain\Model\TimestampEvidence;
use SmartThesis\Modules\Trust\Domain\Model\TimestampTarget;
use SmartThesis\Modules\Trust\Domain\Model\TimestampVerificationStatus;
use SmartThesis\Modules\Trust\Domain\Port\Rfc3161TransportInterface;
use SmartThesis\Modules\Trust\Domain\Port\TrustedTimestampPortInterface;

/**
 * RFC 3161 verifier backed by the runtime OpenSSL CLI.
 *
 * Commands use proc_open argument arrays and never invoke a shell. Trust is
 * rooted exclusively in the configured CA bundle; embedded response
 * certificates are never accepted as trust anchors.
 */
final class OpenSslRfc3161Provider implements TrustedTimestampPortInterface
{
    private const MAX_RESPONSE_BYTES = 32_768;

    public function __construct(
        private readonly Rfc3161TransportInterface $transport,
        private readonly string $trustAnchorsFile,
        private readonly string $opensslBinary = 'openssl',
        private readonly ?string $untrustedChainFile = null
    ) {
        if (!is_readable($this->trustAnchorsFile)) {
            throw new InvalidArgumentException('RFC 3161 trust anchors are required.');
        }
        if ($this->untrustedChainFile !== null && !is_readable($this->untrustedChainFile)) {
            throw new InvalidArgumentException('RFC 3161 untrusted chain file is not readable.');
        }
        if (trim($this->opensslBinary) === '') {
            throw new InvalidArgumentException('OpenSSL binary is required.');
        }
    }

    public function timestampSha256(string $messageImprintHex, string $targetVersion): TimestampEvidence
    {
        $messageImprintHex = strtolower($messageImprintHex);
        if (preg_match('/^[a-f0-9]{64}$/', $messageImprintHex) !== 1) {
            throw new InvalidArgumentException('RFC 3161 message imprint must be SHA-256 hex.');
        }
        if (trim($targetVersion) === '') {
            throw new InvalidArgumentException('Timestamp target version is required.');
        }
        if ($targetVersion !== TimestampTarget::TARGET_VERSION_V1) {
            throw new InvalidArgumentException('Unsupported timestamp target version: ' . $targetVersion);
        }

        $directory = $this->createTemporaryDirectory();
        $queryFile = $directory . '/request.tsq';
        $responseFile = $directory . '/response.tsr';
        $tokenFile = $directory . '/token.tst';
        $signerFile = $directory . '/signer.pem';
        $contentFile = $directory . '/content.der';

        try {
            $this->run([
                'ts', '-query', '-digest', $messageImprintHex, '-sha256', '-cert', '-out', $queryFile,
            ]);
            $queryText = $this->run(['ts', '-query', '-in', $queryFile, '-text']);
            $expectedNonce = $this->parseRequiredNonce($queryText);

            $requestDer = $this->readFile($queryFile);
            $transportResponse = $this->transport->exchange($requestDer);
            if ($transportResponse->statusCode !== 200) {
                throw new TimestampVerificationException('RFC3161_HTTP_STATUS_REJECTED');
            }
            if ($transportResponse->body === '') {
                throw new TimestampVerificationException('RFC3161_EMPTY_RESPONSE');
            }
            if (strlen($transportResponse->body) > self::MAX_RESPONSE_BYTES) {
                throw new TimestampVerificationException('RFC3161_RESPONSE_TOO_LARGE');
            }
            if ($transportResponse->contentType !== ''
                && stripos($transportResponse->contentType, 'application/timestamp-reply') !== 0) {
                throw new TimestampVerificationException('RFC3161_CONTENT_TYPE_REJECTED');
            }
            $this->writePrivateFile($responseFile, $transportResponse->body);

            $responseText = $this->run(['ts', '-reply', '-in', $responseFile, '-text']);
            $pkiStatus = $this->parsePkiStatus($responseText);
            $responseAlgorithm = strtolower($this->parseRequiredField($responseText, 'Hash Algorithm'));
            if ($responseAlgorithm !== 'sha256') {
                throw new TimestampVerificationException('RFC3161_HASH_ALGORITHM_MISMATCH');
            }

            $responseImprint = $this->parseMessageImprint($responseText);
            if (!hash_equals($messageImprintHex, $responseImprint)) {
                throw new TimestampVerificationException('RFC3161_MESSAGE_IMPRINT_MISMATCH');
            }

            $responseNonce = $this->parseRequiredNonce($responseText);
            if (!hash_equals($this->normalizeNonce($expectedNonce), $this->normalizeNonce($responseNonce))) {
                throw new TimestampVerificationException('RFC3161_NONCE_MISMATCH');
            }

            $policyOid = $this->parseRequiredField($responseText, 'Policy OID');
            $genTime = $this->parseGenTime($this->parseRequiredField($responseText, 'Time stamp'));
            $verificationEpoch = (string) $genTime->getTimestamp();

            $verifyCommand = [
                'ts', '-verify', '-queryfile', $queryFile, '-in', $responseFile,
                '-CAfile', $this->trustAnchorsFile,
                '-purpose', 'timestampsign',
                '-attime', $verificationEpoch,
            ];
            if ($this->untrustedChainFile !== null) {
                array_push($verifyCommand, '-untrusted', $this->untrustedChainFile);
            }
            $this->run($verifyCommand);

            $this->run(['ts', '-reply', '-in', $responseFile, '-token_out', '-out', $tokenFile]);
            $this->run([
                'cms', '-verify', '-inform', 'DER', '-in', $tokenFile, '-binary', '-noverify',
                '-signer', $signerFile, '-out', $contentFile,
            ]);

            $chainCommand = [
                'verify', '-CAfile', $this->trustAnchorsFile, '-no-CApath', '-no-CAstore',
                '-purpose', 'timestampsign', '-attime', $verificationEpoch,
            ];
            if ($this->untrustedChainFile !== null) {
                array_push($chainCommand, '-untrusted', $this->untrustedChainFile);
            }
            $chainCommand[] = $signerFile;
            $this->run($chainCommand);

            $certificateText = $this->run(['x509', '-in', $signerFile, '-noout', '-text']);
            $this->assertExclusiveTimestampingEku($certificateText);
            $tsaSubject = trim($this->run([
                'x509', '-in', $signerFile, '-noout', '-subject', '-nameopt', 'RFC2253',
            ]));
            if (str_starts_with($tsaSubject, 'subject=')) {
                $tsaSubject = trim(substr($tsaSubject, strlen('subject=')));
            }
            if ($tsaSubject === '') {
                throw new TimestampVerificationException('RFC3161_SIGNER_IDENTITY_MISSING');
            }

            $fingerprintOutput = $this->run([
                'x509', '-in', $signerFile, '-noout', '-fingerprint', '-sha256',
            ]);
            if (preg_match('/=([A-F0-9:]{95})/i', $fingerprintOutput, $fingerprint) !== 1) {
                throw new TimestampVerificationException('RFC3161_SIGNER_FINGERPRINT_MISSING');
            }
            $signerFingerprint = strtoupper(str_replace(':', '', $fingerprint[1]));

            $opensslVersion = trim($this->run(['version']));

            return new TimestampEvidence(
                $targetVersion,
                'sha256',
                $messageImprintHex,
                $this->normalizeNonce($responseNonce),
                $pkiStatus,
                $policyOid,
                $genTime->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
                $tsaSubject,
                $signerFingerprint,
                base64_encode($transportResponse->body),
                $opensslVersion,
                TimestampVerificationStatus::VERIFIED
            );
        } finally {
            $this->removeTemporaryDirectory($directory);
        }
    }

    public function verifyResponseDer(string $rawResponseDer, string $expectedMessageImprintHex): bool
    {
        if ($rawResponseDer === '' || strlen($rawResponseDer) > self::MAX_RESPONSE_BYTES) {
            return false;
        }
        $expectedImprint = strtolower(trim($expectedMessageImprintHex));
        if (preg_match('/^[a-f0-9]{64}$/', $expectedImprint) !== 1) {
            return false;
        }

        $directory = $this->createTemporaryDirectory();
        $responseFile = $directory . '/response.tsr';
        $tokenFile = $directory . '/token.tst';
        $signerFile = $directory . '/signer.pem';
        $contentFile = $directory . '/content.der';

        try {
            $this->writePrivateFile($responseFile, $rawResponseDer);

            $responseText = $this->run(['ts', '-reply', '-in', $responseFile, '-text']);
            $pkiStatus = $this->parsePkiStatus($responseText);
            if (!in_array($pkiStatus, ['granted', 'grantedWithMods'], true)) {
                return false;
            }

            $responseAlgorithm = strtolower($this->parseRequiredField($responseText, 'Hash Algorithm'));
            if ($responseAlgorithm !== 'sha256') {
                return false;
            }

            $responseImprint = $this->parseMessageImprint($responseText);
            if (!hash_equals($expectedImprint, $responseImprint)) {
                return false;
            }

            $genTime = $this->parseGenTime($this->parseRequiredField($responseText, 'Time stamp'));
            $verificationEpoch = (string) $genTime->getTimestamp();

            // Extract token from reply
            $this->run(['ts', '-reply', '-in', $responseFile, '-token_out', '-out', $tokenFile]);

            // CMS verify signature on token
            $this->run([
                'cms', '-verify', '-inform', 'DER', '-in', $tokenFile, '-binary', '-noverify',
                '-signer', $signerFile, '-out', $contentFile,
            ]);

            // Verify certificate against configured trust anchors
            $chainCommand = [
                'verify', '-CAfile', $this->trustAnchorsFile, '-no-CApath', '-no-CAstore',
                '-purpose', 'timestampsign', '-attime', $verificationEpoch,
            ];
            if ($this->untrustedChainFile !== null) {
                array_push($chainCommand, '-untrusted', $this->untrustedChainFile);
            }
            $chainCommand[] = $signerFile;
            $this->run($chainCommand);

            // Assert exclusive EKU
            $certificateText = $this->run(['x509', '-in', $signerFile, '-noout', '-text']);
            $this->assertExclusiveTimestampingEku($certificateText);

            return true;
        } catch (\Throwable) {
            return false;
        } finally {
            $this->removeTemporaryDirectory($directory);
        }
    }

    /** @param string[] $arguments */
    private function run(array $arguments): string
    {
        $command = array_merge([$this->opensslBinary], $arguments);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $process = proc_open($command, $descriptors, $pipes, null, null, ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new TimestampVerificationException('OPENSSL_START_FAILED');
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            $summary = trim((string) $stderr);
            if (strlen($summary) > 512) {
                $summary = substr($summary, 0, 512);
            }
            throw new TimestampVerificationException(
                'OPENSSL_COMMAND_FAILED' . ($summary !== '' ? ': ' . $summary : '')
            );
        }

        return (string) $stdout;
    }

    private function parsePkiStatus(string $responseText): string
    {
        if (preg_match('/^Status:\s*Granted with modifications\.?\s*$/mi', $responseText) === 1) {
            return 'grantedWithMods';
        }
        if (preg_match('/^Status:\s*Granted\.?\s*$/mi', $responseText) === 1) {
            return 'granted';
        }

        throw new TimestampVerificationException('RFC3161_PKI_STATUS_REJECTED');
    }

    private function parseRequiredField(string $text, string $field): string
    {
        $pattern = '/^' . preg_quote($field, '/') . ':\s*(.+?)\s*$/mi';
        if (preg_match($pattern, $text, $match) !== 1 || trim($match[1]) === '') {
            throw new TimestampVerificationException('RFC3161_FIELD_MISSING_' . strtoupper(str_replace(' ', '_', $field)));
        }

        return trim($match[1]);
    }

    private function parseRequiredNonce(string $text): string
    {
        $nonce = $this->parseRequiredField($text, 'Nonce');
        if (preg_match('/^0x[0-9a-f]+$/i', $nonce) !== 1) {
            throw new TimestampVerificationException('RFC3161_NONCE_INVALID');
        }

        return $nonce;
    }

    private function normalizeNonce(string $nonce): string
    {
        $normalized = strtoupper(ltrim(substr($nonce, 2), '0'));
        return '0x' . ($normalized === '' ? '0' : $normalized);
    }

    private function parseMessageImprint(string $responseText): string
    {
        $start = strpos($responseText, "Message data:");
        $end = $start === false ? false : strpos($responseText, "Serial number:", $start);
        if ($start === false || $end === false || $end <= $start) {
            throw new TimestampVerificationException('RFC3161_MESSAGE_IMPRINT_MISSING');
        }

        $block = substr($responseText, $start + strlen('Message data:'), $end - $start);
        $bytes = [];
        foreach (preg_split('/\R/', $block) ?: [] as $line) {
            if (preg_match('/^\s*[0-9a-f]{4}\s*-\s*(.+)$/i', $line, $match) !== 1) {
                continue;
            }
            $hexArea = preg_split('/\s{3,}/', $match[1], 2)[0] ?? '';
            preg_match_all('/(?<![0-9a-f])[0-9a-f]{2}(?![0-9a-f])/i', str_replace('-', ' ', $hexArea), $lineBytes);
            array_push($bytes, ...$lineBytes[0]);
        }

        $imprint = strtolower(implode('', $bytes));
        if (preg_match('/^[a-f0-9]{64}$/', $imprint) !== 1) {
            throw new TimestampVerificationException('RFC3161_MESSAGE_IMPRINT_INVALID');
        }

        return $imprint;
    }

    private function parseGenTime(string $value): DateTimeImmutable
    {
        try {
            $time = new DateTimeImmutable($value, new DateTimeZone('UTC'));
        } catch (\Throwable $error) {
            throw new TimestampVerificationException('RFC3161_GENTIME_INVALID', 0, $error);
        }

        return $time->setTimezone(new DateTimeZone('UTC'));
    }

    private function assertExclusiveTimestampingEku(string $certificateText): void
    {
        if (preg_match(
            '/X509v3 Extended Key Usage:\s*critical\s*\R\s*([^\r\n]+)/i',
            $certificateText,
            $match
        ) !== 1) {
            throw new TimestampVerificationException('RFC3161_TSA_EKU_MISSING_OR_NONCRITICAL');
        }

        $purposes = array_values(array_filter(array_map('trim', explode(',', $match[1]))));
        if ($purposes !== ['Time Stamping']) {
            throw new TimestampVerificationException('RFC3161_TSA_EKU_NOT_EXCLUSIVE');
        }
    }

    private function createTemporaryDirectory(): string
    {
        $directory = sys_get_temp_dir() . '/smart-thesis-rfc3161-' . bin2hex(random_bytes(16));
        if (!mkdir($directory, 0700) && !is_dir($directory)) {
            throw new TimestampVerificationException('RFC3161_TEMP_DIRECTORY_FAILED');
        }
        chmod($directory, 0700);

        return $directory;
    }

    private function writePrivateFile(string $path, string $contents): void
    {
        if (file_put_contents($path, $contents, LOCK_EX) !== strlen($contents)) {
            throw new TimestampVerificationException('RFC3161_TEMP_FILE_WRITE_FAILED');
        }
        chmod($path, 0600);
    }

    private function readFile(string $path): string
    {
        $contents = file_get_contents($path);
        if ($contents === false || $contents === '') {
            throw new TimestampVerificationException('RFC3161_TEMP_FILE_READ_FAILED');
        }

        return $contents;
    }

    private function removeTemporaryDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $directory . '/' . $entry;
            if (is_file($path) || is_link($path)) {
                @unlink($path);
            }
        }
        @rmdir($directory);
    }
}
