<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
final class DdssException extends \DomainException
{
    public function __construct(public readonly string $errorCode) { parent::__construct($errorCode); }
}
