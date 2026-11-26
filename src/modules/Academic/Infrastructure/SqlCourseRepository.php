<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Infrastructure;

use DateTimeImmutable;
use SmartThesis\Modules\Academic\Domain\Course;
use SmartThesis\Modules\Academic\Domain\CourseRepositoryInterface;
use SmartThesis\Modules\Academic\Domain\CourseSection;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlCourseRepository — Triển khai lưu trữ Học phần, Lớp học phần và Ghi danh tín chỉ trên MySQL 8.4.
 */
final class SqlCourseRepository implements CourseRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    /** @param array<string, mixed> $row */
    private function mapCourse(array $row): Course
    {
        return new Course(
            (int)$row['id'],
            (string)$row['course_code'],
            (string)$row['course_name'],
            $row['department'] ?? null,
            (int)$row['credits'],
            (int)$row['sequence_order'],
            !empty($row['prerequisite_course_id']) ? (int)$row['prerequisite_course_id'] : null,
            (string)$row['default_grading_mode'],
            (int)$row['default_min_team_size'],
            (int)$row['default_max_team_size'],
            $row['description'] ?? null,
            (bool)($row['is_active'] ?? true),
            !empty($row['created_by']) ? (int)$row['created_by'] : null,
            !empty($row['created_at']) ? new DateTimeImmutable((string)$row['created_at']) : null,
            !empty($row['deleted_at']) ? new DateTimeImmutable((string)$row['deleted_at']) : null
        );
    }

    /** @param array<string, mixed> $row */
    private function mapSection(array $row): CourseSection
    {
        return new CourseSection(
            (int)$row['id'],
            (int)$row['course_id'],
            (int)$row['round_id'],
            (string)$row['section_code'],
            (int)$row['lecturer_id'],
            !empty($row['examiner_id']) ? (int)$row['examiner_id'] : null,
            (string)$row['grading_mode'],
            (float)$row['supervisor_weight'],
            (float)$row['examiner_weight'],
            (int)$row['min_team_size'],
            (int)$row['max_team_size'],
            (int)$row['max_students'],
            (int)$row['max_groups'],
            (bool)($row['require_outline'] ?? false),
            (bool)($row['allow_lineage_inheritance'] ?? true),
            !empty($row['enroll_open_at']) ? new DateTimeImmutable((string)$row['enroll_open_at']) : null,
            !empty($row['enroll_close_at']) ? new DateTimeImmutable((string)$row['enroll_close_at']) : null,
            (string)$row['status'],
            !empty($row['created_by']) ? (int)$row['created_by'] : null,
            !empty($row['created_at']) ? new DateTimeImmutable((string)$row['created_at']) : null,
            !empty($row['deleted_at']) ? new DateTimeImmutable((string)$row['deleted_at']) : null
        );
    }

    public function findCourseById(int $id): ?Course
    {
        $row = $this->db->fetchOne('SELECT * FROM courses WHERE id = ? AND deleted_at IS NULL', [$id]);
        return $row ? $this->mapCourse($row) : null;
    }

    public function findCourseByCode(string $courseCode): ?Course
    {
        $row = $this->db->fetchOne(
            'SELECT * FROM courses WHERE course_code = ? AND deleted_at IS NULL',
            [strtoupper(trim($courseCode))]
        );
        return $row ? $this->mapCourse($row) : null;
    }

    public function listCourses(bool $onlyActive = true): array
    {
        $sql = 'SELECT * FROM courses WHERE deleted_at IS NULL';
        if ($onlyActive) {
            $sql .= ' AND is_active = 1';
        }
        $sql .= ' ORDER BY sequence_order ASC, course_code ASC';
        return array_map([$this, 'mapCourse'], $this->db->fetchAll($sql));
    }

    public function saveCourse(Course $course): int
    {
        if ($course->getId() === null) {
            $this->db->execute(
                'INSERT INTO courses (course_code, course_name, department, credits, sequence_order, prerequisite_course_id, default_grading_mode, default_min_team_size, default_max_team_size, description, is_active, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $course->getCourseCode(),
                    $course->getCourseName(),
                    $course->getDepartment(),
                    $course->getCredits(),
                    $course->getSequenceOrder(),
                    $course->getPrerequisiteCourseId(),
                    $course->getDefaultGradingMode(),
                    $course->getDefaultMinTeamSize(),
                    $course->getDefaultMaxTeamSize(),
                    $course->getDescription(),
                    $course->isActive() ? 1 : 0,
                    $course->getCreatedBy(),
                ]
            );
            return (int)$this->db->getPdo()->lastInsertId();
        }

        $this->db->execute(
            'UPDATE courses SET course_code = ?, course_name = ?, department = ?, credits = ?, sequence_order = ?, prerequisite_course_id = ?, default_grading_mode = ?, default_min_team_size = ?, default_max_team_size = ?, description = ?, is_active = ? WHERE id = ?',
            [
                $course->getCourseCode(),
                $course->getCourseName(),
                $course->getDepartment(),
                $course->getCredits(),
                $course->getSequenceOrder(),
                $course->getPrerequisiteCourseId(),
                $course->getDefaultGradingMode(),
                $course->getDefaultMinTeamSize(),
                $course->getDefaultMaxTeamSize(),
                $course->getDescription(),
                $course->isActive() ? 1 : 0,
                $course->getId(),
            ]
        );
        return (int)$course->getId();
    }

    public function findSectionById(int $id): ?CourseSection
    {
        $row = $this->db->fetchOne('SELECT * FROM course_sections WHERE id = ? AND deleted_at IS NULL', [$id]);
        return $row ? $this->mapSection($row) : null;
    }

    public function findSectionContext(int $sectionId): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT cs.*, c.course_code, c.course_name, c.credits, c.department, c.sequence_order, c.prerequisite_course_id,
                    rr.semester, rr.academic_year,
                    lu.full_name AS lecturer_name,
                    eu.full_name AS examiner_name,
                    (SELECT COUNT(*) FROM course_section_enrollments cse WHERE cse.section_id = cs.id AND cse.status IN ('enrolled','completed')) AS enrolled_count,
                    (SELECT COUNT(*) FROM project_groups pg WHERE pg.section_id = cs.id AND pg.status IN ('forming','locked','completed')) AS group_count
             FROM course_sections cs
             JOIN courses c ON c.id = cs.course_id
             JOIN registration_rounds rr ON rr.id = cs.round_id
             JOIN users lu ON lu.id = cs.lecturer_id
             LEFT JOIN users eu ON eu.id = cs.examiner_id
             WHERE cs.id = ? AND cs.deleted_at IS NULL
             LIMIT 1",
            [$sectionId]
        );
        return $row ?: null;
    }

    public function listSections(?int $roundId = null, ?int $lecturerId = null, ?string $status = null): array
    {
        $where = ['cs.deleted_at IS NULL', 'c.deleted_at IS NULL'];
        $params = [];
        if ($roundId !== null && $roundId > 0) {
            $where[] = 'cs.round_id = ?';
            $params[] = $roundId;
        }
        if ($lecturerId !== null && $lecturerId > 0) {
            $where[] = '(cs.lecturer_id = ? OR cs.examiner_id = ?)';
            $params[] = $lecturerId;
            $params[] = $lecturerId;
        }
        if ($status !== null && in_array($status, CourseSection::VALID_STATUSES, true)) {
            $where[] = 'cs.status = ?';
            $params[] = $status;
        }
        $sql = "SELECT cs.*, c.course_code, c.course_name, c.credits, c.department, c.sequence_order,
                       rr.semester, rr.academic_year,
                       lu.full_name AS lecturer_name,
                       eu.full_name AS examiner_name,
                       (SELECT COUNT(*) FROM course_section_enrollments cse WHERE cse.section_id = cs.id AND cse.status IN ('enrolled','completed')) AS enrolled_count,
                       (SELECT COUNT(*) FROM project_groups pg WHERE pg.section_id = cs.id AND pg.status IN ('forming','locked','completed')) AS group_count
                FROM course_sections cs
                JOIN courses c ON c.id = cs.course_id
                JOIN registration_rounds rr ON rr.id = cs.round_id
                JOIN users lu ON lu.id = cs.lecturer_id
                LEFT JOIN users eu ON eu.id = cs.examiner_id
                WHERE " . implode(' AND ', $where) . '
                ORDER BY rr.academic_year DESC, rr.semester DESC, c.sequence_order ASC, cs.section_code ASC';

        return $this->db->fetchAll($sql, $params);
    }

    public function saveSection(CourseSection $section): int
    {
        if ($section->getId() === null) {
            $this->db->execute(
                'INSERT INTO course_sections (course_id, round_id, section_code, lecturer_id, examiner_id, grading_mode, supervisor_weight, examiner_weight, min_team_size, max_team_size, max_students, max_groups, require_outline, allow_lineage_inheritance, enroll_open_at, enroll_close_at, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $section->getCourseId(),
                    $section->getRoundId(),
                    $section->getSectionCode(),
                    $section->getLecturerId(),
                    $section->getExaminerId(),
                    $section->getGradingMode(),
                    $section->getSupervisorWeight(),
                    $section->getExaminerWeight(),
                    $section->getMinTeamSize(),
                    $section->getMaxTeamSize(),
                    $section->getMaxStudents(),
                    $section->getMaxGroups(),
                    $section->requiresOutline() ? 1 : 0,
                    $section->allowsLineageInheritance() ? 1 : 0,
                    $section->getEnrollOpenAt()?->format('Y-m-d H:i:s'),
                    $section->getEnrollCloseAt()?->format('Y-m-d H:i:s'),
                    $section->getStatus(),
                    $section->getCreatedBy(),
                ]
            );
            return (int)$this->db->getPdo()->lastInsertId();
        }

        $this->db->execute(
            'UPDATE course_sections SET section_code = ?, lecturer_id = ?, examiner_id = ?, grading_mode = ?, supervisor_weight = ?, examiner_weight = ?, min_team_size = ?, max_team_size = ?, max_students = ?, max_groups = ?, require_outline = ?, allow_lineage_inheritance = ?, enroll_open_at = ?, enroll_close_at = ?, status = ? WHERE id = ?',
            [
                $section->getSectionCode(),
                $section->getLecturerId(),
                $section->getExaminerId(),
                $section->getGradingMode(),
                $section->getSupervisorWeight(),
                $section->getExaminerWeight(),
                $section->getMinTeamSize(),
                $section->getMaxTeamSize(),
                $section->getMaxStudents(),
                $section->getMaxGroups(),
                $section->requiresOutline() ? 1 : 0,
                $section->allowsLineageInheritance() ? 1 : 0,
                $section->getEnrollOpenAt()?->format('Y-m-d H:i:s'),
                $section->getEnrollCloseAt()?->format('Y-m-d H:i:s'),
                $section->getStatus(),
                $section->getId(),
            ]
        );
        return (int)$section->getId();
    }

    public function isStudentEnrolledInSection(int $studentId, int $sectionId): bool
    {
        return (bool)$this->db->fetchOne(
            "SELECT id FROM course_section_enrollments WHERE student_id = ? AND section_id = ? AND status IN ('enrolled','completed') LIMIT 1",
            [$studentId, $sectionId]
        );
    }

    public function hasCompletedCourse(int $studentId, int $courseId): bool
    {
        $row = $this->db->fetchOne(
            "SELECT r.id
             FROM registrations r
             JOIN course_sections cs ON cs.id = r.section_id
             LEFT JOIN grades g ON g.registration_id = r.id
             WHERE r.student_id = ?
               AND cs.course_id = ?
               AND r.status = 'completed'
               AND r.grading_status = 'finalized'
               AND (g.final_score IS NULL OR g.final_score >= 4.0)
             LIMIT 1",
            [$studentId, $courseId]
        );
        if ($row) {
            return true;
        }
        return (bool)$this->db->fetchOne(
            "SELECT cse.id
             FROM course_section_enrollments cse
             JOIN course_sections cs ON cs.id = cse.section_id
             WHERE cse.student_id = ? AND cs.course_id = ? AND cse.status = 'completed'
             LIMIT 1",
            [$studentId, $courseId]
        );
    }

    public function enrollStudentsInSection(int $sectionId, array $studentIds, ?int $actorId = null): array
    {
        return $this->db->transactional(function () use ($sectionId, $studentIds, $actorId): array {
            $sectionRow = $this->db->fetchOne('SELECT id, max_students FROM course_sections WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$sectionId]);
            if (!$sectionRow) {
                throw new \RuntimeException('Không tìm thấy lớp học phần.');
            }
            $maxStudents = (int)$sectionRow['max_students'];
            $countRow = $this->db->fetchOne(
                "SELECT COUNT(*) AS cnt FROM course_section_enrollments WHERE section_id = ? AND status IN ('enrolled','completed') FOR UPDATE",
                [$sectionId]
            );
            $currentCount = (int)($countRow['cnt'] ?? 0);

            $enrolled = [];
            $skipped = [];

            foreach ($studentIds as $studentId) {
                $user = $this->db->fetchOne(
                    "SELECT id FROM users WHERE id = ? AND role = 'student' AND is_active = 1 AND account_status = 'active' AND is_deleted = 0 AND deleted_at IS NULL",
                    [$studentId]
                );
                if (!$user) {
                    $skipped[$studentId] = 'NOT_ACTIVE_STUDENT';
                    continue;
                }
                $existing = $this->db->fetchOne(
                    'SELECT id, status FROM course_section_enrollments WHERE section_id = ? AND student_id = ? FOR UPDATE',
                    [$sectionId, $studentId]
                );
                if ($existing && in_array((string)$existing['status'], ['enrolled', 'completed'], true)) {
                    $skipped[$studentId] = 'ALREADY_ENROLLED';
                    continue;
                }
                if ($currentCount >= $maxStudents) {
                    $skipped[$studentId] = 'SECTION_FULL';
                    continue;
                }
                if ($existing) {
                    $this->db->execute(
                        "UPDATE course_section_enrollments SET status = 'enrolled', enrolled_by = ?, enrolled_at = NOW() WHERE id = ?",
                        [$actorId, (int)$existing['id']]
                    );
                } else {
                    $this->db->execute(
                        "INSERT INTO course_section_enrollments (section_id, student_id, status, enrolled_by) VALUES (?, ?, 'enrolled', ?)",
                        [$sectionId, $studentId, $actorId]
                    );
                }
                $currentCount++;
                $enrolled[] = $studentId;
            }

            return ['enrolled' => $enrolled, 'skipped' => $skipped];
        });
    }

    public function listStudentEnrolledSections(int $studentId, ?int $roundId = null): array
    {
        $sql = "SELECT cse.id AS enrollment_id, cse.status AS enrollment_status, cse.enrolled_at,
                       cs.*, c.course_code, c.course_name, c.credits, c.sequence_order,
                       rr.semester, rr.academic_year,
                       lu.full_name AS lecturer_name, eu.full_name AS examiner_name,
                       r.id AS registration_id, r.status AS reg_status, r.group_id,
                       pg.group_code, pg.group_name, pg.join_code
                FROM course_section_enrollments cse
                JOIN course_sections cs ON cs.id = cse.section_id
                JOIN courses c ON c.id = cs.course_id
                JOIN registration_rounds rr ON rr.id = cs.round_id
                JOIN users lu ON lu.id = cs.lecturer_id
                LEFT JOIN users eu ON eu.id = cs.examiner_id
                LEFT JOIN registrations r ON r.student_id = cse.student_id AND r.section_id = cs.id AND r.status NOT IN ('rejected','cancelled')
                LEFT JOIN project_groups pg ON pg.id = r.group_id
                WHERE cse.student_id = ? AND cse.status IN ('enrolled','completed') AND cs.deleted_at IS NULL";
        $params = [$studentId];
        if ($roundId !== null && $roundId > 0) {
            $sql .= ' AND cs.round_id = ?';
            $params[] = $roundId;
        }
        $sql .= ' ORDER BY rr.academic_year DESC, rr.semester DESC, c.sequence_order ASC, cs.id DESC';

        return $this->db->fetchAll($sql, $params);
    }

    public function listSectionEnrollments(int $sectionId): array
    {
        return $this->db->fetchAll(
            "SELECT cse.*, u.username AS student_code, u.full_name, u.class_name, u.email,
                    pg.id AS group_id, pg.group_code, pg.group_name, pgm.role AS group_role,
                    r.id AS registration_id, r.status AS reg_status, r.grading_status, g.final_score
             FROM course_section_enrollments cse
             JOIN users u ON u.id = cse.student_id
             LEFT JOIN project_group_members pgm ON pgm.section_id = cse.section_id AND pgm.student_id = cse.student_id AND pgm.status = 'active'
             LEFT JOIN project_groups pg ON pg.id = pgm.group_id
             LEFT JOIN registrations r ON r.section_id = cse.section_id AND r.student_id = cse.student_id AND r.status NOT IN ('rejected','cancelled')
             LEFT JOIN grades g ON g.registration_id = r.id
             WHERE cse.section_id = ?
             ORDER BY u.username ASC",
            [$sectionId]
        );
    }

    public function countEnrolledInSection(int $sectionId): int
    {
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt FROM course_section_enrollments WHERE section_id = ? AND status IN ('enrolled','completed')",
            [$sectionId]
        );
        return (int)($row['cnt'] ?? 0);
    }

    public function findSectionByRegistrationId(int $registrationId): ?array
    {
        $row = $this->db->fetchOne(
            "SELECT cs.*, c.course_code, c.course_name, c.credits, c.sequence_order,
                    rr.semester, rr.academic_year
             FROM registrations r
             JOIN course_sections cs ON cs.id = r.section_id
             JOIN courses c ON c.id = cs.course_id
             JOIN registration_rounds rr ON rr.id = cs.round_id
             WHERE r.id = ?
             LIMIT 1",
            [$registrationId]
        );
        return $row ?: null;
    }
}
