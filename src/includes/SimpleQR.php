<?php
declare(strict_types=1);
require_once __DIR__.'/../services/LocalQRGenerator.php';
/** Compatibility entrypoint for the canonical offline encoder. */
final class SimpleQR
{
    public static function getBase64(string $data, int $size = 3): string
    {
        return \App\Services\LocalQRGenerator::generateBase64($data);
    }
}
