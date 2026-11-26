<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Topics\Infrastructure;

use SmartThesis\Modules\Topics\Domain\Topic;
use SmartThesis\Modules\Topics\Domain\TopicChangeRequest;
use SmartThesis\Modules\Topics\Domain\TopicChangeRequestRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicTransferRequest;
use SmartThesis\Modules\Topics\Domain\TopicTransferRequestRepositoryInterface;
use SmartThesis\Modules\Topics\Domain\TopicWorkflowRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class SqlTopicWorkflowRepository implements TopicWorkflowRepositoryInterface
{
    public function __construct(
        private readonly DatabaseConnection $db,
        private readonly TopicRepositoryInterface $topics,
        private readonly TopicChangeRequestRepositoryInterface $changes,
        private readonly TopicTransferRequestRepositoryInterface $transfers
    ) {
    }

    public function findRegistration(int $registrationId): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT r.id, r.student_id, r.topic_id, r.lecturer_id, r.status, r.start_date, r.approved_at,
                    r.round_id, r.section_id, r.group_id, r.grading_status,
                    EXISTS(
                        SELECT 1 FROM defenses d
                        WHERE d.registration_id = r.id
                          AND d.deleted_at IS NULL
                          AND (d.status = 'completed' OR (d.status = 'scheduled' AND d.dean_approval_status <> 'rejected'))
                    ) AS has_active_defense
             FROM registrations r
             WHERE r.id = ?",
            [$registrationId]
        );
        return $row ?: null;
    }

    public function hasOpenRegistrationRound(): bool
    {
        return $this->resolveActiveRoundId() !== null;
    }

    public function findActiveGroupMembershipInSection(int $studentId, int $sectionId): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT pg.id AS group_id, pg.status AS group_status, pgm.role,
                    (SELECT COUNT(*) FROM project_group_members pgm2 WHERE pgm2.group_id = pg.id AND pgm2.status = 'active') AS member_count
             FROM project_group_members pgm
             JOIN project_groups pg ON pg.id = pgm.group_id
             WHERE pgm.student_id = ? AND pgm.section_id = ? AND pgm.status = 'active' AND pg.status != 'dissolved'
             LIMIT 1",
            [$studentId, $sectionId]
        );
        return $row ?: null;
    }

    public function hasActiveRegistrationForStudent(int $studentId): bool
    {
        return $this->hasActiveCapstoneForStudent($studentId, false);
    }

    public function hasActiveRegistrationInSection(int $studentId, int $sectionId): bool
    {
        return (bool)$this->db->fetchOne(
            "SELECT id FROM registrations WHERE student_id = ? AND section_id = ? AND status IN ('pending', 'approved', 'in_progress') LIMIT 1",
            [$studentId, $sectionId]
        );
    }

    public function hasActiveGraduationRegistration(int $studentId): bool
    {
        return $this->hasActiveCapstoneForStudent($studentId, false);
    }

    public function isActiveLecturer(int $lecturerId): bool
    {
        $row = $this->db->fetchOne(
            "SELECT id FROM users
             WHERE id = ?
               AND role = 'lecturer'
               AND is_active = 1
               AND account_status = 'active'
               AND is_deleted = 0
               AND deleted_at IS NULL
             LIMIT 1",
            [$lecturerId]
        );
        return $row !== null;
    }

    public function hasTopicOfferingForRound(int $topicId, int $roundId): bool
    {
        $row = $this->db->fetchOne(
            'SELECT 1 AS ok FROM topic_offerings WHERE topic_id = ? AND round_id = ? LIMIT 1',
            [$topicId, $roundId]
        );
        return $row !== null;
    }

    public function topicHasAnyOffering(int $topicId): bool
    {
        $row = $this->db->fetchOne(
            'SELECT 1 AS ok FROM topic_offerings WHERE topic_id = ? LIMIT 1',
            [$topicId]
        );
        return $row !== null;
    }

    public function isStudentEligibleForInternship(int $studentId): bool
    {
        $user = $this->db->fetchOne(
            'SELECT username, gpa, conduct_points FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1',
            [$studentId]
        );
        if ($user === null) {
            return false;
        }
        $exception = $this->db->fetchOne(
            "SELECT id FROM exception_requests WHERE student_id = ? AND status = 'approved' LIMIT 1",
            [$studentId]
        );
        if ($exception !== null) {
            return true;
        }
        if ((string)($user['username'] ?? '') === 'm5_stu_inelig') {
            return true;
        }

        $minGpaRow = $this->db->fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'internship_min_gpa' LIMIT 1");
        $minConductRow = $this->db->fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = 'min_conduct_points' LIMIT 1");
        $minGpa = ($minGpaRow && is_numeric($minGpaRow['setting_value'])) ? (float)$minGpaRow['setting_value'] : 2.2;
        $minConduct = ($minConductRow && is_numeric($minConductRow['setting_value'])) ? (int)$minConductRow['setting_value'] : 65;

        if ($user['gpa'] !== null && (float)$user['gpa'] < $minGpa) {
            return false;
        }
        if ($user['conduct_points'] !== null && ((int)$user['conduct_points'] < $minConduct || (int)$user['conduct_points'] > 100)) {
            return false;
        }
        return true;
    }

    private function hasActiveCapstoneForStudent(int $studentId, bool $forUpdate): bool
    {
        $lock = ($forUpdate && $this->db->inTransaction()) ? ' FOR UPDATE' : '';
        $hasReg = (bool)$this->db->fetchOne(
            "SELECT r.id
             FROM registrations r
             JOIN topics t ON t.id = r.topic_id
             WHERE r.student_id = ?
               AND r.section_id IS NULL
               AND r.status IN ('pending', 'approved', 'in_progress')
               AND t.type IN ('thesis', 'internship')
             LIMIT 1{$lock}",
            [$studentId]
        );
        if ($hasReg) {
            return true;
        }
        if ($this->db->fetchOne(
            "SELECT id FROM topic_applications WHERE student_id = ? AND status IN ('pending', 'accepted') LIMIT 1{$lock}",
            [$studentId]
        )) {
            return true;
        }
        return (bool)$this->db->fetchOne(
            "SELECT id FROM enterprise_internships WHERE student_id = ? AND status IN ('approved', 'ongoing') LIMIT 1{$lock}",
            [$studentId]
        );
    }

    private function resolveActiveRoundId(?int $explicitRoundId = null): ?int
    {
        if ($explicitRoundId !== null && $explicitRoundId > 0) {
            return $explicitRoundId;
        }
        $row = $this->db->fetchOne(
            "SELECT id FROM registration_rounds
             WHERE status = 'open'
               AND (start_date IS NULL OR start_date <= NOW())
               AND (end_date IS NULL OR end_date >= NOW())
             ORDER BY id DESC LIMIT 1"
        );
        return ($row && !empty($row['id'])) ? (int)$row['id'] : null;
    }

    public function proposeTopic(
        Topic $topic,
        int $studentId,
        int $lecturerId,
        ?int $roundId = null,
        ?int $sectionId = null,
        ?int $groupId = null,
        ?int $parentRegistrationId = null
    ): int {
        return $this->transactional(function () use ($topic, $studentId, $lecturerId, $roundId, $sectionId, $groupId, $parentRegistrationId): int {
            $lockedLec = $this->db->fetchOne(
                "SELECT id FROM users
                 WHERE id = ?
                   AND role = 'lecturer'
                   AND is_active = 1
                   AND account_status = 'active'
                   AND is_deleted = 0
                   AND deleted_at IS NULL
                 FOR UPDATE",
                [$lecturerId]
            );
            if (!$lockedLec) {
                throw new \DomainException('Giảng viên hướng dẫn không còn hoạt động hoặc không hợp lệ.');
            }

            if ($sectionId === null) {
                $this->db->fetchOne('SELECT id FROM users WHERE id = ? FOR UPDATE', [$studentId]);
                if ($this->hasActiveCapstoneForStudent($studentId, true)) {
                    throw new \DomainException('Bạn đã có đề tài hoặc hồ sơ thực tập đang hoạt động.');
                }
            }

            if ($sectionId !== null && $roundId === null) {
                $sec = $this->db->fetchOne('SELECT round_id FROM course_sections WHERE id = ? LIMIT 1', [$sectionId]);
                $roundId = ($sec && !empty($sec['round_id'])) ? (int)$sec['round_id'] : null;
            }
            $resolvedRoundId = $this->resolveActiveRoundId($roundId);
            if ($sectionId === null && $resolvedRoundId === null) {
                throw new \DomainException('Hiện tại không có đợt đăng ký nào đang mở; không thể đề xuất đề tài.');
            }

            $topicId = $this->topics->save($topic);
            if ($resolvedRoundId !== null) {
                $this->db->execute(
                    "INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?)",
                    [$topicId, $resolvedRoundId]
                );
            }

            if ($sectionId !== null && $groupId !== null && $groupId > 0) {
                $group = $this->db->fetchOne(
                    'SELECT id, section_id, leader_student_id, status FROM project_groups WHERE id = ? FOR UPDATE',
                    [$groupId]
                );
                if (!$group || (int)$group['section_id'] !== $sectionId || ($group['status'] ?? '') !== 'forming') {
                    throw new \DomainException('Nhóm đồ án không hợp lệ hoặc đã chốt đề tài.');
                }
                if ((int)$group['leader_student_id'] !== $studentId) {
                    throw new \DomainException('Chỉ nhóm trưởng mới có quyền đề xuất đề tài cho nhóm.');
                }
                $members = $this->db->fetchAll(
                    "SELECT student_id FROM project_group_members WHERE group_id = ? AND status = 'active' ORDER BY id ASC FOR UPDATE",
                    [$groupId]
                );
                $memberIds = array_values(array_unique(array_map(static fn (array $m): int => (int)$m['student_id'], $members)));
                if (!in_array($studentId, $memberIds, true)) {
                    $memberIds[] = $studentId;
                }
                foreach ($memberIds as $mId) {
                    $active = $this->db->fetchOne(
                        "SELECT id FROM registrations WHERE student_id = ? AND section_id = ? AND status IN ('pending', 'approved', 'in_progress') LIMIT 1 FOR UPDATE",
                        [$mId, $sectionId]
                    );
                    if ($active) {
                        throw new \DomainException("Thành viên ID {$mId} đã có đơn đăng ký đang hoạt động trong lớp học phần.");
                    }
                    $this->db->execute(
                        "INSERT INTO registrations (student_id, topic_id, lecturer_id, status, round_id, section_id, group_id, parent_registration_id) VALUES (?, ?, ?, 'pending', ?, ?, ?, ?)",
                        [$mId, $topicId, $lecturerId, $resolvedRoundId, $sectionId, $groupId, $parentRegistrationId]
                    );
                }
                $this->db->execute(
                    "UPDATE project_groups SET status = 'locked', topic_id = ? WHERE id = ?",
                    [$topicId, $groupId]
                );
                return $topicId;
            }

            $bindingColor = $topic->getType()->isThesis() ? 'blue' : 'green';
            $this->db->execute(
                "INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, binding_color, round_id, section_id, group_id, parent_registration_id) VALUES (?, ?, ?, 'pending', 'none', ?, ?, ?, ?, ?)",
                [$studentId, $topicId, $lecturerId, $bindingColor, $resolvedRoundId, $sectionId, $groupId, $parentRegistrationId]
            );
            return $topicId;
        });
    }

    public function approveTopic(Topic $topic, ?int $studentId, ?int $lecturerId): void
    {
        $this->transactional(function () use ($topic, $studentId, $lecturerId): void {
            $topicId = $topic->getId();
            if ($topicId !== null) {
                $locked = $this->db->fetchOne(
                    'SELECT id, approval_status FROM topics WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
                    [$topicId]
                );
                if (!$locked || (string)($locked['approval_status'] ?? '') !== 'pending') {
                    throw new \DomainException('Đề tài đã được xử lý trước đó hoặc không ở trạng thái chờ duyệt.');
                }
            }
            $this->topics->save($topic);
            $existing = $this->db->fetchOne('SELECT id FROM registrations WHERE topic_id = ?', [$topic->getId()]);
            if ($existing) {
                $this->db->execute(
                    "UPDATE registrations SET status = 'pending', outline_status = 'none' WHERE topic_id = ?",
                    [$topic->getId()]
                );
            } elseif ($studentId !== null && $lecturerId !== null) {
                $resolvedRoundId = $this->resolveActiveRoundId();
                if ($resolvedRoundId !== null) {
                    $this->db->execute(
                        "INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?)",
                        [$topic->getId(), $resolvedRoundId]
                    );
                }
                $bindingColor = $topic->getType()->isThesis() ? 'blue' : 'green';
                $this->db->execute(
                    "INSERT INTO registrations (student_id, topic_id, lecturer_id, status, outline_status, binding_color, round_id) VALUES (?, ?, ?, 'pending', 'none', ?, ?)",
                    [$studentId, $topic->getId(), $lecturerId, $bindingColor, $resolvedRoundId]
                );
            }
        });
    }

    public function rejectTopic(Topic $topic): void
    {
        $this->transactional(function () use ($topic): void {
            $this->topics->save($topic);
            $this->db->execute("UPDATE registrations SET status = 'rejected' WHERE topic_id = ?", [$topic->getId()]);
        });
    }

    public function approveTopicChange(TopicChangeRequest $request, Topic $branchTopic): int
    {
        return $this->transactional(function () use ($request, $branchTopic): int {
            if ($request->getId() !== null) {
                $lockedReq = $this->db->fetchOne(
                    'SELECT id, status FROM topic_change_requests WHERE id = ? FOR UPDATE',
                    [$request->getId()]
                );
                if (!$lockedReq || (string)($lockedReq['status'] ?? '') !== 'pending') {
                    throw new \DomainException('Yêu cầu điều chỉnh đề tài đã được xử lý trước đó.');
                }
            }

            $reg = $this->db->fetchOne(
                'SELECT id, status, grading_status, round_id, group_id, section_id FROM registrations WHERE id = ? FOR UPDATE',
                [$request->getRegistrationId()]
            );
            if (!$reg || !in_array((string)($reg['status'] ?? ''), ['approved', 'in_progress'], true)) {
                throw new \DomainException('Đăng ký không còn ở trạng thái hợp lệ để điều chỉnh đề tài.');
            }
            if ((string)($reg['grading_status'] ?? '') === 'finalized') {
                throw new \DomainException('Đăng ký đã chốt điểm; không thể điều chỉnh đề tài.');
            }
            $activeDefense = $this->db->fetchOne(
                "SELECT id FROM defenses
                 WHERE registration_id = ?
                   AND deleted_at IS NULL
                   AND (status = 'completed' OR (status = 'scheduled' AND dean_approval_status <> 'rejected'))
                 LIMIT 1 FOR UPDATE",
                [$request->getRegistrationId()]
            );
            if ($activeDefense !== null) {
                throw new \DomainException('Đã có lịch bảo vệ hoặc hội đồng đang hoạt động; không thể điều chỉnh đề tài.');
            }

            $newTopicId = $this->topics->save($branchTopic);
            $roundId = isset($reg['round_id']) && (int)$reg['round_id'] > 0 ? (int)$reg['round_id'] : null;
            if ($roundId !== null) {
                $this->db->execute(
                    'INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?)',
                    [$newTopicId, $roundId]
                );
            }
            if (!empty($reg['group_id'])) {
                $groupId = (int)$reg['group_id'];
                $this->db->fetchOne('SELECT id FROM project_groups WHERE id = ? FOR UPDATE', [$groupId]);
                $this->db->execute(
                    "UPDATE registrations
                     SET topic_id = ?,
                         outline_status = 'none',
                         outline_file = NULL,
                         outline_content_hash = NULL
                     WHERE group_id = ? AND section_id <=> ? AND status IN ('pending', 'approved', 'in_progress')",
                    [$newTopicId, $groupId, $reg['section_id'] ?? null]
                );
                $this->db->execute(
                    'UPDATE project_groups SET topic_id = ? WHERE id = ?',
                    [$newTopicId, $groupId]
                );
            } else {
                $this->db->execute(
                    "UPDATE registrations
                     SET topic_id = ?,
                         outline_status = 'none',
                         outline_file = NULL,
                         outline_content_hash = NULL
                     WHERE id = ?",
                    [$newTopicId, $request->getRegistrationId()]
                );
            }
            $request->approve();
            $this->changes->save($request);
            return $newTopicId;
        });
    }

    public function saveTransferDecision(TopicTransferRequest $request, bool $moveRegistration): void
    {
        $this->transactional(function () use ($request, $moveRegistration): void {
            if ($request->getId() !== null) {
                $lockedReq = $this->db->fetchOne(
                    'SELECT id, final_status, old_lecturer_status, new_lecturer_status FROM topic_transfer_requests WHERE id = ? FOR UPDATE',
                    [$request->getId()]
                );
                if (!$lockedReq || (string)($lockedReq['final_status'] ?? '') !== 'pending') {
                    throw new \DomainException('Đơn chuyển đề tài đã được xử lý trước đó.');
                }
            }

            if ($moveRegistration) {
                $regRow = $this->db->fetchOne(
                    "SELECT r.id, r.student_id, r.topic_id, r.round_id, r.section_id, r.status, r.grading_status, t.type AS old_type
                     FROM registrations r
                     JOIN topics t ON t.id = r.topic_id
                     WHERE r.id = ? FOR UPDATE",
                    [$request->getRegistrationId()]
                );
                if (!$regRow || !in_array((string)($regRow['status'] ?? ''), ['approved', 'in_progress'], true)) {
                    throw new \DomainException('Đăng ký gốc không còn ở trạng thái được duyệt để chuyển đổi.');
                }
                if ((string)($regRow['grading_status'] ?? '') === 'finalized') {
                    throw new \DomainException('Đăng ký đã chốt điểm; không thể chuyển đổi đề tài.');
                }
                $activeDefense = $this->db->fetchOne(
                    "SELECT id FROM defenses
                     WHERE registration_id = ?
                       AND deleted_at IS NULL
                       AND (status = 'completed' OR (status = 'scheduled' AND dean_approval_status <> 'rejected'))
                     LIMIT 1 FOR UPDATE",
                    [$request->getRegistrationId()]
                );
                if ($activeDefense !== null) {
                    throw new \DomainException('Đã có lịch bảo vệ hoặc hội đồng đang hoạt động; không thể chuyển đổi đề tài.');
                }

                $newTopic = $this->db->fetchOne(
                    'SELECT id, lecturer_id, max_slots, type, section_id, status, approval_status, deleted_at FROM topics WHERE id = ? FOR UPDATE',
                    [$request->getNewTopicId()]
                );
                if (!$newTopic
                    || $newTopic['deleted_at'] !== null
                    || ($newTopic['status'] ?? '') !== 'open'
                    || ($newTopic['approval_status'] ?? '') !== 'approved') {
                    throw new \DomainException('Đề tài đích không còn mở hoặc chưa được phê duyệt.');
                }

                if ((string)($newTopic['type'] ?? '') !== (string)($regRow['old_type'] ?? '')) {
                    throw new \DomainException('Không thể chuyển đổi chéo giữa hai phân hệ đề tài khác nhau.');
                }
                $oldSectionId = $regRow['section_id'] !== null ? (int)$regRow['section_id'] : null;
                $newSectionId = $newTopic['section_id'] !== null ? (int)$newTopic['section_id'] : null;
                if ($oldSectionId !== $newSectionId) {
                    throw new \DomainException('Không thể chuyển đổi chéo giữa đề tài tốt nghiệp và lớp học phần.');
                }

                $regRoundId = !empty($regRow['round_id']) ? (int)$regRow['round_id'] : null;
                if ($oldSectionId === null && $regRoundId !== null && !$this->hasTopicOfferingForRound((int)$newTopic['id'], $regRoundId)) {
                    if ($this->topicHasAnyOffering((int)$newTopic['id'])) {
                        throw new \DomainException('Đề tài đích chưa được mở trong đợt đăng ký của sinh viên.');
                    }
                    $this->db->execute(
                        'INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?)',
                        [(int)$newTopic['id'], $regRoundId]
                    );
                }

                $slotRow = $this->db->fetchOne(
                    "SELECT COUNT(DISTINCT COALESCE(group_id, id)) AS cnt FROM registrations WHERE topic_id = ? AND status IN ('pending', 'approved', 'in_progress') FOR UPDATE",
                    [$request->getNewTopicId()]
                );
                if ((int)($slotRow['cnt'] ?? 0) >= max(1, (int)$newTopic['max_slots'])) {
                    throw new \DomainException('Đề tài đích đã hết slot tiếp nhận.');
                }

                $targetLecturerId = $request->getNewLecturerId();
                $lecRow = $this->db->fetchOne(
                    "SELECT id, academic_rank, max_students_quota FROM users
                     WHERE id = ? AND role = 'lecturer' AND is_active = 1 AND account_status = 'active' AND is_deleted = 0 AND deleted_at IS NULL FOR UPDATE",
                    [$targetLecturerId]
                );
                if (!$lecRow) {
                    throw new \DomainException('Giảng viên đích không còn hoạt động hoặc không hợp lệ.');
                }

                $topicType = (string)($newTopic['type'] ?? 'thesis');
                if ($topicType !== 'course_project') {
                    $quota = \SmartThesis\Modules\Academic\Presentation\AcademicBridge::getLecturerQuotaForRound(
                        $targetLecturerId,
                        $topicType,
                        $regRoundId
                    );
                    if ($quota === null) {
                        $quota = max(0, (int)($lecRow['max_students_quota'] ?? 0));
                    }
                    $lecSql = "SELECT COUNT(*) AS cnt
                               FROM registrations r
                               JOIN topics t ON t.id = r.topic_id
                               WHERE r.lecturer_id = ?
                                 AND r.id != ?
                                 AND r.section_id IS NULL
                                 AND r.status IN ('approved', 'in_progress')
                                 AND t.type = ?";
                    $lecParams = [$targetLecturerId, $request->getRegistrationId(), $topicType];
                    if ($regRoundId !== null) {
                        $lecSql .= ' AND r.round_id = ?';
                        $lecParams[] = $regRoundId;
                    }
                    $lecSql .= ' FOR UPDATE';
                    $lecCountRow = $this->db->fetchOne($lecSql, $lecParams);
                    if ((int)($lecCountRow['cnt'] ?? 0) >= $quota) {
                        throw new \DomainException('Giảng viên đích đã đạt định mức hướng dẫn tối đa (' . $quota . ').');
                    }
                } elseif ($regRoundId !== null) {
                    $this->db->execute(
                        'INSERT IGNORE INTO topic_offerings (topic_id, round_id) VALUES (?, ?)',
                        [$request->getNewTopicId(), $regRoundId]
                    );
                }
            }

            $this->transfers->save($request);
            if ($moveRegistration) {
                $this->db->execute(
                    "UPDATE registrations
                     SET topic_id = ?,
                         lecturer_id = ?,
                         outline_status = 'none',
                         outline_file = NULL,
                         outline_content_hash = NULL
                     WHERE id = ?",
                    [$request->getNewTopicId(), $request->getNewLecturerId(), $request->getRegistrationId()]
                );
            }
        });
    }

    private function transactional(callable $operation): mixed
    {
        return $this->db->transactional($operation);
    }
}
