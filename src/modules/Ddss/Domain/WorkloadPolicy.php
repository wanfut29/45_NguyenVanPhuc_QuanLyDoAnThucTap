<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
final readonly class WorkloadPolicy
{
    public function __construct(public array $quotas, public array $weights, public string $sourceRef,
        public ?VersionedAcademicPolicy $versionedPolicy=null, public array $quotaProvenance=[],
        public string $purpose='UNVERSIONED_ADVISORY_CONFIGURATION')
    {
        Input::reference($sourceRef); $sum=0.0;
        if (!in_array($purpose,['SIMULATION','OPERATIONAL_ADVISORY','UNVERSIONED_ADVISORY_CONFIGURATION'],true)) { throw new DdssException('INVALID_INPUT'); }
        if ($versionedPolicy && $purpose==='UNVERSIONED_ADVISORY_CONFIGURATION') { throw new DdssException('POLICY_INVALID'); }
        foreach (['thesis','internship','council'] as $kind) { $sum+=Input::number($weights[$kind]??null); }
        if (abs($sum-1)>1e-9 || count($weights)!==3) { throw new DdssException('INVALID_INPUT'); }
        foreach ($quotas as $id=>$quota) {
            if (!is_int($id) || $id<1 || !is_array($quota)) { throw new DdssException('INVALID_INPUT'); }
            foreach (['thesis','internship','council'] as $kind) { if (!array_key_exists($kind,$quota)) { throw new DdssException('INVALID_INPUT'); } if ($quota[$kind]!==null) { Input::number($quota[$kind]); } }
        }
    }
}
