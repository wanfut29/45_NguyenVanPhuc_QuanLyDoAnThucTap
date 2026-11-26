<?php
declare(strict_types=1);
namespace SmartThesis\Modules\Submission\Infrastructure;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;
final class SqlCodeIntegrityRepository
{
    private const MAX_LINEAGE_HOPS = 12;

    public function __construct(private DatabaseConnection $db) {}

    /**
     * Resolves current registration, same-group submissions, and cross-semester
     * ancestor registrations/submissions up to 12 hops along parent_registration_id.
     *
     * @return array{
     *   registration_id: int,
     *   group_id: ?int,
     *   same_group_submission_ids: int[],
     *   ancestor_registration_ids: int[],
     *   ancestor_submission_ids: int[]
     * }
     */
    public function resolveSubmissionExclusionContext(int $submissionId): array
    {
        $row = $this->db->fetchOne(
            "SELECT s.registration_id, r.group_id, r.parent_registration_id
             FROM submissions s
             JOIN registrations r ON r.id = s.registration_id
             WHERE s.id = ?
             LIMIT 1",
            [$submissionId]
        );

        if (!$row || empty($row['registration_id'])) {
            return [
                'registration_id' => 0,
                'group_id' => null,
                'same_group_submission_ids' => [],
                'ancestor_registration_ids' => [],
                'ancestor_submission_ids' => [],
            ];
        }

        $registrationId = (int)$row['registration_id'];
        $groupId = isset($row['group_id']) && $row['group_id'] !== null && (int)$row['group_id'] > 0
            ? (int)$row['group_id']
            : null;

        $sameGroupSubmissionIds = [];
        if ($groupId !== null) {
            $groupSubs = $this->db->fetchAll(
                "SELECT s.id
                 FROM submissions s
                 JOIN registrations r ON r.id = s.registration_id
                 WHERE r.group_id = ?",
                [$groupId]
            );
            foreach ($groupSubs as $gs) {
                $sid = (int)($gs['id'] ?? 0);
                if ($sid > 0) {
                    $sameGroupSubmissionIds[] = $sid;
                }
            }
            $sameGroupSubmissionIds = array_values(array_unique($sameGroupSubmissionIds));
        }

        $ancestorRegistrationIds = [];
        $visited = [$registrationId => true];
        $currentParentId = isset($row['parent_registration_id']) && $row['parent_registration_id'] !== null
            ? (int)$row['parent_registration_id']
            : 0;

        for ($hop = 0; $hop < self::MAX_LINEAGE_HOPS && $currentParentId > 0; $hop++) {
            if (isset($visited[$currentParentId])) {
                break;
            }
            $visited[$currentParentId] = true;

            $anc = $this->db->fetchOne(
                "SELECT id, group_id, parent_registration_id FROM registrations WHERE id = ? LIMIT 1",
                [$currentParentId]
            );
            if (!$anc) {
                break;
            }

            $ancId = (int)$anc['id'];
            if ($ancId > 0 && $ancId !== $registrationId) {
                $ancestorRegistrationIds[] = $ancId;
            }

            $ancGroupId = isset($anc['group_id']) && $anc['group_id'] !== null ? (int)$anc['group_id'] : 0;
            if ($ancGroupId > 0) {
                $siblings = $this->db->fetchAll(
                    "SELECT id FROM registrations WHERE group_id = ?",
                    [$ancGroupId]
                );
                foreach ($siblings as $sib) {
                    $sibId = (int)($sib['id'] ?? 0);
                    if ($sibId > 0 && $sibId !== $registrationId) {
                        $ancestorRegistrationIds[] = $sibId;
                    }
                }
            }

            $currentParentId = isset($anc['parent_registration_id']) && $anc['parent_registration_id'] !== null
                ? (int)$anc['parent_registration_id']
                : 0;
        }

        $ancestorRegistrationIds = array_values(array_unique($ancestorRegistrationIds));

        $ancestorSubmissionIds = [];
        if ($ancestorRegistrationIds !== []) {
            $ancPlaceholders = implode(',', array_fill(0, count($ancestorRegistrationIds), '?'));
            $ancSubs = $this->db->fetchAll(
                "SELECT id FROM submissions WHERE registration_id IN ({$ancPlaceholders})",
                $ancestorRegistrationIds
            );
            foreach ($ancSubs as $as) {
                $sid = (int)($as['id'] ?? 0);
                if ($sid > 0 && $sid !== $submissionId && !in_array($sid, $sameGroupSubmissionIds, true)) {
                    $ancestorSubmissionIds[] = $sid;
                }
            }
            $ancestorSubmissionIds = array_values(array_unique($ancestorSubmissionIds));
        }

        return [
            'registration_id' => $registrationId,
            'group_id' => $groupId,
            'same_group_submission_ids' => $sameGroupSubmissionIds,
            'ancestor_registration_ids' => $ancestorRegistrationIds,
            'ancestor_submission_ids' => $ancestorSubmissionIds,
        ];
    }

