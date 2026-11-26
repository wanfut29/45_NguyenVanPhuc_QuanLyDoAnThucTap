<?php
declare(strict_types=1);

/** Fixed Google endpoints; system trust store or PHP openssl.cafile. No redirects. */
final class GoogleIntegrationHttp
{
    private const ENDPOINTS = [
        'https://www.google.com/recaptcha/api/siteverify',
        'https://oauth2.googleapis.com/token',
        'https://www.googleapis.com/oauth2/v2/userinfo',
    ];

    public static function tlsOptions(): array
    {
        $options = ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false];
        $ca = ini_get('openssl.cafile');
        if (is_string($ca) && $ca !== '') {
            if (!is_readable($ca)) {
                throw new RuntimeException('TRUSTED_CA_UNAVAILABLE');
            }
            $options['cafile'] = $ca;
        }
        return $options;
    }

    public static function request(string $url, string $method, array $data = [], string $bearer = ''): ?array
    {
        if (!in_array($url, self::ENDPOINTS, true) || !in_array($method, ['GET', 'POST'], true)
            || strpbrk($bearer, "\r\n") !== false) {
            return null;
        }
        try {
            $headers = "Accept: application/json\r\n";
            if ($method === 'POST') {
                $headers .= "Content-Type: application/x-www-form-urlencoded\r\n";
            }
            if ($bearer !== '') {
                $headers .= "Authorization: Bearer " . $bearer . "\r\n";
            }
            $context = stream_context_create([
                'http' => ['method' => $method, 'header' => $headers,
                    'content' => $method === 'POST' ? http_build_query($data) : '',
                    'timeout' => 10, 'follow_location' => 0, 'ignore_errors' => true],
                'ssl' => self::tlsOptions(),
            ]);
            $result = @file_get_contents($url, false, $context, 0, 65536);
            $status = $http_response_header[0] ?? '';
            if ($result === false || preg_match('/^HTTP\/\S+ 200(?: |$)/', $status) !== 1) {
                return null;
            }
            $decoded = json_decode($result, true, 32, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : null;
        } catch (Throwable $e) {
            // Never log request bodies, bearer tokens or provider responses.
            return null;
        }
    }
}
