<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

/**
 * GaleShapleyMatcher — Triển khai thuật toán Gale-Shapley (Hospitals/Residents Problem).
 *
 * ĐẶC TÍNH KIẾN TRÚC M5:
 * - Pure Mathematical Domain Service: 100% không chứa I/O, không gọi Database hay Session.
 * - Hỗ trợ phân bổ Many-to-One theo hạn ngạch (Quotas).
 * - Tối ưu hóa hiệu năng: Tiền tính toán ma trận thứ hạng (Rank Matrix) để so sánh thứ bậc O(1).
 * - Đảm bảo tính ổn định toán học (Stability): Không tồn tại cặp (Sinh viên, Giảng viên) nào
 *   cùng muốn đổi sang nhau hơn là cặp ghép hiện tại (No blocking pairs).
 */
class GaleShapleyMatcher implements AllocationMatcherInterface
{
    /**
     * @var array<int|string, array<int|string, int>>
     */
    private array $rankMatrix = [];

    /**
     * Thực hiện ghép cặp ổn định Many-to-One.
     *
     * @param array<int|string, array<int|string>> $studentPrefs  [studentId => [lecId1, lecId2, ...]]
     * @param array<int|string, array<int|string>> $lecturerPrefs [lecId => [stuId1, stuId2, ...]]
     * @param array<int|string, int>               $lecturerQuotas [lecId => int quota]
     * @return array<int|string, int|string> [studentId => matchedLecId]
     */
    public function match(array $studentPrefs, array $lecturerPrefs, array $lecturerQuotas = []): array
    {
        // 1. Nếu không truyền Quota, mặc định 1-to-1
        if (empty($lecturerQuotas)) {
            foreach (array_keys($lecturerPrefs) as $lecId) {
                $lecturerQuotas[$lecId] = 1;
            }
        }

        // 2. Tiền tính toán ma trận thứ bậc để tra cứu O(1)
        $this->rankMatrix = $this->precalculateRanks($lecturerPrefs);

        $freeStudents = array_keys($studentPrefs);
        $studentMatches = [];  // [stuId => lecId]
        $lecturerMatches = []; // [lecId => [stuId1, stuId2, ...]]

        /** @var array<int|string, int> $proposalIndex */
        $proposalIndex = array_fill_keys($freeStudents, 0);

        while (!empty($freeStudents)) {
            $stuId = array_shift($freeStudents);

            $idx = $proposalIndex[$stuId];
            if (!isset($studentPrefs[$stuId][$idx])) {
                continue; // Sinh viên đã cạn nguyện vọng
            }

            $lecId = $studentPrefs[$stuId][$idx];
            $proposalIndex[$stuId]++;

            $quota = $lecturerQuotas[$lecId] ?? 0;
            if ($quota <= 0) {
                $freeStudents[] = $stuId; // Giảng viên không có chỉ tiêu, thử nguyện vọng kế tiếp
                continue;
            }

            if (!isset($lecturerMatches[$lecId])) {
                $lecturerMatches[$lecId] = [];
            }

            if (count($lecturerMatches[$lecId]) < $quota) {
                // Giảng viên còn slot trống -> Tạm chấp nhận sinh viên
                $lecturerMatches[$lecId][] = $stuId;
                $studentMatches[$stuId] = $lecId;
            } else {
                // Giảng viên đã đầy slot -> Tìm sinh viên có độ ưu tiên thấp nhất (kém nhất) hiện tại
                $worstStuId = $this->getWorstMatch($lecId, $lecturerMatches[$lecId]);

                if ($this->isBetterMatch($lecId, $stuId, $worstStuId)) {
                    // Giảng viên thích sinh viên mới hơn sinh viên kém nhất
                    // Loại bỏ sinh viên kém nhất, đưa trở lại danh sách tự do
                    $lecturerMatches[$lecId] = array_values(
                        array_filter($lecturerMatches[$lecId], fn($id) => $id != $worstStuId)
                    );
                    unset($studentMatches[$worstStuId]);
                    $freeStudents[] = $worstStuId;

                    // Nhận sinh viên mới
                    $lecturerMatches[$lecId][] = $stuId;
                    $studentMatches[$stuId] = $lecId;
                } else {
                    // Giảng viên từ chối sinh viên mới, sinh viên tiếp tục thử nguyện vọng kế tiếp
                    $freeStudents[] = $stuId;
                }
            }
        }

        return $studentMatches;
    }

    /**
     * Tiền tính toán bảng thứ hạng: [lecId => [stuId => rankIndex]]
     *
     * @param array<int|string, array<int|string>> $lecturerPrefs
     * @return array<int|string, array<int|string, int>>
     */
    private function precalculateRanks(array $lecturerPrefs): array
    {
        $matrix = [];
        foreach ($lecturerPrefs as $lecId => $prefs) {
            $matrix[$lecId] = [];
            foreach ($prefs as $rank => $stuId) {
                $matrix[$lecId][$stuId] = $rank;
            }
        }
        return $matrix;
    }

    /**
     * Tìm sinh viên có thứ bậc kém nhất trong danh sách hiện tại của giảng viên.
     *
     * @param int|string $lecId
     * @param array<int|string> $currentStudents
     * @return int|string
     */
    private function getWorstMatch(int|string $lecId, array $currentStudents): int|string
    {
        $worstId = -1;
        $worstRank = -1;

        foreach ($currentStudents as $stuId) {
            $rank = $this->rankMatrix[$lecId][$stuId] ?? 999999;

            if ($rank > $worstRank) {
                $worstRank = $rank;
                $worstId = $stuId;
            }
        }

        return $worstId;
    }

    /**
     * Kiểm tra giảng viên có ưu tiên sinh viên mới hơn sinh viên hiện tại hay không.
     *
     * @param int|string $lecId
     * @param int|string $newStuId
     * @param int|string $currentStuId
     * @return bool
     */
    private function isBetterMatch(int|string $lecId, int|string $newStuId, int|string $currentStuId): bool
    {
        $newRank = $this->rankMatrix[$lecId][$newStuId] ?? 999999;
        $currentRank = $this->rankMatrix[$lecId][$currentStuId] ?? 999999;

        // Nếu sinh viên mới không có trong danh sách ưu tiên -> không nhận
        if ($newRank === 999999) {
            return false;
        }

        // Nếu sinh viên hiện tại không có trong danh sách nhưng sinh viên mới có
        if ($currentRank === 999999) {
            return true;
        }

        // Thứ bậc nhỏ hơn tức là được ưu tiên cao hơn (rank 0 tốt hơn rank 1)
        return $newRank < $currentRank;
    }
}