    public function duplicate(string $hash, int $id): ?array
    {
        $ctx = $this->resolveSubmissionExclusionContext($id);
        $excludeIds = array_values(array_unique(array_merge(
            [$id],
            $ctx['same_group_submission_ids'],
            $ctx['ancestor_submission_ids']
        )));
        $placeholders = implode(',', array_fill(0, count($excludeIds), '?'));

        return $this->db->fetchOne(
            "SELECT id, registration_id FROM submissions WHERE copyright_hash = ? AND id NOT IN ({$placeholders}) LIMIT 1",
            array_merge([$hash], $excludeIds)
        );
    }

    public function findLineageDuplicate(string $hash, int $id): ?array
    {
        $ctx = $this->resolveSubmissionExclusionContext($id);
        $ancestorSubIds = array_values(array_diff($ctx['ancestor_submission_ids'], [$id]));
        if ($ancestorSubIds === []) {
            return null;
        }
        $placeholders = implode(',', array_fill(0, count($ancestorSubIds), '?'));

        return $this->db->fetchOne(
            "SELECT id, registration_id FROM submissions WHERE copyright_hash = ? AND id IN ({$placeholders}) LIMIT 1",
            array_merge([$hash], $ancestorSubIds)
        );
    }

    public function saveResult(int $id, float $score, string $hash, array $matches): void {
        $this->db->execute("UPDATE submissions SET plagiarism_score=?,copyright_hash=?,plagiarism_details=? WHERE id=?",[$score,$hash,json_encode($matches,JSON_THROW_ON_ERROR),$id]);
    }
    public function saveFingerprints(int $submissionId, array $fingerprints, string $fileName): void
    {
        if (empty($fingerprints)) return;

        // Sử dụng Bulk Insert để giảm tải cho Database (500 bản ghi mỗi lần)
        $chunks = array_chunk($fingerprints, 500);
        foreach ($chunks as $chunk) {
            $placeholders = [];
            $values = [];
            foreach ($chunk as $fp) {
                $placeholders[] = "(?, ?, ?)";
                $values[] = $submissionId;
                $values[] = $fp;
                $values[] = $fileName;
            }
            $sql = "INSERT INTO code_fingerprints (submission_id, fingerprint, file_name) VALUES " . implode(',', $placeholders);
            $this->db->execute($sql, $values);
        }
    }

