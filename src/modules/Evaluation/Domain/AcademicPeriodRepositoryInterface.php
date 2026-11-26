<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;
interface AcademicPeriodRepositoryInterface
{
 public function transaction(callable $operation): mixed;
 public function role(int $actor): ?string;
 public function bind(int $registration,int $round,int $actor,string $reason): array;
}
