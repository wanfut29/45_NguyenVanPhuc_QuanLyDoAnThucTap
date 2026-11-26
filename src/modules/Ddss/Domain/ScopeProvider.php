<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
interface ScopeProvider { public function resolve(int $actorId, int $facultyId, int $roundId): ScopeGrant; }
