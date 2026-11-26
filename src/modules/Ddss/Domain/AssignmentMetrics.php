<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
/** Descriptive count metrics, not FTE/hours or institutional capacity. */
final class AssignmentMetrics
{
    public static function summarize(array $counts): array
    {
        foreach($counts as $count) { if (!is_int($count) || $count<0 || $count>floor(sqrt(PHP_INT_MAX/max(1,count($counts))))) { throw new DdssException('INVALID_INPUT'); } }
        $n=count($counts);$sum=array_sum($counts);$mean=$n?$sum/$n:null;
        $squared=array_sum(array_map(static fn(int $v):int=>$v*$v,$counts));
        return ['count'=>$n,'total'=>$sum,'mean'=>$mean,'population_variance'=>$n?$squared/$n-$mean*$mean:null,
            'sum_squared_load'=>$squared,'maximum'=>$n?max($counts):null,'minimum'=>$n?min($counts):null];
    }
}
