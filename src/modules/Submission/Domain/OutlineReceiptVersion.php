<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Domain;
final class OutlineReceiptVersion
{
    public static function fields(array $projection): string
    {
        return hash('sha256',"outline-receipt-scope:v1\0".json_encode($projection,JSON_THROW_ON_ERROR));
    }
    public static function of(?Outline $outline): string
    {
        return hash('sha256', "outline-receipt:v1\0".($outline?->getFilePath() ?? '')."\0".($outline?->getContentHash() ?? '')."\0".($outline?->getStatus()->getValue() ?? 'none'));
    }
}
