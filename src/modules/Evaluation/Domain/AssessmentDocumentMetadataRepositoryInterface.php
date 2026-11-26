<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;
interface AssessmentDocumentMetadataRepositoryInterface
{
    public function metadata(int $registration): array;
    public function people(array $ids): array;
    public function grade(int $registration): ?array;
    public function template(): array;
    public function publicationReady(int $registration,int $now): bool;
}
