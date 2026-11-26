<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Evaluation\Application;

use InvalidArgumentException;
use SmartThesis\Modules\Evaluation\Domain\CourseProjectAssessmentRepositoryInterface;
use SmartThesis\Modules\Evaluation\Domain\CourseProjectGradingPolicy;
use SmartThesis\Shared\Domain\Result;
use Throwable;

/**
 * CourseProjectAssessmentWorkflow — Use Case chấm điểm và chốt điểm Đồ án học phần tín chỉ.
 */
final class CourseProjectAssessmentWorkflow
{
    public function __construct(
        private readonly CourseProjectAssessmentRepositoryInterface $repo
    ) {}

    /**
     * @param string[] $actorRoles
     */
    public function viewSectionRoster(int $sectionId, int $actorId, array $actorRoles): Result
    {
        if ($sectionId <= 0 || $actorId <= 0) {
            return Result::failure('Tham số lớp học phần hoặc người dùng không hợp lệ.', 'VALIDATION_ERROR');
        }

        $activeRole = $this->resolveVerifiedRole($actorId, $actorRoles);
        if ($activeRole === null) {
            return Result::failure('Tài khoản không có quyền truy cập lớp học phần.', 'AUTH_FORBIDDEN');
        }

        $section = $this->repo->findSectionContext($sectionId);
        if (!$section) {
            return Result::failure('Không tìm thấy lớp học phần.', 'NOT_FOUND');
        }

        $perms = $this->computeSectionPermissions($activeRole, $actorId, $section);
        if (!$perms['can_view']) {
            return Result::failure('Bạn không có quyền xem bảng điểm của lớp học phần này.', 'OBJECT_SCOPE_DENIED');
        }

        $rows = $this->repo->listSectionRosterRows($sectionId);
        $groups = [];
        foreach ($rows as $row) {
            $groupKey = !empty($row['group_id']) ? ('g_' . (int)$row['group_id']) : ('s_' . (int)$row['registration_id']);
            if (!isset($groups[$groupKey])) {
                $supScore = $row['supervisor_score'] !== null ? (float)$row['supervisor_score'] : null;
                $examScore = $row['examiner_score'] !== null ? (float)$row['examiner_score'] : null;
                $mode = (string)($section['grading_mode'] ?? CourseProjectGradingPolicy::MODE_SUPERVISOR_ONLY);
                $isFlagged = CourseProjectGradingPolicy::hasDiscrepancy($mode, $supScore, $examScore);

                $groups[$groupKey] = [
                    'group_key' => $groupKey,
                    'primary_registration_id' => (int)$row['registration_id'],
                    'group_id' => !empty($row['group_id']) ? (int)$row['group_id'] : null,
                    'group_code' => $row['group_code'] ?? null,
                    'group_name' => $row['group_name'] ?? null,
                    'group_status' => $row['group_status'] ?? null,
                    'topic_id' => (int)$row['topic_id'],
                    'topic_title' => (string)$row['topic_title'],
                    'grading_mode' => $mode,
                    'supervisor_score' => $supScore,
                    'examiner_score' => $examScore,
                    'group_base_score' => $row['group_base_score'] !== null ? (float)$row['group_base_score'] : null,
                    'council_remark' => (string)($row['council_remark'] ?? ''),
                    'is_flagged' => $isFlagged,
                    'all_finalized' => true,
                    'members' => [],
                ];
            }

            $isFinalized = (($row['grading_status'] ?? '') === 'finalized') || (($row['reg_status'] ?? '') === 'completed');
            if (!$isFinalized) {
                $groups[$groupKey]['all_finalized'] = false;
            }

            $groups[$groupKey]['members'][] = [
                'registration_id' => (int)$row['registration_id'],
                'student_id' => (int)$row['student_id'],
                'student_code' => (string)$row['student_code'],
                'student_name' => (string)$row['student_name'],
                'class_name' => (string)($row['class_name'] ?? ''),
                'group_role' => (string)($row['group_role'] ?? 'individual'),
                'contribution_weight' => $row['contribution_weight'] !== null ? (float)$row['contribution_weight'] : 100.0,
                'reg_status' => (string)$row['reg_status'],
                'grading_status' => (string)($row['grading_status'] ?? 'pending'),
                'final_submission_status' => (string)($row['final_submission_status'] ?? 'none'),
                'individual_adjustment' => $row['individual_adjustment'] !== null ? (float)$row['individual_adjustment'] : 0.0,
                'final_score' => $row['final_score'] !== null ? (float)$row['final_score'] : null,
                'is_finalized' => $isFinalized,
            ];
        }

        return Result::success([
            'section' => $section,
            'permissions' => $perms,
            'roster' => $rows,
            'groups' => array_values($groups),
        ]);
    }

