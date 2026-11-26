<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Application;
use SmartThesis\Modules\Ddss\Domain\Snapshot;
final readonly class ResultDto implements \JsonSerializable
{
    public function __construct(public string $kind, public string $status, public Snapshot $snapshot,
        public array $data, public array $warnings = []) {}
    public function jsonSerialize(): array
    {
        return ['contract_version'=>'1.0','kind'=>$this->kind,'status'=>$this->status,'advisory_only'=>true,
            'snapshot'=>$this->snapshot->metadata(),'data'=>$this->data,'warnings'=>$this->warnings];
    }
}
