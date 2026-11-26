<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Infrastructure;
use SmartThesis\Modules\Submission\Domain\ArtifactReference;
use SmartThesis\Shared\Infrastructure\Storage\LocalStorageAdapter;
final class LocalArtifactPath
{
    public static function root(): string {
        return LocalStorageAdapter::resolveBaseDirectory();
    }
    public static function resolve(string $reference): ?string {
        $canonical=ArtifactReference::canonical($reference);
        if (!$canonical || !str_starts_with($canonical,'local://')) return null;
        $root=realpath(self::root());
        $path=$root ? realpath($root.'/'.substr($canonical,8)) : false;
        return $path && is_file($path) && str_starts_with($path,$root.DIRECTORY_SEPARATOR) ? $path : null;
    }
}
