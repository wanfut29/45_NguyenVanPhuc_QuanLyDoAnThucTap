<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Infrastructure;
use ZipArchive;
/** Existing local Winnowing implementation, separated from Drive/AI construction. */
final class CodeIntegrityScan
{
    public function __construct(private SqlCodeIntegrityRepository $repository) {}
    public function scanCodeSimilarity(int $submissionId, string $filePath): array
    {
        if (!file_exists($filePath)) {
            error_log("[IntegrityService] File không tồn tại: $filePath");
            return ['score' => 0, 'status' => 'error'];
        }

        // 1. Kiểm tra mã băm toàn cục (SHA-256) - Phát hiện file giống hệt nhau 100% với nhóm ngoài
        $fileHash = hash_file('sha256', $filePath);
        $duplicate = $this->repository->duplicate($fileHash, $submissionId);

        if ($duplicate) {
            $max_score = 100.00;
            $status = 'failed';
            $matches = [[
                'submission_id' => $duplicate['registration_id'],
                'score' => 100,
                'matched_count' => 'identity match'
            ]];

            $this->repository->saveResult($submissionId, 100.0, $fileHash, $matches);

            return [
                'score' => 100,
                'peer_similarity_score' => 100.0,
                'self_lineage_overlap_score' => 0.0,
                'status' => 'failed',
                'matches' => $matches,
                'lineage_matches' => [],
            ];
        }

        $lineageDup = $this->repository->findLineageDuplicate($fileHash, $submissionId);

        // 2. Trích xuất mã nguồn từ ZIP
        $files = $this->extractCodeFromZip($filePath);
        if (empty($files)) {
            if ($lineageDup !== null) {
                $lineageMatches = [[
                    'submission_id' => (int)$lineageDup['id'],
                    'registration_id' => (int)$lineageDup['registration_id'],
                    'score' => 100.0,
                    'matched_count' => 'lineage identity match',
                ]];
                $details = [
                    'peer_matches' => [],
                    'lineage_matches' => $lineageMatches,
                    'peer_similarity_score' => 0.0,
                    'self_lineage_overlap_score' => 100.0,
                ];
                $this->repository->saveResult($submissionId, 0.0, $fileHash, $details);

                return [
                    'score' => 0.0,
                    'peer_similarity_score' => 0.0,
                    'self_lineage_overlap_score' => 100.0,
                    'status' => 'passed',
                    'matches' => [],
                    'lineage_matches' => $lineageMatches,
                    'report' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                ];
            }
            return ['score' => 0, 'status' => 'error', 'info' => 'No source code found', 'hash' => $fileHash];
        }

        // 3. Tạo dấu vân tay (Fingerprints) cho từng file
        $all_fingerprints = [];
        $totalTextContent = "";
        foreach ($files as $name => $content) {
            $fps = $this->generateCodeFingerprints($content, pathinfo($name, PATHINFO_EXTENSION));
            if (!empty($fps)) {
                $all_fingerprints[$name] = $fps;
                $this->repository->saveFingerprints($submissionId, $fps, $name);
                $totalTextContent .= $content;
            }
        }

        if (!$all_fingerprints) {
            if ($lineageDup !== null) {
                $lineageMatches = [[
                    'submission_id' => (int)$lineageDup['id'],
                    'registration_id' => (int)$lineageDup['registration_id'],
                    'score' => 100.0,
                    'matched_count' => 'lineage identity match',
                ]];
                $details = [
                    'peer_matches' => [],
                    'lineage_matches' => $lineageMatches,
                    'peer_similarity_score' => 0.0,
                    'self_lineage_overlap_score' => 100.0,
                ];
                $this->repository->saveResult($submissionId, 0.0, $fileHash, $details);

                return [
                    'score' => 0.0,
                    'peer_similarity_score' => 0.0,
                    'self_lineage_overlap_score' => 100.0,
                    'status' => 'passed',
                    'matches' => [],
                    'lineage_matches' => $lineageMatches,
                    'report' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                ];
            }
            throw new \RuntimeException('No source fingerprints; scan not completed.');
        }

        // 4. So sánh với các submission khác (loại trừ cùng nhóm, tách riêng kế thừa liên học kỳ)
        $results = $this->repository->compareFingerprints($submissionId, $all_fingerprints);

        // 5. Lưu kết quả tổng hợp
        $peerScore = (float)($results['peer_similarity_score'] ?? $results['max_score'] ?? 0.0);
        $lineageScore = (float)($results['self_lineage_overlap_score'] ?? 0.0);
        $matches = $results['matches'] ?? [];
        $lineageMatches = $results['lineage_matches'] ?? [];

        if ($lineageDup !== null) {
            $lineageScore = 100.0;
            $lineageSubId = (int)$lineageDup['id'];
            $alreadyListed = false;
            foreach ($lineageMatches as $lm) {
                if ((int)($lm['submission_id'] ?? 0) === $lineageSubId) {
                    $alreadyListed = true;
                    break;
                }
            }
            if (!$alreadyListed) {
                array_unshift($lineageMatches, [
                    'submission_id' => $lineageSubId,
                    'registration_id' => (int)$lineageDup['registration_id'],
                    'score' => 100.0,
                    'matched_count' => 'lineage identity match',
                ]);
            }
        }

        $status = ($peerScore >= 30) ? 'failed' : 'passed';
        $hasLineageMetadata = ($lineageScore > 0.0 || $lineageMatches !== []);
        $detailsToSave = $hasLineageMetadata
            ? [
                'peer_matches' => $matches,
                'lineage_matches' => $lineageMatches,
                'peer_similarity_score' => $peerScore,
                'self_lineage_overlap_score' => $lineageScore,
            ]
            : $matches;

        $this->repository->saveResult($submissionId, $peerScore, $fileHash, $detailsToSave);

        $response = [
            'score' => $peerScore,
            'peer_similarity_score' => $peerScore,
            'self_lineage_overlap_score' => $lineageScore,
            'status' => $status,
            'matches' => $matches,
            'lineage_matches' => $lineageMatches,
        ];
        if ($hasLineageMetadata) {
            $response['report'] = json_encode($detailsToSave, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        }

        return $response;
    }

    private const MAX_ZIP_ENTRIES = 1000;
    private const MAX_ENTRY_UNCOMPRESSED_BYTES = 2 * 1024 * 1024;
    private const MAX_TOTAL_UNCOMPRESSED_BYTES = 15 * 1024 * 1024;

    private function extractCodeFromZip(string $zipPath): array
    {
        $sourceFiles = [];
        $allowedExts = ['php', 'js', 'py', 'c', 'cpp', 'java', 'cs', 'html', 'css', 'sql'];

        $zip = new ZipArchive();
        if ($zip->open($zipPath) === TRUE) {
            try {
                if ($zip->numFiles > self::MAX_ZIP_ENTRIES) {
                    throw new \RuntimeException('ZIP exceeds safe entry count limit.');
                }
                $cumulativeBytes = 0;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $stat = $zip->statIndex($i);
                    if ($stat === false) {
                        throw new \RuntimeException('ZIP entry metadata unavailable.');
                    }
                    $filename = (string)($stat['name'] ?? '');
                    if ($filename === '' || str_ends_with($filename, '/')) {
                        continue;
                    }
                    if (preg_match('~[\x00-\x1f\\\\]|^/|(?:^|/)\.\.?(?:/|$)~', $filename) === 1) {
                        throw new \RuntimeException('Unsafe ZIP entry path rejected.');
                    }
                    $entrySize = (int)($stat['size'] ?? -1);
                    if ($entrySize < 0 || $entrySize > self::MAX_ENTRY_UNCOMPRESSED_BYTES) {
                        throw new \RuntimeException('ZIP entry exceeds 2MB uncompressed limit.');
                    }
                    $cumulativeBytes += $entrySize;
                    if ($cumulativeBytes > self::MAX_TOTAL_UNCOMPRESSED_BYTES) {
                        throw new \RuntimeException('ZIP cumulative uncompressed size exceeds 15MB limit.');
                    }

                    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    if (in_array($ext, $allowedExts, true) && strpos($filename, '__MACOSX') === false) {
                        $content = $zip->getFromIndex($i);
                        if (is_string($content) && trim($content) !== '') {
                            $sourceFiles[$filename] = $content;
                        }
                    }
                }
            } finally {
                $zip->close();
            }
        }
        return $sourceFiles;
    }

