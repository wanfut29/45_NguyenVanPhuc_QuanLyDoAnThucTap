<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Infrastructure\Timestamp;

use InvalidArgumentException;
use JsonException;
use SmartThesis\Modules\Trust\Domain\Exception\TimestampVerificationException;
use SmartThesis\Modules\Trust\Domain\Model\TimestampEvidence;
use SmartThesis\Modules\Trust\Domain\Port\TrustedTimestampPortInterface;
use Throwable;

/**
 * Multi-TSA RFC 3161 failover wrapper preserving strict CA trust-anchor and HTTPS verification.
 * Fails over in order across configured providers and throws TSA_ALL_PROVIDERS_UNAVAILABLE if all fail.
 */
final class FailoverRfc3161Provider implements TrustedTimestampPortInterface
{
    /** @var array<string, TrustedTimestampPortInterface> */
    private readonly array $providers;

    private ?string $lastSuccessfulProvider = null;

    /** @var array<int, array{provider:string,status:string,error_code:?string}> */
    private array $lastAttemptLog = [];

    /**
     * @param array<string|int, TrustedTimestampPortInterface> $providers
     */
    public function __construct(array $providers)
    {
        if ($providers === []) {
            throw new InvalidArgumentException('AT_LEAST_ONE_TSA_PROVIDER_REQUIRED');
        }

        $normalized = [];
        $idx = 0;
        foreach ($providers as $name => $provider) {
            $idx++;
            if (!$provider instanceof TrustedTimestampPortInterface) {
                throw new InvalidArgumentException('INVALID_TSA_PROVIDER_INSTANCE');
            }
            $label = is_string($name) && trim($name) !== '' ? trim($name) : 'tsa-' . $idx;
            $normalized[$label] = $provider;
        }

        $this->providers = $normalized;
    }

    public function timestampSha256(string $messageImprintHex, string $targetVersion): TimestampEvidence
    {
        $this->lastSuccessfulProvider = null;
        $this->lastAttemptLog = [];

        foreach ($this->providers as $name => $provider) {
            try {
                $evidence = $provider->timestampSha256($messageImprintHex, $targetVersion);
                $this->lastSuccessfulProvider = $name;
                $this->lastAttemptLog[] = [
                    'provider' => $name,
                    'status' => 'OK',
                    'error_code' => null,
                ];
                return $evidence;
            } catch (Throwable $e) {
                $msg = trim($e->getMessage());
                $safeCode = preg_match('/^[A-Z0-9_]{1,80}$/D', $msg) === 1
                    ? $msg
                    : 'TSA_PROVIDER_FAILED';
                $this->lastAttemptLog[] = [
                    'provider' => $name,
                    'status' => 'FAILED',
                    'error_code' => $safeCode,
                ];
            }
        }

        throw new TimestampVerificationException('TSA_ALL_PROVIDERS_UNAVAILABLE');
    }

