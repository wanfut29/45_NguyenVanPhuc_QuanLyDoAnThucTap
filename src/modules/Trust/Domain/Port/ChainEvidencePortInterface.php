<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Domain\Port;
interface ChainEvidencePortInterface extends BlockchainAnchorPortInterface
{
    public function evidence(string $root): ?array;
}