    public function compareFingerprints(int $submissionId, array $currentFingerprints): array
    {
        $allCurrentFps = [];
        foreach ($currentFingerprints as $fps) {
            $allCurrentFps = array_merge($allCurrentFps, $fps);
        }
        $allCurrentFps = array_unique($allCurrentFps);
        $countCurrent = count($allCurrentFps);

        if ($countCurrent === 0) return ['max_score' => 0, 'matches' => []];

        // Tìm các submission khác có chứa fingerprint tương tự
        // TĂNG GIỚI HẠN LÊN 1000 ĐỂ Tăng độ chính xác cho project lớn
        $sampleSize = 1000;
        $searchFps = array_slice($allCurrentFps, 0, $sampleSize);
        $countSample = count($searchFps);

        if ($countSample === 0) return ['max_score' => 0, 'matches' => []];

        $ctx = $this->resolveSubmissionExclusionContext($submissionId);
        $excludeIds = array_values(array_unique(array_merge([$submissionId], $ctx['same_group_submission_ids'])));
        $excludePlaceholders = implode(',', array_fill(0, count($excludeIds), '?'));
        $ancestorSubLookup = array_fill_keys($ctx['ancestor_submission_ids'], true);

        $placeholders = implode(',', array_fill(0, $countSample, '?'));

        $matches = $this->db->fetchAll(
            "SELECT submission_id, COUNT(DISTINCT fingerprint) as match_count
             FROM code_fingerprints
             WHERE submission_id NOT IN ({$excludePlaceholders}) AND fingerprint IN ({$placeholders})
             GROUP BY submission_id
             HAVING match_count > 5",
            array_merge($excludeIds, $searchFps)
        );

        $plagiarismMatches = [];
        $lineageMatches = [];
        $maxPeerScore = 0.0;
        $maxLineageScore = 0.0;

        // Tối ưu hóa: Lấy toàn bộ tổng số fingerprint của các submission đối ứng
        $otherIds = array_column($matches, 'submission_id');
        $totalMap = [];
        if (!empty($otherIds)) {
            $placeholdersOther = implode(',', array_fill(0, count($otherIds), '?'));
            $totals = $this->db->fetchAll("SELECT submission_id, COUNT(DISTINCT fingerprint) as total
                               FROM code_fingerprints
                               WHERE submission_id IN ($placeholdersOther)
                               GROUP BY submission_id", $otherIds);
            foreach ($totals as $t) {
                $totalMap[(int)$t['submission_id']] = (int)$t['total'];
            }
        }

        foreach ($matches as $m) {
            $otherSubId = (int)$m['submission_id'];
            $totalOtherInDB = $totalMap[$otherSubId] ?? 0;

            // LOGIC QUAN TRỌNG:
            // Nếu ta chỉ tìm kiếm bằng 1000 dấu vân tay (sample),
            // thì ta nên so sánh tỉ lệ khớp trên sample đó.
            // Nếu khớp 1000/1000 của sample -> khả năng rất cao là duplicate phần lớn.
            $scoreRel = ($countSample > 0) ? ($m['match_count'] / $countSample) * 100 : 0;

            // Jaccard similarity truyền thống (dùng sample đối chiếu với tổng thể nhỏ nhất)
            $denominator = min($countSample, $totalOtherInDB);
            $score = ($denominator > 0) ? round(($m['match_count'] / $denominator) * 100, 2) : 0.0;

            // Nếu khớp gần như toàn bộ sample, đẩy score lên 100
            if ($scoreRel > 95) {
                $score = 100.0;
            }

            if ($score > 10) {
                $entry = [
                    'submission_id' => $otherSubId,
                    'score' => (float)$score,
                    'matched_count' => $m['match_count'],
                ];
                if (isset($ancestorSubLookup[$otherSubId])) {
                    $lineageMatches[] = $entry;
                    if ($score > $maxLineageScore) {
                        $maxLineageScore = (float)$score;
                    }
                } else {
                    $plagiarismMatches[] = $entry;
                    if ($score > $maxPeerScore) {
                        $maxPeerScore = (float)$score;
                    }
                }
            }
        }

        return [
            'max_score' => $maxPeerScore,
            'peer_similarity_score' => $maxPeerScore,
            'self_lineage_overlap_score' => $maxLineageScore,
            'matches' => $plagiarismMatches,
            'lineage_matches' => $lineageMatches,
        ];
    }

    

}
