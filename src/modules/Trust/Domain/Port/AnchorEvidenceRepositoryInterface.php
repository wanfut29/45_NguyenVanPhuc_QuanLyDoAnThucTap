<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Trust\Domain\Port;
interface AnchorEvidenceRepositoryInterface
{
    public function withLock(callable $action): mixed;
    public function transactionPath(int $batchId): string;
    public function deploymentPath(): string;
    public function loadBatch(int $id): ?array;
    public function loadRoot(string $root): ?array;
    public function loadFactProof(string $reference): ?array;
    public function saveBatch(int $id,array $data): void;
}
