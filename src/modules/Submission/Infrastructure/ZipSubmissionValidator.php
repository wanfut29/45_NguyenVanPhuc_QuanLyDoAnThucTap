<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Infrastructure;
use SmartThesis\Modules\Submission\Domain\ArchiveValidatorInterface;
use SmartThesis\Shared\Domain\Result;
final class ZipSubmissionValidator implements ArchiveValidatorInterface
{
    // SECURITY IMPLEMENTATION LIMITS, not academic policy.
    public const MAX_ARCHIVE = 50 * 1024 * 1024;
    public const MAX_ENTRIES = 1000;
    public const MAX_TOTAL = 50 * 1024 * 1024;
    public const MAX_ENTRY = 10 * 1024 * 1024;
    public const MAX_RATIO = 100;
    public const MAX_SOURCE_TOTAL = 256 * 1024; // PHP array-based legacy Winnowing memory bound.
    public function validate(string $path): Result
    {
        return $this->validateArchive($path, true);
    }

    public function validateInternship(string $path): Result
    {
        return $this->validateArchive($path, false);
    }

    private function validateArchive(string $path, bool $requireSource): Result
    {
        $zip = new \ZipArchive();
        if (!is_file($path) || filesize($path) > self::MAX_ARCHIVE) return Result::failure('ZIP vượt giới hạn dung lượng an toàn.');
        if ($zip->open($path, \ZipArchive::CHECKCONS) !== true) return Result::failure('Không thể mở ZIP.');
        try {
            if ($zip->numFiles > self::MAX_ENTRIES) throw new \RuntimeException('ZIP có quá nhiều tệp.');
            $total=0; $sourceTotal=0; $hasPdf=false; $hasSource=false; $seen=[];
            for ($i=0; $i<$zip->numFiles; $i++) {
                $stat=$zip->statIndex($i);
                if (!$stat) throw new \RuntimeException('ZIP metadata không hợp lệ.');
                $name=$stat['name'];
                if (preg_match('~[\x00-\x1f\\\\%:]|^/|(?:^|/)\.\.?(?:/|$)~', $name) || isset($seen[$name])) throw new \RuntimeException('ZIP path không an toàn.');
                $seen[$name]=true;
                $opsys=0; $attributes=0;
                if (!$zip->getExternalAttributesIndex($i,$opsys,$attributes)) throw new \RuntimeException('ZIP attributes unavailable.');
                $kind=($attributes >> 16) & 0170000;
                if ($opsys===3 && !in_array($kind,[0,0100000,0040000],true)) throw new \RuntimeException('ZIP symlink/special entry denied.');
                $size=(int)$stat['size']; $compressed=(int)$stat['comp_size']; $total+=$size;
                if ($size<0 || $compressed<0 || $size>self::MAX_ENTRY || $total>self::MAX_TOTAL || $size>max(1,$compressed)*self::MAX_RATIO ||
                    ($stat['encryption_method'] ?? 0)!==0) throw new \RuntimeException('ZIP vượt giới hạn giải nén an toàn.');
                if (str_ends_with($name,'/')) continue;
                $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
                if ($ext==='pdf') {
                    $pdfChunk = $zip->getFromIndex($i, 65536);
                    if (!is_string($pdfChunk) || !str_starts_with($pdfChunk, '%PDF-')) {
                        throw new \RuntimeException('Nội dung PDF không hợp lệ.');
                    }
                    if (preg_match('/<\?php|<\?=|__halt_compiler\s*\(|<script\b/i', $pdfChunk) === 1
                        || str_starts_with($pdfChunk, 'MZ')
                        || str_starts_with($pdfChunk, "\x7fELF")) {
                        throw new \RuntimeException('Tệp PDF chứa mã thực thi hoặc cấu trúc polyglot bị cấm.');
                    }
                    $hasPdf=true;
                } elseif (in_array($ext, ['doc', 'docx', 'png', 'jpg', 'jpeg', 'gif', 'txt', 'md'], true)) {
                    $docChunk = $zip->getFromIndex($i, 8192);
                    if (is_string($docChunk) && preg_match('/<\?php|<\?=|__halt_compiler\s*\(/i', $docChunk) === 1) {
                        throw new \RuntimeException('Tài liệu đính kèm chứa mã thực thi PHP nhúng bị cấm.');
                    }
                }
                if (in_array($ext,['php','js','py','c','cpp','java','cs','html','css','sql'],true) && !str_contains($name,'__MACOSX')) {
                    $sourceTotal+=$size;
                    if ($sourceTotal>self::MAX_SOURCE_TOTAL) throw new \RuntimeException('Mã nguồn vượt giới hạn xử lý an toàn.');
                    $content=$zip->getFromIndex($i);
                    if ($content===false) throw new \RuntimeException('Không đọc được mã nguồn.');
                    if (trim($content)!=='' && !str_contains($content,"\0")) $hasSource=true;
                }
            }
            if (!$hasPdf) throw new \RuntimeException('Thiếu file báo cáo (.PDF).');
            if ($requireSource && !$hasSource) throw new \RuntimeException('Thiếu mã nguồn sản phẩm phần mềm.');
            return Result::success();
        } catch (\Throwable $e) { return Result::failure($e->getMessage(),'INVALID_ARCHIVE'); }
        finally { $zip->close(); }
    }
}
