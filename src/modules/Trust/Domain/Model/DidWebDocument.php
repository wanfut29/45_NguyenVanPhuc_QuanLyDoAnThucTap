<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use InvalidArgumentException;

/**
 * Pure Domain builder for W3C DID Core 1.0 did:web Documents with Multikey Ed25519 keys.
 */
final class DidWebDocument
{
    private const ED25519_MULTICODEC_PREFIX = "\xed\x01";

    /**
     * @param string[] $pathSegments
     */
    public static function didFromDomain(string $domain, array $pathSegments = []): string
    {
        $normalized = strtolower(trim($domain));
        if ($normalized === ''
            || preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+(?::[0-9]{1,5})?$/D', $normalized) !== 1) {
            throw new InvalidArgumentException('INVALID_DID_WEB_DOMAIN');
        }

        if (str_contains($normalized, ':')) {
            [, $portStr] = explode(':', $normalized, 2);
            $port = (int) $portStr;
            if ($port < 1 || $port > 65535) {
                throw new InvalidArgumentException('INVALID_DID_WEB_PORT');
            }
        }

        $did = 'did:web:' . str_replace(':', '%3A', $normalized);
        foreach ($pathSegments as $segment) {
            if (!is_string($segment)
                || $segment === '.'
                || $segment === '..'
                || preg_match('/^[a-zA-Z0-9._-]+$/D', $segment) !== 1) {
                throw new InvalidArgumentException('INVALID_DID_WEB_PATH');
            }
            $did .= ':' . $segment;
        }

        return $did;
    }

    public static function ed25519PublicKeyToMultibase(string $publicKeyHex): string
    {
        if (preg_match('/^[a-fA-F0-9]{64}$/D', $publicKeyHex) !== 1) {
            throw new InvalidArgumentException('INVALID_ED25519_PUBLIC_KEY');
        }
        $rawKey = hex2bin(strtolower($publicKeyHex));
        if ($rawKey === false || strlen($rawKey) !== 32) {
            throw new InvalidArgumentException('INVALID_ED25519_PUBLIC_KEY');
        }

        return 'z' . Base58Btc::encode(self::ED25519_MULTICODEC_PREFIX . $rawKey);
    }

    public static function multibaseToEd25519PublicKeyHex(string $multibase): string
    {
        if (!str_starts_with($multibase, 'z') || strlen($multibase) < 2) {
            throw new InvalidArgumentException('INVALID_MULTIBASE_ED25519_KEY');
        }
        $decoded = Base58Btc::decode(substr($multibase, 1));
        if (strlen($decoded) !== 34 || !str_starts_with($decoded, self::ED25519_MULTICODEC_PREFIX)) {
            throw new InvalidArgumentException('INVALID_MULTIBASE_ED25519_KEY');
        }

        return bin2hex(substr($decoded, 2));
    }

    /**
     * @param string[] $pathSegments
     * @return array<string, mixed>
     */
    public static function build(
        string $domain,
        string $publicKeyHex,
        string $keyFragment = 'key-1',
        ?string $statusListUrl = null,
        array $pathSegments = []
    ): array {
        if (preg_match('/^[a-zA-Z0-9._-]{1,64}$/D', $keyFragment) !== 1) {
            throw new InvalidArgumentException('INVALID_KEY_FRAGMENT');
        }

        $did = self::didFromDomain($domain, $pathSegments);
        $vmId = $did . '#' . $keyFragment;
        $multibase = self::ed25519PublicKeyToMultibase($publicKeyHex);

        $doc = [
            '@context' => [
                'https://www.w3.org/ns/did/v1',
                'https://w3id.org/security/multikey/v1',
            ],
            'id' => $did,
            'verificationMethod' => [
                [
                    'id' => $vmId,
                    'type' => 'Multikey',
                    'controller' => $did,
                    'publicKeyMultibase' => $multibase,
                ],
            ],
            'assertionMethod' => [$vmId],
            'authentication' => [$vmId],
        ];

        if ($statusListUrl !== null) {
            $parsed = parse_url($statusListUrl);
            if (!is_array($parsed)
                || strtolower((string) ($parsed['scheme'] ?? '')) !== 'https'
                || trim((string) ($parsed['host'] ?? '')) === ''
                || filter_var($statusListUrl, FILTER_VALIDATE_URL) === false) {
                throw new InvalidArgumentException('INVALID_HTTPS_STATUS_LIST_URL');
            }
            $doc['service'] = [
                [
                    'id' => $did . '#credential-status',
                    'type' => 'BitstringStatusListService',
                    'serviceEndpoint' => $statusListUrl,
                ],
            ];
        }

        return $doc;
    }
}