    /**
     * Thuật toán tạo dấu vân tay cho mã nguồn (Winnowing basic)
     */
    private function generateCodeFingerprints(string $code, string $ext): array
    {
        // 1. Chuẩn hóa: xóa comment, khoảng trắng
        $clean = $this->normalizeCode($code, $ext);
        if (strlen($clean) < 50) return []; // Bỏ qua file quá ngắn

        // 2. Chia thành K-grams (k=20)
        $k = 20;
        $fingerprints = [];
        for ($i = 0; $i < strlen($clean) - $k; $i++) {
            $gram = substr($clean, $i, $k);
            // Sử dụng mã băm 32-bit để tiết kiệm dung lượng
            $fingerprints[] = crc32($gram);
        }

        // 3. Winnowing (Lọc bớt để giảm số lượng mẫu)
        $windowSize = 4;
        $selected = [];
        for ($i = 0; $i < count($fingerprints) - $windowSize; $i++) {
            $window = array_slice($fingerprints, $i, $windowSize);
            $min = min($window);
            $selected[$min] = true;
        }

        return array_keys($selected);
    }

    private function normalizeCode(string $code, string $ext): string
    {
        // Xóa comments (đa số ngôn ngữ dùng // hoặc /* */ hoặc #)
        $code = preg_replace('!/\*.*?\*/!s', '', $code);
        $code = preg_replace('!//.*?\n!', "\n", $code);
        $code = preg_replace('!#.*?\n!', "\n", $code);

        // Xóa khoảng trắng
        $code = preg_replace('/\s+/', '', $code);

        return strtolower($code);
    }


}
