<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
final readonly class WarningPolicy
{
    public function __construct(public int $nearDeadlineDays, public string $sourceRef)
    {
        if ($nearDeadlineDays<0 || $nearDeadlineDays>365) { throw new DdssException('INVALID_INPUT'); }
        Input::reference($sourceRef);
    }

    public static function fromVersioned(VersionedAcademicPolicy $policy,\DateTimeImmutable $at,string $purpose): self
    {
        $gate=$policy->admission($purpose,$at);
        if (!$gate['allowed']) { throw new DdssException($gate['reason']); }
        $warning=$policy->record['parameters']['warning']??[];
        if (!is_int($warning['near_deadline_days']??null) || !is_string($warning['approval_reference']??null) || trim($warning['approval_reference'])==='') { throw new DdssException('POLICY_REQUIRED'); }
        if (($warning['basis']??null)!=='INTERNAL_EARLY_WARNING' || ($warning['unit']??null)!=='CALENDAR_DAYS') { throw new DdssException('POLICY_INVALID'); }
        return new self($warning['near_deadline_days'],$warning['approval_reference']);
    }
}
