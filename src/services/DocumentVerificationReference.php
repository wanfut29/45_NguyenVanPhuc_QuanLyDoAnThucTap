<?php
declare(strict_types=1);
namespace App\Services;

/** Read-only public reference; deliberately distinct from the internship onboarding bearer. */
final class DocumentVerificationReference
{
    public const DOMAIN = 'Smart-Thesis:letter-public:v1:';

    public static function publicToken(mixed $issuanceToken): ?string
    {
        if (!is_string($issuanceToken) || !preg_match('/\A[0-9a-f]{32}\z/D', $issuanceToken)) return null;
        return hash('sha256', self::DOMAIN.$issuanceToken);
    }

    public static function validPublicToken(mixed $token): bool
    {
        return is_string($token) && preg_match('/\A[0-9a-f]{64}\z/D', $token) === 1;
    }

    public static function letterUrl(array $letter): ?string
    {
        if (($letter['status'] ?? '') !== 'issued' || empty($letter['issued_at'])) return null;
        $token = self::publicToken($letter['qr_token'] ?? null);
        $origin = self::configuredBaseUrl();
        return $token !== null && $origin !== null ? $origin.'/verify-letter.php?token='.$token : null;
    }

    /** Returns validated APP_URL origin or local loopback origin for internal check-in QR generation. */
    public static function safeOrigin(string $fallbackPrefix = ''): string
    {
        return self::configuredBaseUrl() ?? ('http://127.0.0.1' . $fallbackPrefix);
    }

    public static function configuredBaseUrl(): ?string
    {
        // Never derive the verification origin from a caller-controlled Host header.
        $url = getenv('APP_URL') ?: '';
        if ($url === '' || strlen($url) > 350 || preg_match('/[\x00-\x20\x7f<>"\'\\\\]/', $url)) return null;
        if (filter_var($url, FILTER_VALIDATE_URL) === false) return null;
        $p = parse_url($url);
        if ($p === false || empty($p['host']) || isset($p['user']) || isset($p['pass']) || isset($p['query']) || isset($p['fragment'])) return null;
        $scheme = $p['scheme'] ?? '';
        $local = in_array($p['host'], ['localhost', '127.0.0.1', '[::1]'], true);
        if ($scheme !== 'https' && !($scheme === 'http' && $local)) return null;
        $path = $p['path'] ?? '';
        if (!preg_match('~\A(?:/[a-zA-Z0-9_-]+)*/?\z~D', $path)) return null;
        return rtrim($url, '/');
    }
}
