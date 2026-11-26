<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

use InvalidArgumentException;

/**
 * Pure Domain implementation of W3C Bitstring Status List v1.0 (GZIP + base64url multibase 'u...').
 * Ensures >= 131,072 bits (16 KB raw) to protect holder herd privacy.
 */
final class BitstringStatusList
{
    public const MIN_BIT_LENGTH = 131072;

    public static function indexForOpaqueRef(string $opaqueRef, int $bitLength = self::MIN_BIT_LENGTH): int
    {
        if (trim($opaqueRef) === '') {
            throw new InvalidArgumentException('OPAQUE_STATUS_REF_REQUIRED');
        }
        if ($bitLength < self::MIN_BIT_LENGTH || $bitLength % 8 !== 0) {
            throw new InvalidArgumentException('INVALID_STATUS_LIST_BIT_LENGTH');
        }

        $digest = hash('sha256', 'smart-thesis:status-list:v1:' . $opaqueRef);
        $unsigned32 = (int) hexdec(substr($digest, 0, 8));

        return $unsigned32 % $bitLength;
    }

    /**
     * @param int[] $revokedIndices
     */
    public static function encodeRevokedIndices(array $revokedIndices, int $bitLength = self::MIN_BIT_LENGTH): string
    {
        if ($bitLength < self::MIN_BIT_LENGTH || $bitLength % 8 !== 0) {
            throw new InvalidArgumentException('INVALID_STATUS_LIST_BIT_LENGTH');
        }

        $bytes = str_repeat("\x00", intdiv($bitLength, 8));
        foreach ($revokedIndices as $idx) {
            if (!is_int($idx) || $idx < 0 || $idx >= $bitLength) {
                throw new InvalidArgumentException('STATUS_LIST_INDEX_OUT_OF_RANGE');
            }
            $byteIndex = intdiv($idx, 8);
            $bitOffset = 7 - ($idx % 8);
            $bytes[$byteIndex] = chr(ord($bytes[$byteIndex]) | (1 << $bitOffset));
        }

        $compressed = gzencode($bytes, 9);
        if (!is_string($compressed)) {
            throw new InvalidArgumentException('STATUS_LIST_COMPRESSION_FAILED');
        }

        return 'u' . rtrim(strtr(base64_encode($compressed), '+/', '-_'), '=');
    }

    public static function isRevoked(string $encodedList, int $index): bool
    {
        if ($index < 0 || !str_starts_with($encodedList, 'u') || strlen($encodedList) < 2) {
            throw new InvalidArgumentException('INVALID_ENCODED_STATUS_LIST');
        }

        $b64Url = substr($encodedList, 1);
        if (preg_match('/^[A-Za-z0-9_-]+$/D', $b64Url) !== 1) {
            throw new InvalidArgumentException('INVALID_ENCODED_STATUS_LIST');
        }

        $padded = strtr($b64Url, '-_', '+/');
        $mod4 = strlen($padded) % 4;
        if ($mod4 !== 0) {
            $padded .= str_repeat('=', 4 - $mod4);
        }

        $compressed = base64_decode($padded, true);
        if ($compressed === false) {
            throw new InvalidArgumentException('INVALID_ENCODED_STATUS_LIST');
        }

        $raw = @gzdecode($compressed);
        if (!is_string($raw)) {
            throw new InvalidArgumentException('INVALID_ENCODED_STATUS_LIST');
        }

        $totalBits = strlen($raw) * 8;
        if ($totalBits < self::MIN_BIT_LENGTH || $index >= $totalBits) {
            throw new InvalidArgumentException('STATUS_LIST_INDEX_OUT_OF_RANGE');
        }

        $byteIndex = intdiv($index, 8);
        $bitOffset = 7 - ($index % 8);

        return ((ord($raw[$byteIndex]) >> $bitOffset) & 1) === 1;
    }

    /**
     * @return array<string, mixed>
     */
    public static function buildCredential(
        string $statusListId,
        string $issuerDid,
        string $encodedList,
        string $validFromUtc,
        string $statusPurpose = 'revocation'
    ): array {
        if (!in_array($statusPurpose, ['revocation', 'suspension'], true)) {
            throw new InvalidArgumentException('INVALID_STATUS_PURPOSE');
        }

        $parsed = parse_url($statusListId);
        if (!is_array($parsed)
            || strtolower((string) ($parsed['scheme'] ?? '')) !== 'https'
            || trim((string) ($parsed['host'] ?? '')) === ''
            || filter_var($statusListId, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('INVALID_STATUS_LIST_ID');
        }

        if (!str_starts_with($issuerDid, 'did:') || trim($issuerDid) === '') {
            throw new InvalidArgumentException('INVALID_ISSUER_DID');
        }
        if (!str_starts_with($encodedList, 'u') || strlen($encodedList) < 2) {
            throw new InvalidArgumentException('INVALID_ENCODED_STATUS_LIST');
        }
        if (trim($validFromUtc) === '') {
            throw new InvalidArgumentException('VALID_FROM_UTC_REQUIRED');
        }

        return [
            '@context' => [
                'https://www.w3.org/ns/credentials/v2',
            ],
            'id' => $statusListId,
            'type' => ['VerifiableCredential', 'BitstringStatusListCredential'],
            'issuer' => $issuerDid,
            'validFrom' => $validFromUtc,
            'credentialSubject' => [
                'id' => $statusListId . '#list',
                'type' => 'BitstringStatusList',
                'statusPurpose' => $statusPurpose,
                'encodedList' => $encodedList,
            ],
        ];
    }
}
