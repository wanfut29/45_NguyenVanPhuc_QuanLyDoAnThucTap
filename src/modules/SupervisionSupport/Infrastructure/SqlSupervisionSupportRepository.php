<?php
declare(strict_types=1);

namespace SmartThesis\Modules\SupervisionSupport\Infrastructure;

use PDO;
use SmartThesis\Modules\SupervisionSupport\Domain\SupervisionSupportPolicy;

final class SqlSupervisionSupportRepository
{
    private const MASKED_CONFIDENTIAL_TOPIC = '[Đề tài được ẩn do bảo mật danh tính]';

    private PDO $pdo;

    public function __construct(?\PDO $pdo = null)
    {
        $this->pdo = $pdo ?? \SmartThesis\Shared\Infrastructure\Database\DatabaseConnection::getInstance()->getPdo();
    }

    private function inTx(callable $fn): mixed
    {
        $ownsTx = !$this->pdo->inTransaction();
        if ($ownsTx) {
            $this->pdo->beginTransaction();
        }
        try {
            $result = $fn();
            if ($ownsTx && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }
            return $result;
        } catch (\Throwable $e) {
            if ($ownsTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<int, mixed> $params
     * @return array<string, mixed>|null
     */
    private function dbFetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<int, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    private function dbFetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    /**
     * @param array<int, mixed> $params
     */
    private function dbExecute(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    private function resolveCanonicalWorkType(?string $rawTopicType, mixed $sectionId, string $fallback = 'GRADUATION_PROJECT'): string
    {
        $raw = strtolower(trim((string)($rawTopicType ?? '')));
        if ($raw === 'course_project' || !empty($sectionId)) {
            return 'COURSE_PROJECT';
        }
        if ($raw === 'internship') {
            return 'GRADUATION_INTERNSHIP';
        }
        if ($raw === 'thesis') {
            return 'GRADUATION_PROJECT';
        }
        return isset(SupervisionSupportPolicy::WORK_TYPES[$fallback]) ? $fallback : 'GRADUATION_PROJECT';
    }

    public function getStudentActiveAssignments(int $studentId): array
    {
        $rows = $this->dbFetchAll("
            SELECT r.id AS registration_id,
                   r.student_id,
                   r.topic_id,
                   r.round_id,
                   r.section_id,
                   r.status AS registration_status,
                   r.grading_status,
                   COALESCE(r.lecturer_id, t.lecturer_id) AS supervisor_id,
                   u.full_name AS supervisor_name,
                   u.email AS supervisor_email,
                   t.title AS topic_title,
                   t.type AS raw_topic_type,
                   cs.section_code,
                   c.course_code,
                   c.course_name,
                   rr.semester,
                   rr.academic_year,
                   ei.id AS internship_id,
                   en.name AS enterprise_name,
                   et.title AS enterprise_topic_title
            FROM registrations r
            JOIN topics t ON t.id = r.topic_id
            LEFT JOIN course_sections cs ON cs.id = r.section_id
            LEFT JOIN courses c ON c.id = cs.course_id
            LEFT JOIN users u ON u.id = COALESCE(r.lecturer_id, t.lecturer_id)
            LEFT JOIN registration_rounds rr ON rr.id = r.round_id
            LEFT JOIN enterprise_internships ei ON ei.registration_id = r.id
                AND ei.student_id = r.student_id
                AND ei.status NOT IN ('revoked', 'suspended')
            LEFT JOIN enterprise_topics et ON et.id = ei.topic_id
            LEFT JOIN enterprises en ON en.id = ei.enterprise_id
            WHERE r.student_id = ?
              AND r.status NOT IN ('cancelled', 'rejected')
            ORDER BY r.id DESC
        ", [$studentId]);

        $assignments = [];
        foreach ($rows as $row) {
            $workType = $this->resolveCanonicalWorkType($row['raw_topic_type'] ?? null, $row['section_id'] ?? null);
            $regId = (int)$row['registration_id'];

            $milestones = $this->dbFetchAll("
                SELECT id, phase_name, status, deadline_date AS deadline, submitted_at
                FROM thesis_milestones
                WHERE reg_id = ?
                ORDER BY deadline_date ASC, id ASC
            ", [$regId]);

            $nearestDeadline = null;
            $nextMilestoneTitle = '';
            $deadlineWithin72h = false;
            $now = time();
            foreach ($milestones as $m) {
                if (!empty($m['deadline']) && ($m['status'] ?? '') !== 'approved') {
                    $nearestDeadline = $m['deadline'];
                    $nextMilestoneTitle = (string)($m['phase_name'] ?? 'Mốc tiến độ');
                    $ts = strtotime((string)$m['deadline']);
                    if ($ts !== false && ($ts - $now) <= 72 * 3600) {
                        $deadlineWithin72h = true;
                    }
                    break;
                }
            }

            $semRaw = trim((string)($row['semester'] ?? ''));
            $semShort = $semRaw !== ''
                ? (preg_match('/^HK/i', $semRaw) ? strtoupper($semRaw) : ('HK' . $semRaw))
                : '';
            $periodLabel = $semShort !== ''
                ? $semShort . (!empty($row['academic_year']) ? (' (' . $row['academic_year'] . ')') : '')
                : 'Đợt hiện tại';

            $topicTitle = trim((string)($row['topic_title'] ?? ''));
            if ($workType === 'GRADUATION_INTERNSHIP' && !empty($row['enterprise_topic_title']) && $topicTitle === '') {
                $topicTitle = trim((string)$row['enterprise_topic_title']);
            }

            $assignments[] = [
                'registration_id'      => $regId,
                'internship_id'        => !empty($row['internship_id']) ? (int)$row['internship_id'] : null,
                'is_pure_b2b'          => false,
                'enterprise_name'      => (string)($row['enterprise_name'] ?? ''),
                'student_id'           => (int)$row['student_id'],
                'topic_id'             => (int)$row['topic_id'],
                'round_id'             => (int)($row['round_id'] ?? 1),
                'section_id'           => !empty($row['section_id']) ? (int)$row['section_id'] : null,
                'course_code'          => (string)($row['course_code'] ?? ''),
                'course_name'          => (string)($row['course_name'] ?? ''),
                'section_code'         => (string)($row['section_code'] ?? ''),
                'work_type'            => $workType,
                'work_type_label'      => SupervisionSupportPolicy::WORK_TYPES[$workType] ?? $workType,
                'evaluated_role'       => SupervisionSupportPolicy::EVALUATED_ROLES[$workType] ?? 'Giảng viên hướng dẫn',
                'authority_label'      => SupervisionSupportPolicy::RESOLUTION_AUTHORITIES[$workType] ?? 'Ban Chủ nhiệm Khoa',
                'supervisor_id'        => (int)($row['supervisor_id'] ?? 0),
                'supervisor_name'      => (string)($row['supervisor_name'] ?? 'Chưa phân công'),
                'supervisor_email'     => (string)($row['supervisor_email'] ?? ''),
                'topic_title'          => $topicTitle,
                'registration_status'  => (string)($row['registration_status'] ?? ''),
                'grading_status'       => (string)($row['grading_status'] ?? 'pending'),
                'semester'             => $semShort !== '' ? ('Học kỳ ' . ltrim($semShort, 'HK')) : 'Học kỳ hiện hành',
                'academic_year'        => (string)($row['academic_year'] ?? ''),
                'period_label'         => $periodLabel,
                'nearest_deadline'     => $nearestDeadline,
                'next_deadline'        => $nearestDeadline,
                'next_milestone_title' => $nextMilestoneTitle,
                'deadline_within_72h'  => $deadlineWithin72h,
                'milestones'           => $milestones,
            ];
        }

        // Also surface active pure-B2B internships that do not have a linked academic registration_id
        $pureB2bRows = $this->dbFetchAll("
            SELECT ei.id AS internship_id,
                   ei.student_id,
                   ei.topic_id AS enterprise_topic_id,
                   ei.status AS internship_status,
                   ei.grading_status,
                   et.title AS topic_title,
                   en.name AS enterprise_name,
                   COALESCE(ta.lecturer_id, 0) AS supervisor_id,
                   u.full_name AS supervisor_name,
                   u.email AS supervisor_email
            FROM enterprise_internships ei
            JOIN enterprises en ON en.id = ei.enterprise_id
            LEFT JOIN enterprise_topics et ON et.id = ei.topic_id
            LEFT JOIN topic_applications ta ON ta.id = ei.application_id AND ta.student_id = ei.student_id
            LEFT JOIN users u ON u.id = ta.lecturer_id
            WHERE ei.student_id = ?
              AND ei.registration_id IS NULL
              AND ei.status IN ('approved', 'ongoing', 'completed')
            ORDER BY ei.id DESC
        ", [$studentId]);

        foreach ($pureB2bRows as $b2b) {
            $entName = trim((string)($b2b['enterprise_name'] ?? 'Doanh nghiệp tiếp nhận'));
            $b2bTopic = trim((string)($b2b['topic_title'] ?? ''));
            if ($b2bTopic === '') {
                $b2bTopic = 'Thực tập doanh nghiệp tại ' . $entName;
            }
            $workType = 'GRADUATION_INTERNSHIP';
            $assignments[] = [
                'registration_id'      => 0,
                'internship_id'        => (int)$b2b['internship_id'],
                'is_pure_b2b'          => true,
                'enterprise_name'      => $entName,
                'student_id'           => (int)$b2b['student_id'],
                'topic_id'             => (int)($b2b['enterprise_topic_id'] ?? 0),
                'round_id'             => 1,
                'section_id'           => null,
                'course_code'          => '',
                'course_name'          => '',
                'section_code'         => '',
                'work_type'            => $workType,
                'work_type_label'      => SupervisionSupportPolicy::WORK_TYPES[$workType] ?? $workType,
                'evaluated_role'       => SupervisionSupportPolicy::EVALUATED_ROLES[$workType] ?? 'Giảng viên phụ trách / Người hướng dẫn doanh nghiệp',
                'authority_label'      => SupervisionSupportPolicy::RESOLUTION_AUTHORITIES[$workType] ?? 'Ban Chủ nhiệm Khoa',
                'supervisor_id'        => (int)($b2b['supervisor_id'] ?? 0),
                'supervisor_name'      => trim((string)($b2b['supervisor_name'] ?? '')) !== '' ? (string)$b2b['supervisor_name'] : $entName,
                'supervisor_email'     => (string)($b2b['supervisor_email'] ?? ''),
                'topic_title'          => $b2bTopic,
                'registration_status'  => (string)($b2b['internship_status'] ?? 'ongoing'),
                'grading_status'       => (string)($b2b['grading_status'] ?? 'pending'),
                'semester'             => 'Học kỳ hiện hành',
                'academic_year'        => '',
                'period_label'         => 'Thực tập B2B',
                'nearest_deadline'     => null,
                'next_deadline'        => null,
                'next_milestone_title' => '',
                'deadline_within_72h'  => false,
                'milestones'           => [],
            ];
        }

        return $assignments;
    }

    private function appendRecord(int $registrationId, int $actorId, string $kind, ?string $role, array $payload): int
    {
        $row = $this->dbFetchOne(
            "SELECT COALESCE(MAX(version), 0) + 1 AS v FROM academic_assessment_records WHERE registration_id = ? AND kind = ? AND actor_id = ? FOR UPDATE",
            [$registrationId, $kind, $actorId]
        );
        $version = (int)($row['v'] ?? 1);
        $json = self::canonicalJson($payload);
        $hash = hash('sha256', $json);

        $this->dbExecute(
            "INSERT INTO academic_assessment_records (registration_id, actor_id, kind, assessor_role, policy_version, version, state, content, content_hash, submitted_at)
             VALUES (?, ?, ?, ?, ?, ?, 'SUBMITTED', ?, ?, NOW())",
            [$registrationId, $actorId, $kind, $role, SupervisionSupportPolicy::POLICY_VERSION, $version, $json, $hash]
        );

        $lastId = (int)$this->pdo->lastInsertId();
        if ($lastId > 0) {
            return $lastId;
        }
        $last = $this->dbFetchOne(
            "SELECT MAX(id) AS id FROM academic_assessment_records WHERE registration_id = ? AND kind = ? AND actor_id = ?",
            [$registrationId, $kind, $actorId]
        );
        return (int)($last['id'] ?? 0);
    }

    private function notifyUser(int $userId, string $title, string $message, string $type = 'info', string $link = ''): void
    {
        if ($userId <= 0) {
            return;
        }
        try {
            $this->dbExecute(
                "INSERT INTO notifications (user_id, title, message, type, link, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())",
                [$userId, $title, $message, $type, $link]
            );
        } catch (\Throwable) {
            // Non-blocking notification
        }
    }

    public function createContactRequest(
        int $studentId,
        int $registrationId,
        string $topicKey,
        string $channelKey,
        string $subject,
        string $message,
        string $workType = 'GRADUATION_PROJECT'
    ): int {
        if ($registrationId <= 0 || $studentId <= 0) {
            throw new \RuntimeException('Không tìm thấy hồ sơ đăng ký hợp lệ của sinh viên.');
        }
        if (trim($subject) === '' || trim($message) === '') {
            throw new \InvalidArgumentException('Tiêu đề và nội dung câu hỏi không được để trống.');
        }

        $result = $this->inTx(function () use ($studentId, $registrationId, $topicKey, $channelKey, $subject, $message, $workType): array {
            $reg = $this->dbFetchOne("
                SELECT r.id, r.student_id, r.round_id, r.section_id, COALESCE(r.lecturer_id, t.lecturer_id) AS supervisor_id, t.title, t.type AS raw_topic_type
                FROM registrations r
                JOIN topics t ON t.id = r.topic_id
                WHERE r.id = ? AND r.student_id = ? AND r.status NOT IN ('cancelled', 'rejected')
                FOR UPDATE
            ", [$registrationId, $studentId]);

            if (!$reg) {
                throw new \RuntimeException('Không tìm thấy hồ sơ đăng ký hợp lệ của sinh viên.');
            }

            $resolvedWorkType = $this->resolveCanonicalWorkType($reg['raw_topic_type'] ?? null, $reg['section_id'] ?? null, $workType);
            $now = date('Y-m-d H:i:s');
            $deadline = SupervisionSupportPolicy::calculateResponseDeadline($now, SupervisionSupportPolicy::DEFAULT_SLA_BUSINESS_DAYS);
            $supervisorId = (int)($reg['supervisor_id'] ?? 0);

            $payload = [
                'entity'               => 'SupervisionContactRequest',
                'request_uid'          => 'SCR-' . $registrationId . '-' . time(),
                'registration_id'      => $registrationId,
                'round_id'             => (int)($reg['round_id'] ?? 1),
                'student_id'           => $studentId,
                'supervisor_id'        => $supervisorId,
                'work_type'            => $resolvedWorkType,
                'topic_key'            => $topicKey,
                'topic_label'          => SupervisionSupportPolicy::CONTACT_TOPICS[$topicKey] ?? $topicKey,
                'channel_key'          => $channelKey,
                'channel_label'        => SupervisionSupportPolicy::CONTACT_CHANNELS[$channelKey] ?? $channelKey,
                'subject'              => trim($subject),
                'message'              => trim($message),
                'status'               => 'OPEN',
                'created_at'           => $now,
                'proposed_response_by' => $deadline,
                'responses'            => [],
                'student_confirmed_at' => null,
            ];

            $recordId = $this->appendRecord(
                $registrationId,
                $studentId,
                SupervisionSupportPolicy::KIND_CONTACT_REQUEST,
                'student',
                $payload
            );

            return [
                'record_id'     => $recordId,
                'supervisor_id' => $supervisorId,
                'subject'       => $payload['subject'],
                'title'         => (string)$reg['title'],
            ];
        });

        if ($result['supervisor_id'] > 0) {
            $this->notifyUser(
                $result['supervisor_id'],
                'Yêu cầu hỗ trợ hướng dẫn mới từ sinh viên',
                "Sinh viên vừa gửi yêu cầu trao đổi về: {$result['subject']} (Đề tài: {$result['title']}).",
                'info',
                '/lecturer/support-requests.php'
            );
        }

        return $result['record_id'];
    }

    public function replyToContactRequest(int $recordId, int $actorId, string $actorRole, string $replyText, string $channelNote = 'Trực tiếp trên hệ thống'): void
    {
        if (trim($replyText) === '') {
            throw new \InvalidArgumentException('Nội dung phản hồi không được để trống.');
        }

        $notify = $this->inTx(function () use ($recordId, $actorId, $actorRole, $replyText, $channelNote): ?array {
            $row = $this->dbFetchOne(
                "SELECT * FROM academic_assessment_records WHERE id = ? AND kind = ? AND policy_version = ? FOR UPDATE",
                [$recordId, SupervisionSupportPolicy::KIND_CONTACT_REQUEST, SupervisionSupportPolicy::POLICY_VERSION]
            );
            if (!$row) {
                throw new \RuntimeException('Không tìm thấy yêu cầu liên hệ.');
            }

            $content = json_decode((string)$row['content'], true) ?: [];
            $supervisorId = (int)($content['supervisor_id'] ?? 0);
            if ($actorRole === 'lecturer') {
                if ($supervisorId <= 0 || $actorId !== $supervisorId) {
                    throw new \RuntimeException('Bạn không có quyền phản hồi yêu cầu liên hệ không thuộc sinh viên mình hướng dẫn.');
                }
            } elseif (!in_array($actorRole, ['dean', 'secretary', 'admin'], true)) {
                throw new \RuntimeException('Vai trò không có quyền phản hồi yêu cầu liên hệ.');
            }

            $now = date('Y-m-d H:i:s');
            $content['responses'][] = [
                'actor_id'     => $actorId,
                'actor_role'   => $actorRole,
                'reply_text'   => trim($replyText),
                'channel_note' => trim($channelNote),
                'replied_at'   => $now,
            ];
            if (in_array($actorRole, ['lecturer', 'dean', 'secretary'], true)) {
                $content['status'] = 'RESPONDED';
                $content['first_responded_at'] = $content['first_responded_at'] ?? $now;
            }

            $json = self::canonicalJson($content);
            $this->dbExecute(
                "UPDATE academic_assessment_records SET content = ?, content_hash = ? WHERE id = ?",
                [$json, hash('sha256', $json), $recordId]
            );

            $targetStudentId = (int)($content['student_id'] ?? 0);
            if ($targetStudentId > 0 && $actorId !== $targetStudentId) {
                return [
                    'student_id' => $targetStudentId,
                    'subject'    => (string)($content['subject'] ?? ''),
                ];
            }
            return null;
        });

        if ($notify !== null) {
            $this->notifyUser(
                $notify['student_id'],
                'Giảng viên đã phản hồi yêu cầu hỗ trợ của bạn',
                "Yêu cầu \"{$notify['subject']}\" đã có phản hồi mới. Vui lòng kiểm tra và xác nhận.",
                'success',
                '/student/supervision-support.php'
            );
        }
    }

    public function confirmContactRequestResolved(int $recordId, int $studentId): void
    {
        $this->inTx(function () use ($recordId, $studentId): void {
            $row = $this->dbFetchOne(
                "SELECT * FROM academic_assessment_records WHERE id = ? AND kind = ? AND policy_version = ? FOR UPDATE",
                [$recordId, SupervisionSupportPolicy::KIND_CONTACT_REQUEST, SupervisionSupportPolicy::POLICY_VERSION]
            );
            if (!$row) {
                throw new \RuntimeException('Không tìm thấy yêu cầu liên hệ.');
            }
            $content = json_decode((string)$row['content'], true) ?: [];
            if ((int)$row['actor_id'] !== $studentId || (int)($content['student_id'] ?? 0) !== $studentId) {
                throw new \RuntimeException('Bạn không có quyền xác nhận yêu cầu này.');
            }
            $content['status'] = 'CONFIRMED_RESOLVED';
            $content['student_confirmed_at'] = date('Y-m-d H:i:s');
            $json = self::canonicalJson($content);
            $this->dbExecute(
                "UPDATE academic_assessment_records SET content = ?, content_hash = ? WHERE id = ?",
                [$json, hash('sha256', $json), $recordId]
            );
        });
    }

    public function submitSupervisorFeedback(
        int $studentId,
        int $registrationId,
        string $workType,
        array $ratings,
        string $comment,
        bool $confidentialIdentity = true
    ): int {
        if ($registrationId <= 0 || $studentId <= 0) {
            throw new \RuntimeException('Không tìm thấy phân công hướng dẫn hợp lệ để đánh giá.');
        }

        $normalizedRatings = [];
        $selectedCount = 0;
        $sum = 0;
        foreach (array_keys(SupervisionSupportPolicy::FEEDBACK_CRITERIA) as $criterion) {
            $val = isset($ratings[$criterion]) ? (int)$ratings[$criterion] : 0;
            $val = max(0, min(5, $val));
            $normalizedRatings[$criterion] = $val;
            if ($val > 0) {
                $selectedCount++;
                $sum += $val;
            }
        }

        if ($selectedCount === 0 && trim($comment) === '') {
            throw new \InvalidArgumentException('Vui lòng chọn ít nhất một tiêu chí đánh giá hoặc nhập nhận xét góp ý.');
        }

        return (int)$this->inTx(function () use ($studentId, $registrationId, $workType, $normalizedRatings, $selectedCount, $sum, $comment, $confidentialIdentity): int {
            $reg = $this->dbFetchOne("
                SELECT r.id, r.student_id, r.round_id, r.section_id, r.grading_status, COALESCE(r.lecturer_id, t.lecturer_id) AS supervisor_id, t.title, t.type AS raw_topic_type
                FROM registrations r
                JOIN topics t ON t.id = r.topic_id
                WHERE r.id = ? AND r.student_id = ? AND r.status NOT IN ('cancelled', 'rejected')
                FOR UPDATE
            ", [$registrationId, $studentId]);

            if (!$reg) {
                throw new \RuntimeException('Không tìm thấy phân công hướng dẫn hợp lệ để đánh giá.');
            }

            $resolvedWorkType = $this->resolveCanonicalWorkType($reg['raw_topic_type'] ?? null, $reg['section_id'] ?? null, $workType);

            $payload = [
                'entity'                => 'SupervisorFeedback',
                'feedback_uid'          => 'SF-' . $registrationId . '-' . time(),
                'registration_id'       => $registrationId,
                'round_id'              => (int)($reg['round_id'] ?? 1),
                'student_id'            => $studentId,
                'evaluated_subject_id'  => (int)($reg['supervisor_id'] ?? 0),
                'evaluated_role'        => SupervisionSupportPolicy::EVALUATED_ROLES[$resolvedWorkType] ?? 'Giảng viên hướng dẫn',
                'work_type'             => $resolvedWorkType,
                'work_type_label'       => SupervisionSupportPolicy::WORK_TYPES[$resolvedWorkType] ?? $resolvedWorkType,
                'ratings'               => $normalizedRatings,
                'average_rating'        => $selectedCount > 0 ? round($sum / $selectedCount, 2) : null,
                'comment'               => trim($comment),
                'confidential_identity' => $confidentialIdentity,
                'grading_status_at_sub' => (string)($reg['grading_status'] ?? 'pending'),
                'created_at'            => date('Y-m-d H:i:s'),
            ];

            return $this->appendRecord(
                $registrationId,
                $studentId,
                SupervisionSupportPolicy::KIND_FEEDBACK,
                'student',
                $payload
            );
        });
    }

    public function createSupportCase(
        int $studentId,
        int $registrationId,
        string $workType,
        string $issueCategory,
        string $urgentBypassReason,
        string $description,
        string $evidenceSummary,
        string $affectedMilestone,
        bool $confidentialIdentity = true,
        ?int $linkedContactRequestId = null
    ): int {
        if ($registrationId <= 0 || $studentId <= 0) {
            throw new \RuntimeException('Không tìm thấy hồ sơ đề tài hợp lệ.');
        }
        if (trim($description) === '') {
            throw new \InvalidArgumentException('Vui lòng mô tả cụ thể sự việc hoặc khó khăn cần Khoa hỗ trợ.');
        }

        $result = $this->inTx(function () use (
            $studentId,
            $registrationId,
            $workType,
            $issueCategory,
            $urgentBypassReason,
            $description,
            $evidenceSummary,
            $affectedMilestone,
            $confidentialIdentity,
            $linkedContactRequestId
        ): array {
            $reg = $this->dbFetchOne("
                SELECT r.id, r.student_id, r.round_id, r.section_id, COALESCE(r.lecturer_id, t.lecturer_id) AS supervisor_id, t.title, t.type AS raw_topic_type
                FROM registrations r
                JOIN topics t ON t.id = r.topic_id
                WHERE r.id = ? AND r.student_id = ? AND r.status NOT IN ('cancelled', 'rejected')
                FOR UPDATE
            ", [$registrationId, $studentId]);

            if (!$reg) {
                throw new \RuntimeException('Không tìm thấy hồ sơ đề tài hợp lệ.');
            }

            $crRow = null;
            if ($linkedContactRequestId !== null && $linkedContactRequestId > 0) {
                $crRow = $this->dbFetchOne(
                    "SELECT * FROM academic_assessment_records WHERE id = ? AND kind = ? AND policy_version = ? FOR UPDATE",
                    [$linkedContactRequestId, SupervisionSupportPolicy::KIND_CONTACT_REQUEST, SupervisionSupportPolicy::POLICY_VERSION]
                );
                if (!$crRow) {
                    throw new \RuntimeException('Không tìm thấy yêu cầu liên hệ được liên kết.');
                }
                $crDecoded = json_decode((string)$crRow['content'], true) ?: [];
                if ((int)$crRow['actor_id'] !== $studentId || (int)($crDecoded['student_id'] ?? 0) !== $studentId) {
                    throw new \DomainException('Bạn không có quyền liên kết yêu cầu trao đổi không thuộc về mình.');
                }
            }

            $resolvedWorkType = $this->resolveCanonicalWorkType($reg['raw_topic_type'] ?? null, $reg['section_id'] ?? null, $workType);
            $now = date('Y-m-d H:i:s');
            $supervisorId = (int)($reg['supervisor_id'] ?? 0);
            $priority = ($urgentBypassReason !== 'NONE' && $urgentBypassReason !== '') ? 'HIGH_URGENT' : 'STANDARD';

            $payload = [
                'entity'                  => 'StudentSupportCase',
                'case_uid'                => 'CASE-' . $registrationId . '-' . time(),
                'registration_id'         => $registrationId,
                'round_id'                => (int)($reg['round_id'] ?? 1),
                'student_id'              => $studentId,
                'reported_subject_id'     => $supervisorId,
                'work_type'               => $resolvedWorkType,
                'work_type_label'         => SupervisionSupportPolicy::WORK_TYPES[$resolvedWorkType] ?? $resolvedWorkType,
                'authority_label'         => SupervisionSupportPolicy::RESOLUTION_AUTHORITIES[$resolvedWorkType] ?? 'Ban Chủ nhiệm Khoa',
                'issue_category'          => $issueCategory,
                'issue_label'             => SupervisionSupportPolicy::ISSUE_CATEGORIES[$issueCategory] ?? $issueCategory,
                'urgent_bypass_reason'    => $urgentBypassReason,
                'urgent_bypass_label'     => SupervisionSupportPolicy::URGENT_BYPASS_REASONS[$urgentBypassReason] ?? $urgentBypassReason,
                'priority'                => $priority,
                'description'             => trim($description),
                'confidential_identity'   => $confidentialIdentity,
                'status'                  => 'SUBMITTED',
                'created_at'              => $now,
                'evidences'               => [
                    [
                        'evidence_uid'              => 'EV-' . time(),
                        'linked_contact_request_id' => $linkedContactRequestId,
                        'affected_milestone'        => trim($affectedMilestone),
                        'evidence_summary'          => trim($evidenceSummary),
                        'recorded_at'               => $now,
                    ]
                ],
                'assignment'              => null,
                'lecturer_explanations'   => [],
                'resolutions'             => [],
                'appeals'                 => [],
            ];

            $caseId = $this->appendRecord(
                $registrationId,
                $studentId,
                SupervisionSupportPolicy::KIND_SUPPORT_CASE,
                'student',
                $payload
            );

            if ($crRow !== null && $linkedContactRequestId !== null && $linkedContactRequestId > 0) {
                $crData = json_decode((string)$crRow['content'], true) ?: [];
                $crData['status'] = 'ESCALATED';
                $crData['escalated_case_id'] = $caseId;
                $crJson = self::canonicalJson($crData);
                $this->dbExecute(
                    "UPDATE academic_assessment_records SET content = ?, content_hash = ? WHERE id = ?",
                    [$crJson, hash('sha256', $crJson), $linkedContactRequestId]
                );
            }

            return [
                'case_id'     => $caseId,
                'case_uid'    => $payload['case_uid'],
                'issue_label' => $payload['issue_label'],
            ];
        });

        // Notify Deans & Secretaries after commit
        $managers = $this->dbFetchAll("SELECT id FROM users WHERE role IN ('dean', 'secretary') AND is_active = 1 AND is_deleted = 0 LIMIT 10");
        foreach ($managers as $m) {
            $this->notifyUser(
                (int)$m['id'],
                'Yêu cầu hỗ trợ & bảo vệ quyền lợi học tập mới',
                "Hồ sơ {$result['case_uid']} ({$result['issue_label']}) cần được xem xét và phân công xử lý.",
                'warning',
                '/dean/support-cases.php'
            );
        }

        return $result['case_id'];
    }

    public function assignSupportCaseHandler(
        int $caseRecordId,
        int $assignerUserId,
        int $handlerUserId,
        bool $requestLecturerExplanation = true,
        string $assignmentNote = ''
    ): void {
        $notify = $this->inTx(function () use ($caseRecordId, $assignerUserId, $handlerUserId, $requestLecturerExplanation, $assignmentNote): ?array {
            $row = $this->dbFetchOne(
                "SELECT * FROM academic_assessment_records WHERE id = ? AND kind = ? AND policy_version = ? FOR UPDATE",
                [$caseRecordId, SupervisionSupportPolicy::KIND_SUPPORT_CASE, SupervisionSupportPolicy::POLICY_VERSION]
            );
            if (!$row) {
                throw new \RuntimeException('Không tìm thấy hồ sơ hỗ trợ.');
            }

            $content = json_decode((string)$row['content'], true) ?: [];
            $reportedSubjectId = (int)($content['reported_subject_id'] ?? 0);

            // Enforce strict COI guard
            SupervisionSupportPolicy::assertNoConflictOfInterest($handlerUserId, $reportedSubjectId);

            $handler = $this->dbFetchOne("SELECT id, full_name, role FROM users WHERE id = ?", [$handlerUserId]);
            $now = date('Y-m-d H:i:s');

            $content['assignment'] = [
                'entity'           => 'SupportCaseAssignment',
                'handler_user_id'  => $handlerUserId,
                'handler_name'     => (string)($handler['full_name'] ?? ('Cán bộ #' . $handlerUserId)),
                'handler_role'     => (string)($handler['role'] ?? 'dean'),
                'assigned_by'      => $assignerUserId,
                'assignment_note'  => trim($assignmentNote),
                'assigned_at'      => $now,
                'coi_verified'     => true,
            ];
            $content['status'] = $requestLecturerExplanation ? 'AWAITING_EXPLANATION' : 'UNDER_REVIEW';

            $json = self::canonicalJson($content);
            $this->dbExecute(
                "UPDATE academic_assessment_records SET content = ?, content_hash = ? WHERE id = ?",
                [$json, hash('sha256', $json), $caseRecordId]
            );

            if ($requestLecturerExplanation && $reportedSubjectId > 0) {
                return [
                    'reported_subject_id' => $reportedSubjectId,
                    'case_uid'            => (string)($content['case_uid'] ?? ''),
                ];
            }
            return null;
        });

        if ($notify !== null) {
            $this->notifyUser(
                $notify['reported_subject_id'],
                'Mời cung cấp thông tin phối hợp hướng dẫn',
                "Ban Chủ nhiệm Khoa mời Thầy/Cô cung cấp thông tin giải trình / lịch sử hướng dẫn cho hồ sơ {$notify['case_uid']}.",
                'info',
                '/lecturer/support-requests.php'
            );
        }
    }

    public function submitLecturerExplanation(
        int $caseRecordId,
        int $lecturerId,
        string $explanationText,
        string $channelEvidence = ''
    ): void {
        if (trim($explanationText) === '') {
            throw new \InvalidArgumentException('Nội dung giải trình không được để trống.');
        }

        $this->inTx(function () use ($caseRecordId, $lecturerId, $explanationText, $channelEvidence): void {
            $row = $this->dbFetchOne(
                "SELECT * FROM academic_assessment_records WHERE id = ? AND kind = ? AND policy_version = ? FOR UPDATE",
                [$caseRecordId, SupervisionSupportPolicy::KIND_SUPPORT_CASE, SupervisionSupportPolicy::POLICY_VERSION]
            );
            if (!$row) {
                throw new \RuntimeException('Không tìm thấy hồ sơ hỗ trợ.');
            }

            $content = json_decode((string)$row['content'], true) ?: [];
            if ((int)($content['reported_subject_id'] ?? 0) !== $lecturerId) {
                throw new \RuntimeException('Bạn không phải giảng viên liên quan trong hồ sơ này.');
            }
            if (($content['status'] ?? '') !== 'AWAITING_EXPLANATION') {
                throw new \DomainException('Hồ sơ không ở trạng thái chờ giảng viên giải trình.');
            }

            $now = date('Y-m-d H:i:s');
            $content['lecturer_explanations'][] = [
                'lecturer_id'      => $lecturerId,
                'explanation_text' => trim($explanationText),
                'channel_evidence' => trim($channelEvidence),
                'submitted_at'     => $now,
            ];
            $content['status'] = 'UNDER_REVIEW';

            $json = self::canonicalJson($content);
            $this->dbExecute(
                "UPDATE academic_assessment_records SET content = ?, content_hash = ? WHERE id = ?",
                [$json, hash('sha256', $json), $caseRecordId]
            );
        });
    }

    public function resolveSupportCase(
        int $caseRecordId,
        int $resolverUserId,
        string $decisionSummary,
        string $actionType,
        string $studentGuidance
    ): void {
        if (trim($decisionSummary) === '') {
            throw new \InvalidArgumentException('Tóm tắt quyết định xử lý không được để trống.');
        }

        $post = $this->inTx(function () use ($caseRecordId, $resolverUserId, $decisionSummary, $actionType, $studentGuidance): array {
            $row = $this->dbFetchOne(
                "SELECT * FROM academic_assessment_records WHERE id = ? AND kind = ? AND policy_version = ? FOR UPDATE",
                [$caseRecordId, SupervisionSupportPolicy::KIND_SUPPORT_CASE, SupervisionSupportPolicy::POLICY_VERSION]
            );
            if (!$row) {
                throw new \RuntimeException('Không tìm thấy hồ sơ hỗ trợ.');
            }

            $content = json_decode((string)$row['content'], true) ?: [];
            $reportedSubjectId = (int)($content['reported_subject_id'] ?? 0);

            // Enforce strict COI guard: reported lecturer cannot resolve or close their own case
            SupervisionSupportPolicy::assertNoConflictOfInterest($resolverUserId, $reportedSubjectId);

            $resolver = $this->dbFetchOne("SELECT id, full_name, role FROM users WHERE id = ?", [$resolverUserId]);
            $now = date('Y-m-d H:i:s');

            $previousStatus = (string)($content['status'] ?? 'UNDER_REVIEW');
            $content['resolutions'][] = [
                'entity'           => 'SupportCaseResolution',
                'resolver_id'      => $resolverUserId,
                'resolver_name'    => (string)($resolver['full_name'] ?? ('Cán bộ #' . $resolverUserId)),
                'resolver_role'    => (string)($resolver['role'] ?? 'dean'),
                'action_type'      => $actionType,
                'decision_summary' => trim($decisionSummary),
                'student_guidance' => trim($studentGuidance),
                'resolved_at'      => $now,
            ];
            $content['status'] = 'RESOLVED';

            $json = self::canonicalJson($content);
            $this->dbExecute(
                "UPDATE academic_assessment_records SET content = ?, content_hash = ? WHERE id = ?",
                [$json, hash('sha256', $json), $caseRecordId]
            );

            return [
                'previous_status' => $previousStatus,
                'student_id'      => (int)($content['student_id'] ?? 0),
                'case_uid'        => (string)($content['case_uid'] ?? ''),
            ];
        });

        if (class_exists('\AuditService')) {
            \AuditService::log(
                'RESOLVE_SUPPORT_CASE',
                'academic_assessment_records',
                $caseRecordId,
                ['status' => $post['previous_status']],
                ['status' => 'RESOLVED', 'action_type' => $actionType],
                $resolverUserId
            );
        }

        if ($post['student_id'] > 0) {
            $this->notifyUser(
                $post['student_id'],
                'Đã có kết quả xử lý yêu cầu hỗ trợ học tập',
                "Hồ sơ {$post['case_uid']} đã được xem xét và có phương án hỗ trợ từ Khoa.",
                'success',
                '/student/supervision-support.php'
            );
        }
    }

    public function requestCaseAppeal(int $caseRecordId, int $actorId, string $actorRole, string $appealReason): void
    {
        if (trim($appealReason) === '') {
            throw new \InvalidArgumentException('Lý do yêu cầu xem xét lại không được để trống.');
        }

        $this->inTx(function () use ($caseRecordId, $actorId, $actorRole, $appealReason): void {
            $row = $this->dbFetchOne(
                "SELECT * FROM academic_assessment_records WHERE id = ? AND kind = ? AND policy_version = ? FOR UPDATE",
                [$caseRecordId, SupervisionSupportPolicy::KIND_SUPPORT_CASE, SupervisionSupportPolicy::POLICY_VERSION]
            );
            if (!$row) {
                throw new \RuntimeException('Không tìm thấy hồ sơ hỗ trợ.');
            }
            $content = json_decode((string)$row['content'], true) ?: [];

            if ($actorRole === 'student') {
                if ((int)$row['actor_id'] !== $actorId || (int)($content['student_id'] ?? 0) !== $actorId) {
                    throw new \DomainException('Bạn không có quyền gửi yêu cầu xem xét lại cho hồ sơ này.');
                }
            } elseif (!in_array($actorRole, ['dean', 'secretary', 'admin'], true)) {
                throw new \DomainException('Vai trò hiện tại không được phép gửi yêu cầu xem xét lại.');
            }

            if (($content['status'] ?? '') !== 'RESOLVED') {
                throw new \DomainException('Chỉ có thể yêu cầu xem xét lại khi hồ sơ đang ở trạng thái RESOLVED.');
            }

            $content['appeals'][] = [
                'actor_id'      => $actorId,
                'actor_role'    => $actorRole,
                'appeal_reason' => trim($appealReason),
                'requested_at'  => date('Y-m-d H:i:s'),
            ];
            $content['status'] = 'APPEAL_REQUESTED';

            $json = self::canonicalJson($content);
            $this->dbExecute(
                "UPDATE academic_assessment_records SET content = ?, content_hash = ? WHERE id = ?",
                [$json, hash('sha256', $json), $caseRecordId]
            );
        });
    }

    private function enrichContactForView(array $data, array $r): array
    {
        $data['record_id'] = (int)$r['id'];
        $data['topic_title'] = (string)($r['topic_title'] ?? ($data['topic_title'] ?? ''));
        $data['supervisor_name'] = (string)($r['supervisor_name'] ?? ($data['supervisor_name'] ?? ''));
        $data['course_code'] = (string)($r['course_code'] ?? ($data['course_code'] ?? ''));
        $data['section_code'] = (string)($r['section_code'] ?? ($data['section_code'] ?? ''));
        $data['request_code'] = (string)($data['request_uid'] ?? ('REQ-' . $r['id']));
        $data['requested_at'] = (string)($data['created_at'] ?? ($r['submitted_at'] ?? ''));
        $data['response_due_at'] = (string)($data['proposed_response_by'] ?? '');
        $effectiveWorkType = $this->resolveCanonicalWorkType(
            $r['raw_topic_type'] ?? null,
            $r['section_id'] ?? null,
            (string)($data['work_type'] ?? 'GRADUATION_PROJECT')
        );
        $data['work_type'] = $effectiveWorkType;
        $data['work_type_label'] = SupervisionSupportPolicy::WORK_TYPES[$effectiveWorkType] ?? 'Đồ án / Khóa luận tốt nghiệp';
        $legacyTopicLabels = [
            'METHODOLOGY_ARCH' => 'Trao đổi kiến trúc, phương pháp & kỹ thuật',
            'TECHNICAL_ISSUE'  => 'Vướng mắc kỹ thuật & triển khai',
            'CODE_REVIEW'      => 'Xin góp ý mã nguồn & kiểm thử',
        ];
        $legacyChannelLabels = [
            'IN_PERSON' => 'Gặp trực tiếp tại Khoa / Bộ môn',
            'EMAIL'     => 'Email học vụ của Trường',
            'PORTAL'    => 'Cổng Smart-Thesis (Ghi nhận trực tiếp)',
            'ONLINE'    => 'Trao đổi trực tuyến',
        ];
        $topicKey = (string)($data['topic_key'] ?? ($data['topic_label'] ?? ''));
        if (isset(SupervisionSupportPolicy::CONTACT_TOPICS[$topicKey])) {
            $data['topic_label'] = SupervisionSupportPolicy::CONTACT_TOPICS[$topicKey];
        } elseif (isset($legacyTopicLabels[$topicKey])) {
            $data['topic_label'] = $legacyTopicLabels[$topicKey];
        }
        $channelKey = (string)($data['channel_key'] ?? ($data['channel_label'] ?? ''));
        if (isset(SupervisionSupportPolicy::CONTACT_CHANNELS[$channelKey])) {
            $data['channel_label'] = SupervisionSupportPolicy::CONTACT_CHANNELS[$channelKey];
        } elseif (isset($legacyChannelLabels[$channelKey])) {
            $data['channel_label'] = $legacyChannelLabels[$channelKey];
        }
        $rawStatus = (string)($data['status'] ?? 'OPEN');
        if ($rawStatus === 'CONFIRMED_RESOLVED') {
            $data['status'] = 'STUDENT_CONFIRMED';
        } elseif ($rawStatus === 'OPEN') {
            $data['status'] = 'PENDING_RESPONSE';
        }
        $data['is_overdue'] = in_array($rawStatus, ['OPEN', 'PENDING_RESPONSE'], true)
            && !empty($data['response_due_at'])
            && strtotime((string)$data['response_due_at']) < time();
        $responses = $data['responses'] ?? [];
        if (!empty($responses)) {
            $lastResp = end($responses);
            $data['lecturer_reply'] = (string)($lastResp['reply_text'] ?? '');
            $data['responded_at'] = (string)($lastResp['replied_at'] ?? '');
        }
        return $data;
    }

    private function enrichSupportCaseForView(array $data, array $r, string $viewerRole = 'student', int $viewerUserId = 0): array
    {
        $data['record_id'] = (int)$r['id'];
        $data['case_code'] = (string)($data['case_uid'] ?? ('CASE-' . $r['id']));
        $data['topic_title'] = (string)($r['topic_title'] ?? ($data['topic_title'] ?? ''));
        $data['course_code'] = (string)($r['course_code'] ?? ($data['course_code'] ?? ''));
        $data['section_code'] = (string)($r['section_code'] ?? ($data['section_code'] ?? ''));
        $effectiveWorkType = $this->resolveCanonicalWorkType(
            $r['raw_topic_type'] ?? null,
            $r['section_id'] ?? null,
            (string)($data['work_type'] ?? 'GRADUATION_PROJECT')
        );
        $data['work_type'] = $effectiveWorkType;
        $data['work_type_label'] = SupervisionSupportPolicy::WORK_TYPES[$effectiveWorkType] ?? $effectiveWorkType;
        $data['submitted_at'] = (string)($data['created_at'] ?? ($r['submitted_at'] ?? ''));
        $rawStatus = (string)($data['status'] ?? 'SUBMITTED');
        if ($rawStatus === 'APPEAL_REQUESTED') {
            $data['status'] = 'APPEALED';
        }
        $data['status_label'] = SupervisionSupportPolicy::CASE_STATUS_LABELS[$rawStatus]
            ?? SupervisionSupportPolicy::CASE_STATUS_LABELS[$data['status']] ?? $rawStatus;
        $data['urgent_bypass'] = ($data['priority'] ?? '') === 'HIGH_URGENT'
            || (!empty($data['urgent_bypass_reason']) && $data['urgent_bypass_reason'] !== 'NONE');
        $data['urgent_reason_label'] = (string)($data['urgent_bypass_label'] ?? '');
        $data['reported_subject_name'] = (string)($r['supervisor_name'] ?? ($data['reported_subject_name'] ?? ''));

        if (!empty($data['assignment'])) {
            $data['handler_id'] = (int)($data['assignment']['handler_user_id'] ?? 0);
            $data['handler_name'] = (string)($data['assignment']['handler_name'] ?? '');
        }
        if (!empty($data['evidences'])) {
            $firstEv = $data['evidences'][0];
            $data['evidence'] = [
                'summary'   => (string)($firstEv['evidence_summary'] ?? ''),
                'reference' => (string)($firstEv['affected_milestone'] ?? ''),
            ];
        }
        if (!empty($data['lecturer_explanations'])) {
            $lastExp = end($data['lecturer_explanations']);
            $data['lecturer_explanation'] = [
                'explanation'   => (string)($lastExp['explanation_text'] ?? ''),
                'evidence_note' => (string)($lastExp['channel_evidence'] ?? ''),
                'responded_at'  => (string)($lastExp['submitted_at'] ?? ''),
            ];
        }
        if (!empty($data['resolutions'])) {
            $lastRes = end($data['resolutions']);
            $data['resolution'] = [
                'action_taken'     => (string)($lastRes['action_type'] ?? ''),
                'decision_summary' => (string)($lastRes['decision_summary'] ?? ''),
                'resolved_by_name' => (string)($lastRes['resolver_name'] ?? ''),
                'resolved_at'      => (string)($lastRes['resolved_at'] ?? ''),
            ];
        }
        if (!empty($data['appeals'])) {
            $lastApp = end($data['appeals']);
            $data['appeal'] = [
                'appeal_reason' => (string)($lastApp['appeal_reason'] ?? ''),
                'appealed_at'   => (string)($lastApp['requested_at'] ?? ''),
            ];
        }
        $confidential = !empty($data['confidential_identity']);
        if ($viewerRole === 'lecturer') {
            $isAssignedHandler = $viewerUserId > 0 && (int)($data['handler_id'] ?? 0) === $viewerUserId;
            if ($confidential && !$isAssignedHandler) {
                $data['student_display_name'] = 'Sinh viên được bảo mật danh tính';
                $data['student_display'] = $data['student_display_name'];
                $data['topic_title'] = self::MASKED_CONFIDENTIAL_TOPIC;
                $data['course_code'] = '';
                $data['section_code'] = '';
                unset($data['student_name'], $data['student_code']);
            } else {
                $data['student_display_name'] = $confidential
                    ? 'Sinh viên được bảo mật danh tính'
                    : ((string)($r['student_name'] ?? '') . ' (' . (string)($r['student_code'] ?? '') . ')');
                $data['student_display'] = $data['student_display_name'];
            }
        } else {
            $data['student_name'] = (string)($r['student_name'] ?? ($data['student_name'] ?? ''));
            $data['student_code'] = (string)($r['student_code'] ?? ($data['student_code'] ?? ''));
            $data['student_display_name'] = $data['student_name'] . ' (' . $data['student_code'] . ')';
        }
        return $data;
    }

    public function getStudentRecords(int $studentId): array
    {
        $rows = $this->dbFetchAll("
            SELECT a.id, a.registration_id, a.kind, a.content, a.submitted_at,
                   r.section_id, cs.section_code, c.course_code,
                   t.title AS topic_title, t.type AS raw_topic_type, u.full_name AS supervisor_name
            FROM academic_assessment_records a
            JOIN registrations r ON r.id = a.registration_id
            JOIN topics t ON t.id = r.topic_id
            LEFT JOIN course_sections cs ON cs.id = r.section_id
            LEFT JOIN courses c ON c.id = cs.course_id
            LEFT JOIN users u ON u.id = COALESCE(r.lecturer_id, t.lecturer_id)
            WHERE r.student_id = ?
              AND a.policy_version = ?
              AND a.kind IN (?, ?, ?)
            ORDER BY a.id DESC
        ", [
            $studentId,
            SupervisionSupportPolicy::POLICY_VERSION,
            SupervisionSupportPolicy::KIND_CONTACT_REQUEST,
            SupervisionSupportPolicy::KIND_FEEDBACK,
            SupervisionSupportPolicy::KIND_SUPPORT_CASE,
        ]);

        $contactRequests = [];
        $feedbacks = [];
        $supportCases = [];

        foreach ($rows as $r) {
            $data = json_decode((string)$r['content'], true) ?: [];
            if ($r['kind'] === SupervisionSupportPolicy::KIND_CONTACT_REQUEST) {
                $contactRequests[] = $this->enrichContactForView($data, $r);
            } elseif ($r['kind'] === SupervisionSupportPolicy::KIND_FEEDBACK) {
                $data['record_id'] = (int)$r['id'];
                $data['topic_title'] = (string)($r['topic_title'] ?? ($data['topic_title'] ?? ''));
                $data['course_code'] = (string)($r['course_code'] ?? '');
                $data['section_code'] = (string)($r['section_code'] ?? '');
                $effectiveWorkType = $this->resolveCanonicalWorkType(
                    $r['raw_topic_type'] ?? null,
                    $r['section_id'] ?? null,
                    (string)($data['work_type'] ?? 'GRADUATION_PROJECT')
                );
                $data['work_type'] = $effectiveWorkType;
                $data['work_type_label'] = SupervisionSupportPolicy::WORK_TYPES[$effectiveWorkType] ?? $effectiveWorkType;
                $data['submitted_at'] = (string)($data['created_at'] ?? ($r['submitted_at'] ?? ''));
                $feedbacks[] = $data;
            } elseif ($r['kind'] === SupervisionSupportPolicy::KIND_SUPPORT_CASE) {
                $supportCases[] = $this->enrichSupportCaseForView($data, $r, 'student', $studentId);
            }
        }

        return [
            'contact_requests' => $contactRequests,
            'feedbacks'        => $feedbacks,
            'support_cases'    => $supportCases,
        ];
    }

    public function getLecturerRecords(int $lecturerId): array
    {
        $rows = $this->dbFetchAll("
            SELECT a.id, a.registration_id, a.kind, a.content, a.submitted_at,
                   r.section_id, cs.section_code, c.course_code,
                   t.title AS topic_title, t.type AS raw_topic_type,
                   s.full_name AS student_name, s.username AS student_code
            FROM academic_assessment_records a
            JOIN registrations r ON r.id = a.registration_id
            JOIN topics t ON t.id = r.topic_id
            LEFT JOIN course_sections cs ON cs.id = r.section_id
            LEFT JOIN courses c ON c.id = cs.course_id
            JOIN users s ON s.id = r.student_id
            WHERE COALESCE(r.lecturer_id, t.lecturer_id) = ?
              AND r.status NOT IN ('cancelled', 'rejected')
              AND a.policy_version = ?
              AND a.kind IN (?, ?)
            ORDER BY a.id DESC
        ", [
            $lecturerId,
            SupervisionSupportPolicy::POLICY_VERSION,
            SupervisionSupportPolicy::KIND_CONTACT_REQUEST,
            SupervisionSupportPolicy::KIND_SUPPORT_CASE,
        ]);

        $contactRequests = [];
        $supportCases = [];

        foreach ($rows as $r) {
            $data = json_decode((string)$r['content'], true) ?: [];
            if ($r['kind'] === SupervisionSupportPolicy::KIND_CONTACT_REQUEST) {
                $enriched = $this->enrichContactForView($data, $r);
                $enriched['student_name'] = (string)$r['student_name'];
                $enriched['student_code'] = (string)$r['student_code'];
                $contactRequests[] = $enriched;
            } elseif ($r['kind'] === SupervisionSupportPolicy::KIND_SUPPORT_CASE) {
                $supportCases[] = $this->enrichSupportCaseForView($data, $r, 'lecturer', $lecturerId);
            }
        }

        return [
            'contact_requests' => $contactRequests,
            'support_cases'    => $supportCases,
        ];
    }

    public function getManagementDashboardData(?int $roundId = null): array
    {
        $params = [
            SupervisionSupportPolicy::POLICY_VERSION,
            SupervisionSupportPolicy::KIND_CONTACT_REQUEST,
            SupervisionSupportPolicy::KIND_FEEDBACK,
            SupervisionSupportPolicy::KIND_SUPPORT_CASE,
        ];
        $roundFilter = '';
        if ($roundId !== null && $roundId > 0) {
            $roundFilter = ' AND r.round_id = ?';
            $params[] = $roundId;
        }

        $rows = $this->dbFetchAll("
            SELECT a.id, a.registration_id, a.kind, a.content, a.submitted_at,
                   r.round_id, r.section_id, r.grading_status,
                   cs.section_code, c.course_code,
                   t.title AS topic_title, t.type AS raw_topic_type,
                   s.full_name AS student_name, s.username AS student_code,
                   l.id AS supervisor_id, l.full_name AS supervisor_name
            FROM academic_assessment_records a
            JOIN registrations r ON r.id = a.registration_id
            JOIN topics t ON t.id = r.topic_id
            LEFT JOIN course_sections cs ON cs.id = r.section_id
            LEFT JOIN courses c ON c.id = cs.course_id
            JOIN users s ON s.id = r.student_id
            LEFT JOIN users l ON l.id = COALESCE(r.lecturer_id, t.lecturer_id)
            WHERE a.policy_version = ?
              AND a.kind IN (?, ?, ?)
              $roundFilter
            ORDER BY a.id DESC
        ", $params);

        $contactRequests = [];
        $feedbacks = [];
        $supportCases = [];

        $overdueContacts = 0;
        $respondedContacts = 0;
        $totalResponseHours = 0.0;
        $responseSamples = 0;
        $openCases = 0;
        $urgentCases = 0;
        $resolvedCases = 0;

        foreach ($rows as $r) {
            $data = json_decode((string)$r['content'], true) ?: [];
            if ($r['kind'] === SupervisionSupportPolicy::KIND_CONTACT_REQUEST) {
                $enriched = $this->enrichContactForView($data, $r);
                $enriched['student_name'] = (string)($r['student_name'] ?? '');
                $enriched['student_code'] = (string)($r['student_code'] ?? '');
                if (!empty($enriched['is_overdue'])) {
                    $overdueContacts++;
                }
                if (!empty($data['first_responded_at']) && !empty($data['created_at'])) {
                    $respondedContacts++;
                    $diff = max(0, strtotime((string)$data['first_responded_at']) - strtotime((string)$data['created_at']));
                    $totalResponseHours += ($diff / 3600.0);
                    $responseSamples++;
                } elseif (in_array($data['status'] ?? '', ['RESPONDED', 'CONFIRMED_RESOLVED', 'STUDENT_CONFIRMED'], true)) {
                    $respondedContacts++;
                }
                $contactRequests[] = $enriched;
            } elseif ($r['kind'] === SupervisionSupportPolicy::KIND_FEEDBACK) {
                $data['record_id'] = (int)$r['id'];
                $feedbacks[] = $data;
            } elseif ($r['kind'] === SupervisionSupportPolicy::KIND_SUPPORT_CASE) {
                $enriched = $this->enrichSupportCaseForView($data, $r, 'dean', 0);
                if (in_array($data['status'] ?? '', ['RESOLVED', 'CLOSED'], true)) {
                    $resolvedCases++;
                } else {
                    $openCases++;
                }
                if (!empty($enriched['urgent_bypass'])) {
                    $urgentCases++;
                }
                $supportCases[] = $enriched;
            }
        }

        $totalContacts = count($contactRequests);
        $totalCases = count($supportCases);

        return [
            'contact_requests' => $contactRequests,
            'feedbacks'        => $feedbacks,
            'support_cases'    => $supportCases,
            'metrics'          => [
                'total_contact_requests'     => $totalContacts,
                'overdue_contact_requests'   => $overdueContacts,
                'responded_contact_rate'     => $totalContacts > 0 ? round(($respondedContacts / $totalContacts) * 100, 1) : null,
                'avg_response_hours'         => $responseSamples > 0 ? round($totalResponseHours / $responseSamples, 1) : null,
                'total_support_cases'        => $totalCases,
                'open_support_cases'         => $openCases,
                'active_support_cases'       => $openCases,
                'urgent_support_cases'       => $urgentCases,
                'resolved_support_cases'     => $resolvedCases,
                'total_feedbacks'            => count($feedbacks),
                'total_feedback_submissions' => count($feedbacks),
            ],
        ];
    }

    /**
     * Canonicalizes nested associative arrays deterministically before hashing content_hash.
     */
    public static function canonicalJson(array $value): string
    {
        return json_encode(
            self::canonical($value),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR
        );
    }

    private static function canonical(array $value): array
    {
        if (!array_is_list($value)) {
            ksort($value);
        }
        foreach ($value as &$item) {
            if (is_array($item)) {
                $item = self::canonical($item);
            }
        }
        return $value;
    }

    public static function verifyContentHash(array $row): bool
    {
        $decoded = json_decode((string)($row['content'] ?? ''), true);
        if (!is_array($decoded) || empty($row['content_hash'])) {
            return false;
        }
        return hash_equals((string)$row['content_hash'], hash('sha256', self::canonicalJson($decoded)));
    }
}
