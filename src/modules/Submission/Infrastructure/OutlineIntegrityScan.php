<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Infrastructure;
use SmartThesis\Modules\Submission\Domain\SubmissionRepositoryInterface;

/**
 * Local extraction and normalized-hash receipt checks. AI is not an integrity
 * clearance. The optional legacy argument is accepted but never invoked.
 */
final class OutlineIntegrityScan
{
    public function __construct(private SubmissionRepositoryInterface $repository, private ?object $ai = null) {}
    public function scanOutline(int $registrationId, string $filePath): array
    {
        // The input is the original local upload; never interpreted as a Drive ID.
        $file_id = $filePath;

        // Extract using existing document libraries.
        $text = $this->extractText($file_id);
        if (empty(trim($text))) {
            error_log("[IntegrityService] Không trích xuất được text từ file: $file_id");
            throw new \RuntimeException('No text could be extracted; scan not completed.');
        }
        // 3. Chuẩn hóa văn bản và tạo Hash (Bỏ qua tên sinh viên, mssv để chống gian lận)
        $normalizedText = $this->normalizeTextForHashing($text);
        if ($normalizedText === '') throw new \RuntimeException('No usable document text; receipt not recorded.');
        $content_hash   = hash('sha256', $normalizedText);

        // 4. Kiểm tra mã băm trùng lặp (Phát hiện sao chép 100% nội dung gốc, loại trừ cùng nhóm & chuỗi kế thừa liên học kỳ)
        $duplicate = $this->repository->findRegistrationByOutlineHash($content_hash,$registrationId);

        if ($duplicate) {
            $excludedIds = $this->resolveGroupAndLineageRegistrationIds($registrationId);
            if (in_array((int)$duplicate['id'], $excludedIds, true)) {
                $duplicate = $this->findExternalOutlineDuplicate($content_hash, $excludedIds);
            }
        }

        if ($duplicate) {
            $score_pct = 100.0;
            $status    = 'failed';
            $report    = 'LOCAL_DUPLICATE_HASH: normalized text matches an existing record; integrity failed, human review required.';

            // Cập nhật hash và trả về kết quả ngay lập tức (Short-circuit)

            return ['score'=>$score_pct, 'status'=>$status, 'match_with'=>(int)$duplicate['id'], 'report'=>$report, 'hash'=>$content_hash, 'vector'=>null];
        }

        // Local receipt is not an integrity clearance. No AI credential or
        // remote inference is needed; semantic similarity is not plagiarism.
        return ['status'=>'pending', 'hash'=>$content_hash, 'vector'=>null,
            'check_state'=>'INTEGRITY_PENDING',
            'advisory_state'=>'DISABLED_LEGACY_GENERATIVE',
            'report'=>'Local extraction/hash completed. Integrity clearance pending; no score or approval asserted.'];
    }

    /**
     * Resolves registration IDs belonging to the same active group or ancestor chain
     * (walking parent_registration_id up to 12 hops + ancestor group siblings).
     *
     * @return int[]
     */
    private function resolveGroupAndLineageRegistrationIds(int $registrationId): array
    {
        $excluded = [$registrationId];
        try {
            $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
            $current = $db->fetchOne(
                "SELECT id, group_id, parent_registration_id FROM registrations WHERE id = ? LIMIT 1",
                [$registrationId]
            );
            if (!$current) {
                return $excluded;
            }

            $groupId = isset($current['group_id']) && $current['group_id'] !== null && (int)$current['group_id'] > 0
                ? (int)$current['group_id']
                : 0;
            if ($groupId > 0) {
                $groupRows = $db->fetchAll("SELECT id FROM registrations WHERE group_id = ?", [$groupId]);
                foreach ($groupRows as $gr) {
                    $gid = (int)($gr['id'] ?? 0);
                    if ($gid > 0) {
                        $excluded[] = $gid;
                    }
                }
            }

            $visited = [$registrationId => true];
            $currentParentId = isset($current['parent_registration_id']) && $current['parent_registration_id'] !== null
                ? (int)$current['parent_registration_id']
                : 0;

            for ($hop = 0; $hop < 12 && $currentParentId > 0; $hop++) {
                if (isset($visited[$currentParentId])) {
                    break;
                }
                $visited[$currentParentId] = true;
                $anc = $db->fetchOne(
                    "SELECT id, group_id, parent_registration_id FROM registrations WHERE id = ? LIMIT 1",
                    [$currentParentId]
                );
                if (!$anc) {
                    break;
                }
                $ancId = (int)$anc['id'];
                if ($ancId > 0) {
                    $excluded[] = $ancId;
                }
                $ancGroupId = isset($anc['group_id']) && $anc['group_id'] !== null ? (int)$anc['group_id'] : 0;
                if ($ancGroupId > 0) {
                    $siblings = $db->fetchAll("SELECT id FROM registrations WHERE group_id = ?", [$ancGroupId]);
                    foreach ($siblings as $sib) {
                        $sibId = (int)($sib['id'] ?? 0);
                        if ($sibId > 0) {
                            $excluded[] = $sibId;
                        }
                    }
                }
                $currentParentId = isset($anc['parent_registration_id']) && $anc['parent_registration_id'] !== null
                    ? (int)$anc['parent_registration_id']
                    : 0;
            }
        } catch (\Throwable) {
            return [$registrationId];
        }

        return array_values(array_unique($excluded));
    }

