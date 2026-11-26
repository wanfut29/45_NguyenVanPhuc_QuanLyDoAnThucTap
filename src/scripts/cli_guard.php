<?php

declare(strict_types=1);

/**
 * Internal CLI Execution Guard (M7.1A - P0-03)
 * Prevents execution of maintenance, inspection, and migration scripts via HTTP web context.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit("404 Not Found\n");
}
