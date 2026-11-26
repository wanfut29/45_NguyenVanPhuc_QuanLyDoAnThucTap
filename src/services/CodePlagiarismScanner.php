<?php

declare(strict_types=1);

/**
 * services/CodePlagiarismScanner.php
 * 
 * Phân hệ AI Proctoring: Phát hiện đạo văn mã nguồn sâu.
 * Sử dụng AST Tokenization để chống lại các kỹ thuật "che mắt" (obfuscation) cơ bản như đổi tên biến.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers/ASTHelper.php';

class CodePlagiarismScanner
{
    private int $kGram = 25;   // Độ dài cửa sổ băm
    private int $window = 5;  // Độ dài cửa sổ Winnowing

    /**
     * Thực hiện quét đạo văn cho một đoạn mã nguồn.
     * 
     * @param int $regId ID của bản đăng ký.
     * @param string $sourceCode Nội dung mã nguồn.
     * @param string $lang Ngôn ngữ lập trình.
     * @return array Kết quả quét.
     */
    public function scan(int $regId, string $sourceCode, string $lang = 'php'): array
    {
        // 1. AST Tokenization: Chuyển code về dạng cấu trúc logic
        $structuralTokens = ASTHelper::tokenize($sourceCode, $lang);
        
        if (strlen($structuralTokens) < 100) {
            return ['score' => 0.0, 'status' => 'evidence', 'info' => 'Code too short for reliable comparison.'];
        }

        // 2. Fingerprinting: Tạo tập hợp dấu vân tay Winnowing
        $fingerprints = $this->generateFingerprints($structuralTokens);

        // 3. Comparison: Đối chiếu với Database
        return $this->compare($regId, $fingerprints);
    }

    /**
     * Thuật toán Winnowing để chọn ra tập hợp hashes đại diện (Dấu vân tay).
     */
    private function generateFingerprints(string $tokens): array
    {
        $hashes = [];
        $length = strlen($tokens);

        // Rolling Hash
        for ($i = 0; $i <= $length - $this->kGram; $i++) {
            $gram = substr($tokens, $i, $this->kGram);
            $hashes[] = crc32($gram);
        }

        $fingerprints = [];
        $hashesCount = count($hashes);
        
        for ($i = 0; $i <= $hashesCount - $this->window; $i++) {
            $windowHashes = array_slice($hashes, $i, $this->window);
            $minHash = min($windowHashes);
            $fingerprints[$minHash] = true;
        }

        return array_keys($fingerprints);
    }

    /**
     * Lưu trữ dấu vân tay của một đoạn mã vào Database để đối chiếu sau này.
     */
    public function store(int $regId, string $sourceCode, string $lang = 'php'): bool
    {
        throw new LogicException('Legacy fingerprint mutation is retired; persist evidence through the Submission module.');
    }

    /**
     * Đối chiếu với kho lưu trữ (loại trừ cùng nhóm và tách riêng kế thừa liên học kỳ).
     */
    private function compare(int $regId, array $fingerprints): array
    {
        if (empty($fingerprints)) {
            return [
                'score' => 0.0,
                'peer_similarity_score' => 0.0,
                'self_lineage_overlap_score' => 0.0,
                'status' => 'evidence',
            ];
        }

        $totalFingerprints = count($fingerprints);
        $placeholders = implode(',', array_fill(0, $totalFingerprints, '?'));

        try {
            $regRow = fetchOne("SELECT group_id, parent_registration_id FROM registrations WHERE id = ? LIMIT 1", [$regId]);
            $groupId = ($regRow && isset($regRow['group_id']) && $regRow['group_id'] !== null && (int)$regRow['group_id'] > 0)
                ? (int)$regRow['group_id']
                : null;

            $ancestorRegIds = [];
            $visited = [$regId => true];
            $currentParentId = ($regRow && isset($regRow['parent_registration_id']) && $regRow['parent_registration_id'] !== null)
                ? (int)$regRow['parent_registration_id']
                : 0;

            for ($hop = 0; $hop < 12 && $currentParentId > 0; $hop++) {
                if (isset($visited[$currentParentId])) {
                    break;
                }
                $visited[$currentParentId] = true;
                $anc = fetchOne("SELECT id, group_id, parent_registration_id FROM registrations WHERE id = ? LIMIT 1", [$currentParentId]);
                if (!$anc) {
                    break;
                }
                $ancId = (int)$anc['id'];
                if ($ancId > 0 && $ancId !== $regId) {
                    $ancestorRegIds[] = $ancId;
                }
                $ancGroupId = isset($anc['group_id']) && $anc['group_id'] !== null ? (int)$anc['group_id'] : 0;
                if ($ancGroupId > 0) {
                    $siblings = fetchAll("SELECT id FROM registrations WHERE group_id = ?", [$ancGroupId]);
                    foreach ($siblings as $sib) {
                        $sibId = (int)($sib['id'] ?? 0);
                        if ($sibId > 0 && $sibId !== $regId) {
                            $ancestorRegIds[] = $sibId;
                        }
                    }
                }
                $currentParentId = isset($anc['parent_registration_id']) && $anc['parent_registration_id'] !== null
                    ? (int)$anc['parent_registration_id']
                    : 0;
            }
            $ancestorRegIds = array_values(array_unique($ancestorRegIds));

            // Truy vấn tìm các bản ghi nhóm ngoài có chung fingerprints trong bảng chuẩn code_fingerprints
            $peerConditions = ["s.registration_id != ?"];
            $peerParams = [$regId];
            if ($groupId !== null) {
                $peerConditions[] = "(r.group_id IS NULL OR r.group_id != ?)";
                $peerParams[] = $groupId;
            }
            if ($ancestorRegIds !== []) {
                $ancPlaceholders = implode(',', array_fill(0, count($ancestorRegIds), '?'));
                $peerConditions[] = "s.registration_id NOT IN ({$ancPlaceholders})";
                $peerParams = array_merge($peerParams, $ancestorRegIds);
            }
            $peerConditions[] = "cf.fingerprint IN ({$placeholders})";
            $peerWhere = implode(' AND ', $peerConditions);

            $peerSql = "SELECT s.registration_id, COUNT(*) as match_count
                        FROM code_fingerprints cf
                        JOIN submissions s ON s.id = cf.submission_id
                        LEFT JOIN registrations r ON r.id = s.registration_id
                        WHERE {$peerWhere}
                        GROUP BY s.registration_id
                        ORDER BY match_count DESC LIMIT 1";
            $bestPeerMatch = fetchOne($peerSql, array_merge($peerParams, $fingerprints));

            $bestLineageMatch = null;
            if ($ancestorRegIds !== []) {
                $ancPlaceholders = implode(',', array_fill(0, count($ancestorRegIds), '?'));
                $lineageSql = "SELECT s.registration_id, COUNT(*) as match_count
                               FROM code_fingerprints cf
                               JOIN submissions s ON s.id = cf.submission_id
                               WHERE s.registration_id IN ({$ancPlaceholders}) AND cf.fingerprint IN ({$placeholders})
                               GROUP BY s.registration_id
                               ORDER BY match_count DESC LIMIT 1";
                $bestLineageMatch = fetchOne($lineageSql, array_merge($ancestorRegIds, $fingerprints));
            }
        } catch (Exception $e) {
            return ['score' => null, 'status' => 'unavailable', 'info' => 'Evidence store unavailable.'];
        }

        $peerScore = $bestPeerMatch
            ? round(((int)$bestPeerMatch['match_count'] / $totalFingerprints) * 100, 2)
            : 0.0;
        $lineageScore = $bestLineageMatch
            ? round(((int)$bestLineageMatch['match_count'] / $totalFingerprints) * 100, 2)
            : 0.0;

        $result = [
            'score' => $peerScore,
            'peer_similarity_score' => $peerScore,
            'self_lineage_overlap_score' => $lineageScore,
            'status' => 'evidence',
        ];
        if ($bestPeerMatch) {
            $result['matched_reg_id'] = $bestPeerMatch['registration_id'];
        }
        if ($bestLineageMatch) {
            $result['lineage_matched_reg_id'] = $bestLineageMatch['registration_id'];
        }

        return $result;
    }
}
