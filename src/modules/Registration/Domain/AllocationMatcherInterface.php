<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

/**
 * AllocationMatcherInterface — Hợp đồng cho các thuật toán phân bổ / ghép cặp sinh viên - giảng viên.
 *
 * YÊU CẦU KIẾN TRÚC M5:
 * - Pure Mathematical Domain Service: Hoàn toàn không phụ thuộc CSDL, Session hay I/O.
 * - Cho phép thay thế hoặc mở rộng thuật toán (Gale-Shapley, Top Trading Cycles, v.v.).
 */
interface AllocationMatcherInterface
{
    /**
     * Thực hiện ghép cặp phân bổ.
     *
     * @param array<int|string, array<int|string>> $studentPrefs  Nguyện vọng sinh viên: [studentId => [lecId1, lecId2, ...]]
     * @param array<int|string, array<int|string>> $lecturerPrefs Ưu tiên của giảng viên: [lecId => [stuId1, stuId2, ...]]
     * @param array<int|string, int>               $lecturerQuotas Hạn ngạch giảng viên: [lecId => quota]
     * @return array<int|string, int|string> Kết quả phân bổ: [studentId => matchedLecId]
     */
    public function match(array $studentPrefs, array $lecturerPrefs, array $lecturerQuotas = []): array;
}
