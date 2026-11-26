<?php

declare(strict_types=1);
namespace SmartThesis\Modules\Evaluation\Domain;

/** Project adoption of supplied draft Article 9, not an enacted-law assertion. */
final class RegulationAssessmentPolicy
{
    public const VERSION = 'DOCX-48dc0958-ARTICLE9-2026-10-07';

    public static function score(mixed $value): float
    {
        if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 0 || (float)$value > 10) {
            throw new \DomainException('Điểm phải là số hữu hạn từ 0 đến 10; ô trống không phải điểm 0.');
        }
        return (float)$value;
    }

    public static function calculate(bool $internship, mixed $tp1, mixed $tp2, array $assessors): array
    {
        $required = $internship ? ['supervisor','examiner'] : ['supervisor','chair','secretary','examiner'];
        $values = [];
        foreach ($required as $role) {
            if (!array_key_exists($role, $assessors)) {
                throw new \DomainException('Thiếu phiếu chấm: '.$role);
            }
            $values[$role] = self::score($assessors[$role]);
        }
        $tp1 = self::score($tp1);
        $tp2 = self::score($tp2);
        $professional = array_sum($values) / count($required);
        $panel = $internship ? [] : [$values['chair'],$values['secretary'],$values['examiner']];
        return [
            'policy_version'=>self::VERSION, 'tp1'=>$tp1, 'tp2'=>$tp2,
            'tp3'=>$internship ? null : $professional,
            'tp4'=>$internship ? $professional : null,
            'supervisor'=>$values['supervisor'], 'examiner'=>$values['examiner'],
            'council'=>$internship ? null : array_sum($panel)/3,
            'chair'=>$values['chair'] ?? null, 'secretary'=>$values['secretary'] ?? null,
            'discrepancy'=>!$internship && max($panel)-min($panel)>2.0,
            'final'=>self::finalScore($tp1,$tp2,$professional),
        ];
    }
    /** Article9 calculation, Article14 penalty applied before the single rounding. */
    public static function finalScore(float $tp1,float $tp2,float $professional,int $penalty=0,bool $failure=false): float
    {
        foreach ([$tp1,$tp2,$professional] as $value) self::score($value);
        if (!in_array($penalty,[0,1,2,3],true)) throw new \DomainException('Mức chế tài không hợp lệ.');
        return $failure?0.0:round((0.3*$tp1+0.1*$tp2+0.6*$professional)*match($penalty){2=>0.75,3=>0.5,default=>1.0},1);
    }
}
