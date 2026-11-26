<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Infrastructure;
use SmartThesis\Modules\Submission\Domain\ArtifactReference;
use SmartThesis\Modules\Submission\Domain\StoredArtifactReaderInterface;
final class StoredArtifactReader implements StoredArtifactReaderInterface
{
    public function withLocalCopy(string $pointer, callable $operation): mixed
    {
        $canonical=ArtifactReference::canonical($pointer);
        if (!$canonical) throw new \RuntimeException('Invalid stored artifact.');
        if (str_starts_with($canonical,'local://')) {
            $path=LocalArtifactPath::resolve($canonical);
            if (!$path) throw new \RuntimeException('Artifact unavailable or outside storage root.');
            return $operation($path);
        }
        require_once dirname(__DIR__,3).'/services/GoogleDriveService.php';
        $service=new \GoogleDriveService();
        $id=substr($canonical,9);
        $metadata=$service->getFileMetadata($id);
        if (!$metadata || (int)($metadata->size ?? 0) > 50*1024*1024) throw new \RuntimeException('Artifact metadata invalid.');
        $stream=$service->downloadFile($id);
        $temp=tempnam(sys_get_temp_dir(),'submission_scan_');
        if (!$temp) throw new \RuntimeException('Cannot create scan temporary file.');
        try {
            $handle=fopen($temp,'wb');
            if (!$handle) throw new \RuntimeException('Cannot write scan temporary file.');
            try {
                $total=0;
                while (!$stream->eof()) {
                    $chunk=$stream->read(8192); $total+=strlen($chunk);
                    if ($total>50*1024*1024) throw new \RuntimeException('Artifact exceeds scan size limit.');
                    if (fwrite($handle,$chunk)!==strlen($chunk)) throw new \RuntimeException('Temporary write failed.');
                }
            } finally { fclose($handle); }
            return $operation($temp);
        } finally { unlink($temp); }
    }
}