    /**
     * @param string[] $actorRoles
     */
    public function viewRegistrationAssessment(int $registrationId, int $actorId, array $actorRoles): Result
    {
        if ($registrationId <= 0 || $actorId <= 0) {
            return Result::failure('Hồ sơ đăng ký hoặc tài khoản không hợp lệ.', 'VALIDATION_ERROR');
        }

        $activeRole = $this->resolveVerifiedRole($actorId, $actorRoles);
        if ($activeRole === null) {
            return Result::failure('Không có quyền truy cập hồ sơ chấm điểm.', 'AUTH_FORBIDDEN');
        }

        $ctx = $this->repo->findRegistrationAssessmentContext($registrationId, false);
        if (!$ctx) {
            return Result::failure('Không tìm thấy hồ sơ đăng ký.', 'NOT_FOUND');
        }

        if (($ctx['topic_type'] ?? '') !== 'course_project' || empty($ctx['section_id'])) {
            return Result::failure('Hồ sơ không thuộc luồng đồ án học phần.', 'NOT_COURSE_PROJECT');
        }

        $sectionShape = [
            'lecturer_id' => (int)$ctx['section_lecturer_id'],
            'examiner_id' => !empty($ctx['section_examiner_id']) ? (int)$ctx['section_examiner_id'] : null,
        ];
        $perms = $this->computeSectionPermissions($activeRole, $actorId, $sectionShape);
        if (!$perms['can_view']) {
            return Result::failure('Bạn không có quyền truy cập hồ sơ chấm điểm lớp học phần này.', 'OBJECT_SCOPE_DENIED');
        }

        $sectionId = (int)$ctx['section_id'];
        $groupId = !empty($ctx['group_id']) ? (int)$ctx['group_id'] : null;
        $members = $groupId !== null
            ? $this->repo->findGroupMemberRegistrations($groupId, $sectionId, false)
            : [$ctx];

        $mode = (string)($ctx['section_grading_mode'] ?? CourseProjectGradingPolicy::MODE_SUPERVISOR_ONLY);
        $supScore = $ctx['supervisor_score'] !== null ? (float)$ctx['supervisor_score'] : null;
        $examScore = $ctx['examiner_score'] !== null ? (float)$ctx['examiner_score'] : null;

        return Result::success([
            'registration' => $ctx,
            'members' => $members,
            'permissions' => $perms,
            'grading_mode' => $mode,
            'is_flagged' => CourseProjectGradingPolicy::hasDiscrepancy($mode, $supScore, $examScore),
            'is_finalized' => (($ctx['grading_status'] ?? '') === 'finalized') || (($ctx['reg_status'] ?? '') === 'completed'),
        ]);
    }

