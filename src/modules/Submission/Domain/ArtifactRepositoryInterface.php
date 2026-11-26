<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Domain;
interface ArtifactRepositoryInterface
{
    /** Exact canonical matches with persisted registration ownership. */
    public function findArtifacts(string $canonical): array;
}
