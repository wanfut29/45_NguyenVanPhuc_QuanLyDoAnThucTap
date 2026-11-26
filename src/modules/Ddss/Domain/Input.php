<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Domain;
final class Input
{
    public static function id(int $id): int
    {
        if ($id < 1) { throw new DdssException('INVALID_INPUT'); }
        return $id;
    }
    public static function ids(array $ids): array
    {
        if (count($ids) > 5000 || !array_is_list($ids)) { throw new DdssException('INVALID_INPUT'); }
        foreach ($ids as $id) { if (!is_int($id)) { throw new DdssException('INVALID_INPUT'); } self::id($id); }
        $ids = array_values(array_unique($ids)); sort($ids, SORT_NUMERIC); return $ids;
    }
    public static function reference(string $ref): string
    {
        if (trim($ref) === '' || strlen($ref) > 256 || preg_match('/[\x00-\x1f]/', $ref)) { throw new DdssException('INVALID_INPUT'); }
        return $ref;
    }
    public static function number(mixed $value, float $minimum = 0): float
    {
        if ((!is_int($value) && !is_float($value)) || !is_finite((float)$value) || $value < $minimum) { throw new DdssException('INVALID_INPUT'); }
        return (float)$value;
    }
    public static function canonical(mixed $value): mixed
    {
        if (!is_array($value)) { return $value; }
        if (!array_is_list($value)) { ksort($value, SORT_STRING); }
        return array_map(self::canonical(...), $value);
    }
    public static function hash(array $value): string
    {
        return hash('sha256', json_encode(self::canonical($value), JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE));
    }
}
