<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Infrastructure\Timestamp;

use InvalidArgumentException;
use RuntimeException;
use SmartThesis\Modules\Trust\Domain\Model\Rfc3161TransportResponse;
use SmartThesis\Modules\Trust\Domain\Port\Rfc3161TransportInterface;

final class CurlRfc3161Transport implements Rfc3161TransportInterface
{
    public function __construct(
        private readonly string $tsaUrl,
        private readonly ?string $tlsCaBundle = null,
        private readonly int $connectTimeoutSeconds = 5,
        private readonly int $requestTimeoutSeconds = 10,
        private readonly int $maxResponseBytes = 32_768
    ) {
        $scheme = strtolower((string) parse_url($this->tsaUrl, PHP_URL_SCHEME));
        if ($scheme !== 'https') {
            throw new InvalidArgumentException('Production TSA transport requires HTTPS.');
        }
        if ($this->tlsCaBundle !== null && !is_readable($this->tlsCaBundle)) {
            throw new InvalidArgumentException('Configured TLS CA bundle is not readable.');
        }
        if ($this->connectTimeoutSeconds < 1 || $this->requestTimeoutSeconds < 1
            || $this->maxResponseBytes < 1) {
            throw new InvalidArgumentException('TSA transport limits must be positive.');
        }
    }

    public function exchange(string $requestDer): Rfc3161TransportResponse
    {
        if ($requestDer === '') {
            throw new InvalidArgumentException('RFC 3161 request must not be empty.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('TSA_TRANSPORT_UNAVAILABLE');
        }

        $responseBody = '';
        $tooLarge = false;
        $handle = curl_init($this->tsaUrl);
        if ($handle === false) {
            throw new RuntimeException('TSA_TRANSPORT_UNAVAILABLE');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/timestamp-query',
                'Accept: application/timestamp-reply',
            ],
            CURLOPT_POSTFIELDS => $requestDer,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeoutSeconds,
            CURLOPT_TIMEOUT => $this->requestTimeoutSeconds,
            CURLOPT_WRITEFUNCTION => function ($unused, string $chunk) use (&$responseBody, &$tooLarge): int {
                if (strlen($responseBody) + strlen($chunk) > $this->maxResponseBytes) {
                    $tooLarge = true;
                    return 0;
                }
                $responseBody .= $chunk;
                return strlen($chunk);
            },
        ];
        if ($this->tlsCaBundle !== null) {
            $options[CURLOPT_CAINFO] = $this->tlsCaBundle;
        }

        curl_setopt_array($handle, $options);
        $ok = curl_exec($handle);
        $errorNumber = curl_errno($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $contentType = (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE);
        curl_close($handle);

        if ($tooLarge) {
            throw new RuntimeException('TSA_RESPONSE_TOO_LARGE');
        }
        if ($ok === false || $errorNumber !== 0) {
            throw new RuntimeException('TSA_TRANSPORT_FAILED');
        }

        return new Rfc3161TransportResponse($statusCode, $responseBody, $contentType);
    }
}