    /**
     * Checks whether any external (non-group, non-lineage) registration shares the same outline hash.
     *
     * @param int[] $excludedIds
     */
    private function findExternalOutlineDuplicate(string $hash, array $excludedIds): ?array
    {
        if ($excludedIds === []) {
            return null;
        }
        try {
            $db = \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance();
            $placeholders = implode(',', array_fill(0, count($excludedIds), '?'));
            $suffix = $db->inTransaction() ? ' FOR UPDATE' : '';
            return $db->fetchOne(
                "SELECT id, student_id FROM registrations WHERE outline_content_hash = ? AND id NOT IN ({$placeholders}) ORDER BY id LIMIT 1{$suffix}",
                array_merge([$hash], $excludedIds)
            );
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeTextForHashing(string $text): string
    {
        // 1. Chuyển về chữ thường
        $text = mb_strtolower($text, 'UTF-8');

        // 2. Loại bỏ các con số (Xóa bỏ MSSV, số điện thoại, ngày tháng)
        $text = preg_replace('/\d+/', '', $text);

        // 3. Loại bỏ các ký tự đặc biệt và dấu câu
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', '', $text);

        // 4. Loại bỏ các từ khóa định danh phổ biến (để giảm nhiễu)
        $identities = ['sinh viên', 'mssv', 'họ tên', 'lớp', 'giảng viên', 'hướng dẫn', 'ngành', 'khoa'];
        $text = str_replace($identities, '', $text);

        // 5. Loại bỏ khoảng trắng dư thừa
        $text = preg_replace('/\s+/', '', $text);

        return $text;
    }


    private function extractText(string $path): string
    {
        if (!is_file($path) || !is_readable($path)) throw new \RuntimeException('Local upload is unavailable.');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($mime === 'application/pdf') return (new \Smalot\PdfParser\Parser())->parseFile($path)->getText();
        if (in_array($mime, ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'], true)) {
            $word = \PhpOffice\PhpWord\IOFactory::load($path);
            $text = '';
            foreach ($word->getSections() as $section) $text .= $this->nodeText($section);
            return $text;
        }
        $header = @file_get_contents($path, false, null, 0, 8);
        if (
            in_array($mime, ['application/msword', 'application/CDFV2', 'application/x-ole-storage', 'application/octet-stream'], true)
            && is_string($header) && str_starts_with($header, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")
        ) {
            $docText = $this->extractLegacyOleDocText($path);
            if ($docText !== '') {
                return $docText;
            }
        }
        throw new \RuntimeException('Unsupported document content; scan not run.');
    }

    private function extractLegacyOleDocText(string $path): string
    {
        $raw = @file_get_contents($path, false, null, 0, 2 * 1024 * 1024);
        if (!is_string($raw) || $raw === '') {
            return '';
        }
        $chunks = [];
        if (preg_match_all('/(?:[\x20-\x7E]\x00){4,}/', $raw, $m16)) {
            foreach ($m16[0] as $seq) {
                $decoded = @mb_convert_encoding($seq, 'UTF-8', 'UTF-16LE');
                if (is_string($decoded) && trim($decoded) !== '') {
                    $chunks[] = trim($decoded);
                }
            }
        }
        if (preg_match_all('/[\x20-\x7E]{6,}/', $raw, $m8)) {
            foreach ($m8[0] as $seq) {
                if (!preg_match('/^(?:Root Entry|WordDocument|SummaryInformation|DocumentSummaryInformation|1Table|0Table|Data|Microsoft)/i', $seq)) {
                    $chunks[] = trim($seq);
                }
            }
        }
        $combined = trim(implode(' ', $chunks));
        return mb_strlen($combined, 'UTF-8') >= 10 ? $combined : '';
    }
    private function nodeText(object $node): string
    {
        $value = method_exists($node, 'getText') ? $node->getText() : '';
        $text = is_string($value) ? $value : '';
        if (method_exists($node, 'getRows')) foreach ($node->getRows() as $child) $text .= $this->nodeText($child);
        if (method_exists($node, 'getCells')) foreach ($node->getCells() as $child) $text .= $this->nodeText($child);
        if (method_exists($node, 'getElements')) foreach ($node->getElements() as $child) $text .= $this->nodeText($child);
        return $text . "\n";
    }
}
