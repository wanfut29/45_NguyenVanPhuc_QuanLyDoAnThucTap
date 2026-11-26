<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Domain;
interface OutlineReceiptRepositoryInterface extends OutlineCheckStateRepositoryInterface
{
    public function acquireContentLock(string $hash): void;
    public function releaseContentLock(string $hash): void;
    public function receipt(int $registrationId): ?array;
    public function version(int $registrationId): string;
    public function saveReceipt(int $registrationId, array $receipt, int $actorId, string $address): void;
    public function isPointerReferenced(string $pointer): bool;
    public function cleanupFailed(int $registrationId, int $actorId, string $pointer, string $address): void;
}
