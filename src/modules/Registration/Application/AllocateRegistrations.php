<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Application;

use DateTimeImmutable;
use SmartThesis\Modules\Registration\Domain\AcademicGatewayInterface;
use SmartThesis\Modules\Registration\Domain\AllocationMatcherInterface;
use SmartThesis\Modules\Registration\Domain\GaleShapleyMatcher;
use SmartThesis\Modules\Registration\Domain\Registration;
use SmartThesis\Modules\Registration\Domain\RegistrationRepositoryInterface;
use SmartThesis\Modules\Registration\Domain\RegistrationTransactionInterface;
use SmartThesis\Modules\Registration\Domain\TopicGatewayInterface;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * AllocateRegistrations — Use Case: Tự động phân bổ đề tài theo thuật toán Gale-Shapley (Stable Marriage).
 *
 * QUY TẮC NGHIỆP VỤ & RANH GIỚI M5:
 * 1. Chỉ thực hiện khi có đợt học vụ đang mở (kiểm tra qua AcademicBridge).
 * 2. Thu thập toàn bộ đơn đăng ký ở trạng thái 'pending'.
 * 3. Xây dựng danh sách nguyện vọng của sinh viên (theo thứ tự nộp đơn).
 * 4. Xây dựng danh sách ưu tiên của giảng viên: Sắp xếp theo GPA sinh viên giảm dần,
 *    tie-breaker theo thời gian đăng ký (FIFO).
 * 5. Tính hạn ngạch (quota) khả dụng thực tế của giảng viên từ AcademicBridge (loại bỏ hoàn toàn hardcode GS=9, PGS=6).
 * 6. Chạy thuật toán ghép cặp thuần túy qua AllocationMatcherInterface.
 * 7. Transaction Boundary: Phê duyệt các đơn trúng tuyển và tự động triệt tiêu các nguyện vọng pending khác (INV-REG-07).
 */
class AllocateRegistrations
{
    private RegistrationRepositoryInterface $registrationRepo;
    private AllocationMatcherInterface $matcher;
    private RegistrationTransactionInterface $transaction;
    private AcademicGatewayInterface $academic;

    public function __construct(
        RegistrationRepositoryInterface $registrationRepo,
        AllocationMatcherInterface $matcher,
        RegistrationTransactionInterface $transaction,
        AcademicGatewayInterface $academic,
        private readonly ?TopicGatewayInterface $topics = null
    ) {
        $this->registrationRepo = $registrationRepo;
        $this->matcher = $matcher;
        $this->transaction = $transaction;
        $this->academic = $academic;
    }

    public function execute(): Result
    {
        // 1. Kiểm tra đợt học vụ đang mở
        if (!$this->academic->isRegistrationRoundOpen()) {
            return Result::failure("Không có đợt học vụ nào đang mở để thực hiện phân bổ tự động.");
        }

        $this->transaction->beginTransaction();
        try {
            $result = $this->allocatePending();
            $this->transaction->commit();
            return $result;
        } catch (Throwable $e) {
            $this->transaction->rollBack();
            return Result::failure("Lỗi thực thi điều phối tự động: " . $e->getMessage());
        }
    }

