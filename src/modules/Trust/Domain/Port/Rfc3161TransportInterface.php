<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Trust\Domain\Port;

use SmartThesis\Modules\Trust\Domain\Model\Rfc3161TransportResponse;

interface Rfc3161TransportInterface
{
    public function exchange(string $requestDer): Rfc3161TransportResponse;
}