    /**
     * @param string[] $actorRoles
     * @param array<string, mixed> $payload
     */
    public function saveScores(int $actorId, array $actorRoles, int $registrationId, array $payload): Result
    {
        if ($actorId <= 0 || $registrationId <= 0) {
            return Result::failure('Tham số đầu vào không hợp lệ.', 'VALIDATION_ERROR');
        }

        $activeRole = $this->resolveVerifiedRole($actorId, $actorRoles);
        if ($activeRole === null || !in_array($activeRole, ['lecturer', 'dean', 'admin', 'secretary'], true)) {
            return Result::failure('Vai trò không được phép chấm điểm đồ án học phần.', 'AUTH_FORBIDDEN');
        }
        if ($activeRole === 'secretary') {
            return Result::failure('Giáo vụ chỉ có quyền xem bảng điểm, không có quyền nhập hoặc chốt điểm.', 'OBJECT_SCOPE_DENIED');
        }

        $this->repo->beginTransaction();
        try {
            $ctx = $this->repo->findRegistrationAssessmentContext($registrationId, true);
            if (!$ctx) {
                $this->repo->rollBack();
                return Result::failure('Không tìm thấy hồ sơ đăng ký.', 'NOT_FOUND');
            }

            if (($ctx['topic_type'] ?? '') !== 'course_project' || empty($ctx['section_id'])) {
                $this->repo->rollBack();
                return Result::failure('Chỉ áp dụng cho hồ sơ Đồ án học phần tín chỉ.', 'NOT_COURSE_PROJECT');
            }

            if (!in_array((string)($ctx['reg_status'] ?? ''), ['approved', 'in_progress', 'completed'], true)) {
                $this->repo->rollBack();
                return Result::failure('Hồ sơ đăng ký chưa được phê duyệt để chấm điểm.', 'INVALID_STATE');
            }

            $sectionId = (int)$ctx['section_id'];
            $groupId = !empty($ctx['group_id']) ? (int)$ctx['group_id'] : null;
            $sectionLecturerId = (int)$ctx['section_lecturer_id'];
            $sectionExaminerId = !empty($ctx['section_examiner_id']) ? (int)$ctx['section_examiner_id'] : null;

            $isAdminOrDean = in_array($activeRole, ['admin', 'dean'], true);
            $isSupervisor = ($activeRole === 'lecturer' && $actorId === $sectionLecturerId);
            $isExaminer = ($activeRole === 'lecturer' && $sectionExaminerId !== null && $actorId === $sectionExaminerId);

            if (!$isAdminOrDean && !$isSupervisor && !$isExaminer) {
                $this->repo->rollBack();
                return Result::failure('Bạn không được phân công giảng dạy hoặc vấn đáp lớp học phần này.', 'OBJECT_SCOPE_DENIED');
            }

            $mode = CourseProjectGradingPolicy::validateMode(
                (string)($ctx['section_grading_mode'] ?? CourseProjectGradingPolicy::MODE_SUPERVISOR_ONLY)
            );
            $supWeight = (float)($ctx['supervisor_weight'] ?? 1.00);
            $examWeight = (float)($ctx['examiner_weight'] ?? 0.00);
            CourseProjectGradingPolicy::validateWeights($mode, $supWeight, $examWeight);

            $isExaminerOnly = ($isExaminer && !$isSupervisor && !$isAdminOrDean);
            if ($isExaminerOnly && $mode !== CourseProjectGradingPolicy::MODE_DUAL_EXAMINER) {
                $this->repo->rollBack();
                return Result::failure('Lớp học phần đang ở chế độ SUPERVISOR_ONLY.', 'OBJECT_SCOPE_DENIED');
            }

            $finalize = !empty($payload['finalize']) || (($payload['action'] ?? '') === 'finalize');

            // Enforce role-field write separation in DUAL_EXAMINER / SUPERVISOR_ONLY
            $hasSupInput = array_key_exists('supervisor_score', $payload) && $payload['supervisor_score'] !== null && $payload['supervisor_score'] !== '';
            $hasExamInput = array_key_exists('examiner_score', $payload) && $payload['examiner_score'] !== null && $payload['examiner_score'] !== '';
            $hasAdjInput = (!empty($payload['individual_adjustments']) && is_array($payload['individual_adjustments']))
                || (array_key_exists('individual_adjustment', $payload) && $payload['individual_adjustment'] !== null && $payload['individual_adjustment'] !== '');

            if ($isExaminerOnly) {
                if ($hasSupInput || $hasAdjInput || $finalize) {
                    $this->repo->rollBack();
                    return Result::failure('Giảng viên vấn đáp chỉ được phép nhập điểm vấn đáp (examiner_score).', 'SUPERVISOR_OR_FINALIZE_FORBIDDEN');
                }
            } elseif ($isSupervisor && !$isAdminOrDean) {
                if ($hasExamInput) {
                    $this->repo->rollBack();
                    return Result::failure('Giảng viên hướng dẫn không được tự sửa điểm của giảng viên vấn đáp.', 'EXAMINER_SCORE_FORBIDDEN');
                }
            }

            // Lock all group member registrations (or single registration)
            $targets = $groupId !== null
                ? $this->repo->findGroupMemberRegistrations($groupId, $sectionId, true)
                : [$ctx];

            if ($targets === []) {
                $targets = [$ctx];
            }

            foreach ($targets as $memberRow) {
                if (($memberRow['grading_status'] ?? '') === 'finalized' || ($memberRow['reg_status'] ?? '') === 'completed') {
                    $this->repo->rollBack();
                    return Result::failure('Bảng điểm đã chốt sổ (finalized), không thể chỉnh sửa.', 'ALREADY_FINALIZED');
                }
            }

            $existingSupScore = $ctx['supervisor_score'] !== null ? (float)$ctx['supervisor_score'] : null;
            $existingExamScore = $ctx['examiner_score'] !== null ? (float)$ctx['examiner_score'] : null;

            $supervisorScore = $existingSupScore;
            if ($hasSupInput) {
                $supervisorScore = CourseProjectGradingPolicy::validateScore(
                    $this->parseNumeric($payload['supervisor_score'], 'Điểm GV hướng dẫn'),
                    'Điểm GV hướng dẫn'
                );
            }

            $examinerScore = $existingExamScore;
            if ($mode === CourseProjectGradingPolicy::MODE_DUAL_EXAMINER && $hasExamInput) {
                $examinerScore = CourseProjectGradingPolicy::validateScore(
                    $this->parseNumeric($payload['examiner_score'], 'Điểm GV vấn đáp'),
                    'Điểm GV vấn đáp'
                );
            } elseif ($mode === CourseProjectGradingPolicy::MODE_SUPERVISOR_ONLY) {
                $examinerScore = null;
            }

            $groupBaseScore = CourseProjectGradingPolicy::computeGroupBaseScore(
                $mode,
                $supervisorScore,
                $examinerScore,
                $supWeight,
                $examWeight
            );

            $isFlagged = CourseProjectGradingPolicy::hasDiscrepancy($mode, $supervisorScore, $examinerScore);

            $hasRemarkField = array_key_exists('remark', $payload);
            $hasDiscrepancyNoteField = array_key_exists('discrepancy_note', $payload);
            $rawRemark = $hasRemarkField ? trim((string)$payload['remark']) : trim((string)($ctx['council_remark'] ?? ''));
            $rawDiscrepancyNote = $hasDiscrepancyNoteField ? trim((string)$payload['discrepancy_note']) : '';

            if ($finalize) {
                if ($supervisorScore === null || $groupBaseScore === null) {
                    $this->repo->rollBack();
                    return Result::failure(
                        'Cần nhập đủ điểm GV hướng dẫn' . ($mode === CourseProjectGradingPolicy::MODE_DUAL_EXAMINER ? ' và GV vấn đáp' : '') . ' trước khi chốt điểm.',
                        'SCORES_REQUIRED_BEFORE_FINALIZE'
                    );
                }
                if ($isFlagged && $rawDiscrepancyNote === '' && $rawRemark === '') {
                    $this->repo->rollBack();
                    return Result::failure(
                        'Chênh lệch giữa điểm GVHD và GV vấn đáp vượt quá 2.0 điểm. Vui lòng nhập ghi chú giải trình trước khi chốt điểm.',
                        'DISCREPANCY_NOTE_REQUIRED'
                    );
                }
            }

            $finalRemark = $rawRemark;
            if ($rawDiscrepancyNote !== '') {
                $notePrefix = '[Giải trình chênh lệch]: ' . $rawDiscrepancyNote;
                if ($finalRemark === '') {
                    $finalRemark = $notePrefix;
                } elseif (!str_contains($finalRemark, $rawDiscrepancyNote)) {
                    $finalRemark .= "\n" . $notePrefix;
                }
            }

            $targetStatus = $finalize
                ? 'finalized'
                : ($isFlagged ? 'flagged' : 'pending');

            $adjustmentsMap = is_array($payload['individual_adjustments'] ?? null)
                ? $payload['individual_adjustments']
                : [];

            $savedMembers = [];
            foreach ($targets as $memberRow) {
                $memberRegId = (int)$memberRow['registration_id'];
                $memberStudentId = (int)$memberRow['student_id'];

                if (array_key_exists($memberRegId, $adjustmentsMap) && $adjustmentsMap[$memberRegId] !== '' && $adjustmentsMap[$memberRegId] !== null) {
                    $adjRaw = $adjustmentsMap[$memberRegId];
                } elseif (array_key_exists((string)$memberRegId, $adjustmentsMap) && $adjustmentsMap[(string)$memberRegId] !== '' && $adjustmentsMap[(string)$memberRegId] !== null) {
                    $adjRaw = $adjustmentsMap[(string)$memberRegId];
                } elseif ($memberRegId === $registrationId && array_key_exists('individual_adjustment', $payload) && $payload['individual_adjustment'] !== '' && $payload['individual_adjustment'] !== null) {
                    $adjRaw = $payload['individual_adjustment'];
                } else {
                    $adjRaw = $memberRow['individual_adjustment'] ?? 0.0;
                }

                $adjustment = CourseProjectGradingPolicy::validateAdjustment(
                    $this->parseNumeric($adjRaw, 'Điều chỉnh điểm cá nhân')
                );

                $individualFinalScore = $groupBaseScore !== null
                    ? CourseProjectGradingPolicy::computeIndividualFinalScore($groupBaseScore, $adjustment)
                    : null;
                $individualRounded = $individualFinalScore !== null
                    ? CourseProjectGradingPolicy::roundScore($individualFinalScore)
                    : null;

                $oldSnapshot = [
                    'supervisor_score' => $memberRow['supervisor_score'] !== null ? (float)$memberRow['supervisor_score'] : null,
                    'examiner_score' => $memberRow['examiner_score'] !== null ? (float)$memberRow['examiner_score'] : null,
                    'group_base_score' => $memberRow['group_base_score'] !== null ? (float)$memberRow['group_base_score'] : null,
                    'individual_adjustment' => $memberRow['individual_adjustment'] !== null ? (float)$memberRow['individual_adjustment'] : null,
                    'final_score' => $memberRow['final_score'] !== null ? (float)$memberRow['final_score'] : null,
                    'grading_status' => (string)($memberRow['grading_status'] ?? 'pending'),
                ];

                $gradeId = $this->repo->upsertCourseProjectGrade(
                    $memberRegId,
                    [
                        'supervisor_score' => $supervisorScore,
                        'examiner_score' => $examinerScore,
                        'group_base_score' => $groupBaseScore,
                        'individual_adjustment' => $adjustment,
                        'grading_mode' => $mode,
                        'final_score' => $individualFinalScore,
                        'council_remark' => $finalRemark !== '' ? $finalRemark : null,
                    ],
                    $targetStatus
                );

                if ($finalize) {
                    $this->repo->finalizeRegistrationAndProgression($memberRegId, $sectionId, $memberStudentId, $groupId);
                }

                $newSnapshot = [
                    'grade_id' => $gradeId,
                    'supervisor_score' => $supervisorScore,
                    'examiner_score' => $examinerScore,
                    'group_base_score' => $groupBaseScore,
                    'individual_adjustment' => $adjustment,
                    'final_score' => $individualFinalScore,
                    'final_score_rounded' => $individualRounded,
                    'grading_mode' => $mode,
                    'grading_status' => $targetStatus,
                    'is_flagged' => $isFlagged,
                ];

                $this->repo->recordAudit(
                    $actorId,
                    $finalize ? 'COURSE_PROJECT_GRADE_FINALIZED' : 'COURSE_PROJECT_GRADE_SAVED',
                    $memberRegId,
                    $oldSnapshot,
                    $newSnapshot
                );

                $savedMembers[] = [
                    'registration_id' => $memberRegId,
                    'student_id' => $memberStudentId,
                    'grade_id' => $gradeId,
                    'individual_adjustment' => $adjustment,
                    'final_score' => $individualFinalScore,
                    'final_score_rounded' => $individualRounded,
                    'grading_status' => $targetStatus,
                ];
            }

            $this->repo->commit();

            return Result::success([
                'registration_id' => $registrationId,
                'section_id' => $sectionId,
                'group_id' => $groupId,
                'grading_mode' => $mode,
                'supervisor_score' => $supervisorScore,
                'examiner_score' => $examinerScore,
                'group_base_score' => $groupBaseScore,
                'is_flagged' => $isFlagged,
                'finalized' => $finalize,
                'grading_status' => $targetStatus,
                'remark' => $finalRemark,
                'members' => $savedMembers,
            ]);
        } catch (InvalidArgumentException $e) {
            if ($this->repo->inTransaction()) {
                $this->repo->rollBack();
            }
            return Result::failure($e->getMessage(), 'INVALID_SCORE_INPUT');
        } catch (Throwable $e) {
            if ($this->repo->inTransaction()) {
                $this->repo->rollBack();
            }
            return Result::failure('Không thể lưu điểm đồ án học phần.', 'INTERNAL_ERROR');
        }
    }