    private function allocatePending(): Result
    {
        $pendingRegistrations = $this->registrationRepo->findAllPending();
        if (empty($pendingRegistrations)) {
            return Result::success([
                'matched'                => 0,
                'total_pending_students' => 0,
                'message'                => 'Không có hồ sơ "Chờ điều phối" (pending) nào trong hệ thống.',
            ]);
        }

        // 3. Chuẩn bị dữ liệu cho thuật toán
        $studentPrefs = [];        // [studentId => [lecId1, lecId2, ...]]
        $lecturerCandidates = [];  // [lecId => [['student_id' => sId, 'gpa' => gpa, 'date' => timestamp, 'reg_id' => id, 'reg' => reg]]]
        $regLookup = [];           // [studentId => [lecId => Registration[]]]
        $studentGpaCache = [];
        $topicCache = [];
        $topicRemainingSlots = [];

        foreach ($pendingRegistrations as $reg) {
            if ($reg->getSectionId() !== null) {
                continue;
            }
            $topicId = $reg->getTopicId();
            if ($this->topics !== null) {
                if (!array_key_exists($topicId, $topicCache)) {
                    $topicCache[$topicId] = $this->topics->findTopic($topicId);
                }
                $topic = $topicCache[$topicId];
                if (!$topic || !$topic['is_open'] || !$topic['is_thesis']) {
                    continue;
                }
                if (!isset($topicRemainingSlots[$topicId])) {
                    $occupied = $this->registrationRepo->countOccupiedSlotsByTopicIdForUpdate($topicId);
                    $topicRemainingSlots[$topicId] = max(0, (int)$topic['max_slots'] - $occupied);
                }
                if ($topicRemainingSlots[$topicId] <= 0) {
                    continue;
                }
            }

            $sId = $reg->getStudentId();
            $lId = $reg->getLecturerId();

            // Lấy GPA của sinh viên qua AcademicBridge
            if (!isset($studentGpaCache[$sId])) {
                $studentGpaCache[$sId] = $this->academic->studentGpa($sId);
            }
            $gpa = $studentGpaCache[$sId];

            // Nguyện vọng sinh viên (giữ thứ tự nộp đơn)
            if (!isset($studentPrefs[$sId])) {
                $studentPrefs[$sId] = [];
            }
            if (!in_array($lId, $studentPrefs[$sId], true)) {
                $studentPrefs[$sId][] = $lId;
            }

            // Danh sách ứng viên của giảng viên
            if (!isset($lecturerCandidates[$lId])) {
                $lecturerCandidates[$lId] = [];
            }
            $dateTs = $reg->getRegistrationDate()?->getTimestamp() ?? time();
            $lecturerCandidates[$lId][] = [
                'student_id' => $sId,
                'gpa'        => $gpa,
                'date'       => $dateTs,
                'reg_id'     => (int)($reg->getId() ?? 0),
                'reg'        => $reg,
            ];

            $regLookup[$sId][$lId][] = $reg;
        }

        if (empty($studentPrefs)) {
            return Result::success([
                'matched'                => 0,
                'total_pending_students' => 0,
                'message'                => 'Không có hồ sơ Khóa luận hợp lệ còn chỉ tiêu để điều phối.',
            ]);
        }

        // 4. Tính toán danh sách ưu tiên của Giảng viên (GPA DESC, date ASC, id ASC) và Quota
        $lecturerPrefs = [];
        $lecturerRankLookup = [];
        $lecturerQuotas = [];
        $totalQuota = 0;

        foreach ($lecturerCandidates as $lId => $candidates) {
            // Sắp xếp theo GPA giảm dần, ngày đăng ký tăng dần
            usort($candidates, function (array $a, array $b): int {
                if ($b['gpa'] !== $a['gpa']) {
                    return $b['gpa'] <=> $a['gpa'];
                }
                if ($a['date'] !== $b['date']) {
                    return $a['date'] <=> $b['date'];
                }
                return $a['reg_id'] <=> $b['reg_id'];
            });

            // Loại bỏ sinh viên trùng lặp trong cùng 1 giảng viên
            $uniqueStudentIds = [];
            foreach ($candidates as $cand) {
                $cId = (int)$cand['student_id'];
                if (!in_array($cId, $uniqueStudentIds, true)) {
                    $lecturerRankLookup[$lId][$cId] = count($uniqueStudentIds);
                    $uniqueStudentIds[] = $cId;
                }
            }
            $lecturerPrefs[$lId] = $uniqueStudentIds;

            // Tính Quota thực tế từ AcademicBridge theo Điều 5 Dự thảo 339 (thesis), ưu tiên khóa theo đợt nếu có
            $roundId = method_exists($this->registrationRepo, 'getRoundId') ? $this->registrationRepo->getRoundId() : null;
            $maxQuota = 5; // Mặc định an toàn
            $configuredQuota = $this->academic->lecturerMaxQuota($lId, 'thesis', $roundId);
            if ($configuredQuota !== null) {
                $maxQuota = $configuredQuota;
            }

            // Số sinh viên approved/in_progress hiện tại theo phân hệ thesis
            $currentApproved = $this->topics !== null
                ? $this->registrationRepo->countApprovedStudentsByLecturerIdForUpdate($lId, 'thesis')
                : $this->registrationRepo->countApprovedStudentsByLecturerId($lId, 'thesis');
            $availableQuota = max(0, $maxQuota - $currentApproved);

            $lecturerQuotas[$lId] = $availableQuota;
            $totalQuota += $availableQuota;
        }

        if ($totalQuota <= 0) {
            return Result::success([
                'matched'                => 0,
                'total_pending_students' => count($studentPrefs),
                'message'                => 'Tất cả Giảng viên trong danh sách đều đã đầy chỉ tiêu hướng dẫn.',
            ]);
        }

        // 5. Điều phối Gale-Shapley đa vòng có kiểm soát sức chứa từng đề tài (max_slots)
        $lecturerRemainingQuotas = $lecturerQuotas;
        $unmatchedStudents = array_fill_keys(array_keys($studentPrefs), true);
        $exhaustedPairs = [];
        $approvedMatches = [];
        $allocatedItems = [];
        $now = new DateTimeImmutable();

        while (!empty($unmatchedStudents)) {
            $activeStudentPrefs = [];
            foreach (array_keys($unmatchedStudents) as $sId) {
                $prefs = [];
                foreach ($studentPrefs[$sId] as $lId) {
                    if (($lecturerRemainingQuotas[$lId] ?? 0) <= 0 || isset($exhaustedPairs[$sId][$lId])) {
                        continue;
                    }
                    if ($this->topics !== null) {
                        $hasOpenTopic = false;
                        foreach ($regLookup[$sId][$lId] ?? [] as $candReg) {
                            if (($topicRemainingSlots[$candReg->getTopicId()] ?? 0) > 0) {
                                $hasOpenTopic = true;
                                break;
                            }
                        }
                        if (!$hasOpenTopic) {
                            $exhaustedPairs[$sId][$lId] = true;
                            continue;
                        }
                    }
                    $prefs[] = $lId;
                }
                if (!empty($prefs)) {
                    $activeStudentPrefs[$sId] = $prefs;
                }
            }

            if (empty($activeStudentPrefs)) {
                break;
            }

            $activeLecturerPrefs = [];
            $activeLecturerQuotas = [];
            foreach ($lecturerPrefs as $lId => $orderedStudents) {
                $remQuota = $lecturerRemainingQuotas[$lId] ?? 0;
                if ($remQuota <= 0) {
                    continue;
                }
                $filtered = [];
                foreach ($orderedStudents as $candStudentId) {
                    if (isset($activeStudentPrefs[$candStudentId])
                        && in_array($lId, $activeStudentPrefs[$candStudentId], true)) {
                        $filtered[] = $candStudentId;
                    }
                }
                if (!empty($filtered)) {
                    $activeLecturerPrefs[$lId] = $filtered;
                    $activeLecturerQuotas[$lId] = $remQuota;
                }
            }

            if (empty($activeLecturerPrefs)) {
                break;
            }

            $matches = $this->matcher->match($activeStudentPrefs, $activeLecturerPrefs, $activeLecturerQuotas);
            if (empty($matches)) {
                break;
            }

            $sortedPairs = [];
            foreach ($matches as $sId => $lId) {
                $sortedPairs[] = [
                    'student_id'  => (int)$sId,
                    'lecturer_id' => (int)$lId,
                    'rank'        => $lecturerRankLookup[$lId][$sId] ?? PHP_INT_MAX,
                    'gpa'         => (float)($studentGpaCache[$sId] ?? 0.0),
                ];
            }
            usort($sortedPairs, static function (array $a, array $b): int {
                if ($a['rank'] !== $b['rank']) {
                    return $a['rank'] <=> $b['rank'];
                }
                if ($b['gpa'] !== $a['gpa']) {
                    return $b['gpa'] <=> $a['gpa'];
                }
                return $a['student_id'] <=> $b['student_id'];
            });

            $madeProgress = false;
            foreach ($sortedPairs as $pair) {
                $sId = $pair['student_id'];
                $lId = $pair['lecturer_id'];
                if (($lecturerRemainingQuotas[$lId] ?? 0) <= 0) {
                    continue;
                }

                $candidates = $regLookup[$sId][$lId] ?? [];
                $selectedReg = null;
                foreach ($candidates as $candReg) {
                    if (!($candReg instanceof Registration)) {
                        continue;
                    }
                    if ($this->topics !== null) {
                        $topicId = $candReg->getTopicId();
                        $topic = $topicCache[$topicId] ?? $this->topics->findTopic($topicId);
                        if (!$topic || !$topic['is_open'] || !$topic['is_thesis']
                            || ($topicRemainingSlots[$topicId] ?? 0) <= 0) {
                            continue;
                        }
                    }
                    $selectedReg = $candReg;
                    break;
                }

                if ($selectedReg === null) {
                    $exhaustedPairs[$sId][$lId] = true;
                    $madeProgress = true;
                    continue;
                }

                $selectedReg->approve($now, $now);
                $this->registrationRepo->save($selectedReg);
                $this->registrationRepo->rejectOtherPendingRegistrations(
                    $sId,
                    $selectedReg->getId() ?? 0,
                    "Tự động từ chối bởi thuật toán điều phối Gale-Shapley (Mã đăng ký trúng tuyển: {$selectedReg->getId()}).",
                    null,
                    true
                );

                unset($unmatchedStudents[$sId]);
                $lecturerRemainingQuotas[$lId]--;
                if ($this->topics !== null) {
                    $topicRemainingSlots[$selectedReg->getTopicId()] = max(
                        0,
                        ($topicRemainingSlots[$selectedReg->getTopicId()] ?? 1) - 1
                    );
                }

                $approvedMatches[$sId] = $lId;
                $allocatedItems[] = [
                    'student_id'      => $sId,
                    'registration_id' => $selectedReg->getId(),
                    'topic_id'        => $selectedReg->getTopicId(),
                    'lecturer_id'     => $lId,
                ];
                $madeProgress = true;
            }

            if (!$madeProgress) {
                break;
            }
        }

        if (empty($approvedMatches)) {
            return Result::success([
                'matched'                => 0,
                'total_pending_students' => count($studentPrefs),
                'message'                => 'Không tìm thấy cặp ghép nào thỏa mãn hạn ngạch.',
            ]);
        }

        $unallocatedStudentIds = array_values(array_map('intval', array_diff(array_keys($studentPrefs), array_keys($approvedMatches))));
        $matchedCount = count($approvedMatches);
        return Result::success([
            'matched'                 => $matchedCount,
            'total_pending_students'  => count($studentPrefs),
            'matches'                 => $approvedMatches,
            'allocated_items'         => $allocatedItems,
            'unallocated_student_ids' => $unallocatedStudentIds,
            'message'                 => "Đã khớp thành công {$matchedCount} sinh viên sử dụng thuật toán Gale-Shapley.",
        ]);
    }
}
