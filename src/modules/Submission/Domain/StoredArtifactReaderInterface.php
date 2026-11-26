<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Domain;
interface StoredArtifactReaderInterface { public function withLocalCopy(string $pointer, callable $operation): mixed; }
