<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Domain;

/** Controlled storage identity parsing; never establishes ownership. */
final class ArtifactReference
{
    public static function canonical(string $value): ?string
    {
        if ($value !== trim($value) || $value === '' || strlen($value) > 2048 ||
            preg_match('/[\x00-\x20\x7f\\\\]/', $value) || str_contains($value, '%')) {
            return null; // Encoded identifiers are not part of the storage contract.
        }
        if (preg_match('~^https://drive\.google\.com/file/d/([A-Za-z0-9_-]+)/?(?:view|preview|edit)?(?:\?[^#]*)?$~D', $value, $m)) {
            return 'gdrive://' . $m[1];
        }
        if (preg_match('~^https://drive\.google\.com/(?:open|uc)\?id=([A-Za-z0-9_-]+)(?:&export=download)?$~D', $value, $m)) {
            return 'gdrive://' . $m[1];
        }
        if (preg_match('~^(?:gdrive://)?([A-Za-z0-9_-]+)$~D', $value, $m)) {
            return 'gdrive://' . $m[1];
        }
        $key = str_starts_with($value, 'local://') ? substr($value, 8) : $value;
        if (!preg_match('~^[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)+$~D', $key)) {
            return null;
        }
        foreach (explode('/', $key) as $part) {
            if ($part === '.' || $part === '..') return null;
        }
        return 'local://' . $key;
    }
}
