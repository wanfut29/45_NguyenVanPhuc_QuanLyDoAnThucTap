<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Domain;
use SmartThesis\Shared\Domain\Result;
interface ArchiveValidatorInterface
{
    public function validate(string $path): Result;
    public function validateInternship(string $path): Result;
}

