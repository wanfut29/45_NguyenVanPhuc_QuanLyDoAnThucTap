<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Academic\Domain;
interface AcademicDocumentRepositoryInterface
{
    public function transaction(callable $operation): mixed;
    public function context(int $actor,array $scope): array;
    public function find(int $id,int $actor,bool $lock=false): array;
    public function listing(int $actor,array $scope): array;
    public function create(array $document): int;
    public function save(int $id,array $document): void;
    public function audit(int $actor,int $id,string $action,array $detail): void;
    public function findRequest(int $actor,string $requestId): ?array;
}