    /**
     * @param string[] $actorRoles
     */
    private function resolveVerifiedRole(int $actorId, array $actorRoles): ?string
    {
        $activeRole = $this->repo->getActiveActorRole($actorId);
        if ($activeRole === null) {
            return null;
        }
        $normalizedClaims = array_map(static fn ($r): string => strtolower(trim((string)$r)), $actorRoles);
        if ($normalizedClaims !== [] && !in_array($activeRole, $normalizedClaims, true)) {
            return null;
        }
        return $activeRole;
    }

    /**
     * @param array<string, mixed> $section
     * @return array<string, bool>
     */
    private function computeSectionPermissions(string $activeRole, int $actorId, array $section): array
    {
        $isAdminOrDean = in_array($activeRole, ['admin', 'dean'], true);
        $isSecretary = ($activeRole === 'secretary');
        $isSupervisor = ($activeRole === 'lecturer' && $actorId === (int)($section['lecturer_id'] ?? 0));
        $isExaminer = ($activeRole === 'lecturer' && !empty($section['examiner_id']) && $actorId === (int)$section['examiner_id']);

        return [
            'can_view' => $isAdminOrDean || $isSecretary || $isSupervisor || $isExaminer,
            'is_supervisor' => $isSupervisor,
            'is_examiner' => $isExaminer,
            'is_admin_or_dean' => $isAdminOrDean,
            'is_read_only' => $isSecretary,
            'can_edit_supervisor_score' => $isSupervisor || $isAdminOrDean,
            'can_edit_examiner_score' => $isExaminer || $isAdminOrDean,
            'can_adjust_individuals' => $isSupervisor || $isAdminOrDean,
            'can_finalize' => $isSupervisor || $isAdminOrDean,
        ];
    }

    private function parseNumeric(mixed $value, string $label): float
    {
        if (is_int($value) || is_float($value)) {
            return (float)$value;
        }
        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed !== '' && is_numeric($trimmed)) {
                return (float)$trimmed;
            }
        }
        throw new InvalidArgumentException("{$label} không phải là giá trị số hợp lệ.");
    }
}
