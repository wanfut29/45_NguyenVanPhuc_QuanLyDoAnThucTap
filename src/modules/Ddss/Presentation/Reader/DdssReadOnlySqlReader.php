<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Ddss\Presentation\Reader;
/** @deprecated SQL projection ownership moved to Infrastructure/SqlSnapshotRepository. */
final class DdssReadOnlySqlReader
{
    public function __construct(\PDO $pdo) { throw new \LogicException('DDSS_LEGACY_READER_RETIRED'); }
}
