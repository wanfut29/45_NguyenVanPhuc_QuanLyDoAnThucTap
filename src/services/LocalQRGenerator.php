<?php
declare(strict_types=1);
namespace App\Services;
require_once __DIR__.'/../vendor/autoload.php';

use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

/** Offline encoder. It never fetches a remote image or substitutes a decorative QR. */
final class LocalQRGenerator
{
    public static function generateBase64(string $data): string
    {
        if ($data === '' || strlen($data) > 1024 || preg_match('/[\x00-\x1f\x7f<>]/', $data)) {
            throw new \InvalidArgumentException('INVALID_QR_PAYLOAD');
        }
        $png = (new Writer(new GDLibRenderer(480, 4)))->writeString($data);
        return 'data:image/png;base64,'.base64_encode($png);
    }
}
