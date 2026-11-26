<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Model;

final readonly class Rfc3161TransportResponse
{
    public function __construct(
        public int $statusCode,
        public string $body,
        public string $contentType = ''
    ) {
    }
}
