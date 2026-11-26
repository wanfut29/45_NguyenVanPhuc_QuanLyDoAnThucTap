<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;
interface AssessmentAuditRepositoryInterface
{ public function audit(int $registration,int $actor,string $action,array $before,array $after): void; }
