<?php

declare(strict_types=1);

namespace SmartThesis\Shared\Infrastructure\Trust;

use SmartThesis\Modules\Profile\Domain\ProfileMerkleRuntimePortInterface;
use SmartThesis\Modules\Profile\Infrastructure\DefaultProfileMerkleRuntime;

/**
 * Shared infrastructure factory resolving default runtime ports for profile Merkle verification.
 */
final class ProfileMerkleRuntimeFactory
{
    public static function createDefault(): ProfileMerkleRuntimePortInterface
    {
        return new DefaultProfileMerkleRuntime();
    }

    public static function clearCache(): void
    {
        DefaultProfileMerkleRuntime::clearCache();
    }
}