    public function verifyResponseDer(string $rawResponseDer, string $expectedMessageImprintHex): bool
    {
        foreach ($this->providers as $provider) {
            try {
                if ($provider->verifyResponseDer($rawResponseDer, $expectedMessageImprintHex)) {
                    return true;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return false;
    }

    public function getLastSuccessfulProvider(): ?string
    {
        return $this->lastSuccessfulProvider;
    }

    /**
     * @return array<int, array{provider:string,status:string,error_code:?string}>
     */
    public function getLastAttemptLog(): array
    {
        return $this->lastAttemptLog;
    }

    /**
     * @return string[]
     */
    public function getProviderNames(): array
    {
        return array_keys($this->providers);
    }

    /**
     * Parses multi-TSA configurations from environment variables without executing network requests.
     *
     * @return array<int, array{name:string,url:string,trust_anchors:string,tls_ca_bundle:?string,untrusted_chain:?string}>
     */
    public static function parseProviderConfigsFromEnvironment(?callable $envReader = null): array
    {
        $read = $envReader ?? static function (string $key): string {
            $value = getenv($key);
            return is_string($value) ? trim($value) : '';
        };

        $providersJson = $read('TSA_PROVIDERS_JSON');
        if ($providersJson !== '') {
            try {
                $decoded = json_decode($providersJson, true, 16, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw new InvalidArgumentException('INVALID_TSA_PROVIDERS_JSON');
            }
            if (!is_array($decoded) || !array_is_list($decoded) || $decoded === []) {
                throw new InvalidArgumentException('INVALID_TSA_PROVIDERS_JSON');
            }

            $configs = [];
            foreach ($decoded as $idx => $item) {
                if (!is_array($item)) {
                    throw new InvalidArgumentException('INVALID_TSA_PROVIDERS_JSON');
                }
                $name = is_string($item['name'] ?? null) && trim($item['name']) !== ''
                    ? trim($item['name'])
                    : 'tsa-' . ($idx + 1);
                $url = is_string($item['url'] ?? null) ? trim($item['url']) : '';
                $trustAnchors = is_string($item['trust_anchors'] ?? null) ? trim($item['trust_anchors']) : '';
                $tlsCaBundle = is_string($item['tls_ca_bundle'] ?? null) && trim($item['tls_ca_bundle']) !== ''
                    ? trim($item['tls_ca_bundle'])
                    : null;
                $untrustedChain = is_string($item['untrusted_chain'] ?? null) && trim($item['untrusted_chain']) !== ''
                    ? trim($item['untrusted_chain'])
                    : null;

                self::validateConfigEntry($url, $trustAnchors, $tlsCaBundle, $untrustedChain);
                $configs[] = [
                    'name' => $name,
                    'url' => $url,
                    'trust_anchors' => $trustAnchors,
                    'tls_ca_bundle' => $tlsCaBundle,
                    'untrusted_chain' => $untrustedChain,
                ];
            }

            return $configs;
        }

        $primaryUrl = $read('TSA_URL') ?: 'https://freetsa.org/tsr';
        $defaultAnchors = dirname(__DIR__, 4) . '/tests/fixtures/freetsa/cacert.pem';
        if (!is_file($defaultAnchors) || !is_readable($defaultAnchors)) {
            foreach (['/twin-storage/tsa-public/ca.crt', '/etc/ssl/certs/ca-certificates.crt'] as $sysCa) {
                if (is_file($sysCa) && is_readable($sysCa)) {
                    $defaultAnchors = $sysCa;
                    break;
                }
            }
        }
        $primaryAnchors = $read('TSA_TRUST_ANCHORS') ?: $defaultAnchors;
        $tlsCaBundleRaw = $read('TSA_TLS_CA_BUNDLE');
        $tlsCaBundle = $tlsCaBundleRaw !== '' ? $tlsCaBundleRaw : null;
        $untrustedRaw = $read('TSA_UNTRUSTED_CHAIN');
        $untrustedChain = $untrustedRaw !== '' ? $untrustedRaw : null;

        self::validateConfigEntry($primaryUrl, $primaryAnchors, $tlsCaBundle, $untrustedChain);

        $configs = [[
            'name' => 'primary',
            'url' => $primaryUrl,
            'trust_anchors' => $primaryAnchors,
            'tls_ca_bundle' => $tlsCaBundle,
            'untrusted_chain' => $untrustedChain,
        ]];

        $failoverUrlsRaw = $read('TSA_FAILOVER_URLS');
        if ($failoverUrlsRaw !== '') {
            $failoverUrls = array_values(array_filter(array_map('trim', explode(',', $failoverUrlsRaw)), static fn(string $v): bool => $v !== ''));
            $failoverAnchorsRaw = $read('TSA_FAILOVER_TRUST_ANCHORS');
            $failoverAnchors = $failoverAnchorsRaw !== ''
                ? array_values(array_filter(array_map('trim', explode(',', $failoverAnchorsRaw)), static fn(string $v): bool => $v !== ''))
                : [];

            if (count($failoverAnchors) > 1 && count($failoverAnchors) !== count($failoverUrls)) {
                throw new InvalidArgumentException('TSA_FAILOVER_ANCHORS_MISMATCH');
            }

            foreach ($failoverUrls as $i => $url) {
                $anchor = count($failoverAnchors) === 0
                    ? $primaryAnchors
                    : (count($failoverAnchors) === 1 ? $failoverAnchors[0] : $failoverAnchors[$i]);
                self::validateConfigEntry($url, $anchor, $tlsCaBundle, null);
                $configs[] = [
                    'name' => 'failover-' . ($i + 1),
                    'url' => $url,
                    'trust_anchors' => $anchor,
                    'tls_ca_bundle' => $tlsCaBundle,
                    'untrusted_chain' => null,
                ];
            }
        }

        return $configs;
    }

    public static function fromEnvironment(?callable $envReader = null, string $opensslBinary = 'openssl'): self
    {
        $configs = self::parseProviderConfigsFromEnvironment($envReader);
        $providers = [];
        foreach ($configs as $cfg) {
            $transport = new CurlRfc3161Transport($cfg['url'], $cfg['tls_ca_bundle']);
            $providers[$cfg['name']] = new OpenSslRfc3161Provider(
                $transport,
                $cfg['trust_anchors'],
                $opensslBinary,
                $cfg['untrusted_chain']
            );
        }

        return new self($providers);
    }

    private static function validateConfigEntry(
        string $url,
        string $trustAnchors,
        ?string $tlsCaBundle,
        ?string $untrustedChain
    ): void {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = trim((string) parse_url($url, PHP_URL_HOST));
        if ($scheme !== 'https' || $host === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('TSA_PROVIDER_HTTPS_REQUIRED');
        }
        if ($trustAnchors === '' || !is_file($trustAnchors) || !is_readable($trustAnchors)) {
            throw new InvalidArgumentException('TSA_TRUST_ANCHORS_UNREADABLE');
        }
        if ($tlsCaBundle !== null && (!is_file($tlsCaBundle) || !is_readable($tlsCaBundle))) {
            throw new InvalidArgumentException('TSA_TLS_CA_BUNDLE_UNREADABLE');
        }
        if ($untrustedChain !== null && (!is_file($untrustedChain) || !is_readable($untrustedChain))) {
            throw new InvalidArgumentException('TSA_UNTRUSTED_CHAIN_UNREADABLE');
        }
    }
}
