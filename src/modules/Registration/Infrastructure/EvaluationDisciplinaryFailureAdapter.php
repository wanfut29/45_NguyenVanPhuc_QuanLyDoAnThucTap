<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Infrastructure;

use SmartThesis\Modules\Evaluation\Domain\GradeRecord;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlAcademicAssessmentRepository;
use SmartThesis\Modules\Evaluation\Infrastructure\SqlGradeRepository;
use SmartThesis\Modules\Registration\Domain\DisciplinaryFailureGatewayInterface;
use SmartThesis\Shared\Domain\Result;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

final class EvaluationDisciplinaryFailureAdapter implements DisciplinaryFailureGatewayInterface
{
    public function apply(int $registrationId, int $actorId, string $reason): Result
    {
        if ($registrationId <= 0 || $actorId <= 0) {
            return Result::failure('Dữ liệu yêu cầu đình chỉ kỷ luật không hợp lệ.');
        }

        $db = DatabaseConnection::getInstance();
        $startedTx = false;
        if (!$db->inTransaction()) {
            if (!$db->beginTransaction()) {
                return Result::failure('Không thể khởi tạo giao dịch ghi nhận điểm kỷ luật.');
            }
            $startedTx = true;
        }

        try {
            $reg = $db->fetchOne(
                "SELECT r.id, r.student_id, r.lecturer_id, r.section_id, r.status, r.grading_status, r.penalty_level, t.type AS topic_type
                 FROM registrations r
                 JOIN topics t ON t.id = r.topic_id
                 WHERE r.id = ?
                 LIMIT 1 FOR UPDATE",
                [$registrationId]
            );
            if (!$reg) {
                if ($startedTx && $db->inTransaction()) {
                    $db->rollBack();
                }
                return Result::failure('Không tìm thấy hồ sơ đăng ký thực tập.');
            }
            if ((string)$reg['topic_type'] !== 'internship' || $reg['section_id'] !== null) {
                if ($startedTx && $db->inTransaction()) {
                    $db->rollBack();
                }
                return Result::failure('Chỉ áp dụng kỷ luật đình chỉ cho đăng ký thực tập chính khóa.');
            }
            if (!in_array((string)$reg['status'], ['approved', 'in_progress'], true)) {
                if ($startedTx && $db->inTransaction()) {
                    $db->rollBack();
                }
                return Result::failure('Hồ sơ thực tập không ở trạng thái có thể đình chỉ.');
            }
            if ((string)$reg['grading_status'] === 'finalized') {
                if ($startedTx && $db->inTransaction()) {
                    $db->rollBack();
                }
                return Result::failure('Bảng điểm đã được chốt sổ (finalized), không thể ghi đè điểm kỷ luật.');
            }

            $actor = $db->fetchOne(
                "SELECT role FROM users WHERE id = ? AND is_active = 1 AND account_status = 'active' AND deleted_at IS NULL AND is_deleted = 0 LIMIT 1 FOR UPDATE",
                [$actorId]
            );
            $actorRole = $actor ? (string)$actor['role'] : '';
            $isAuthorized = in_array($actorRole, ['admin', 'dean', 'secretary'], true)
                || ($actorRole === 'lecturer' && (int)$reg['lecturer_id'] === $actorId);
            if (!$isAuthorized) {
                if ($startedTx && $db->inTransaction()) {
                    $db->rollBack();
                }
                return Result::failure('Người thực hiện không có thẩm quyền ghi nhận kỷ luật thực tập.');
            }

            $assessmentRepo = new SqlAcademicAssessmentRepository($db);
            if ($assessmentRepo->hasActiveCredential($registrationId)) {
                if ($startedTx && $db->inTransaction()) {
                    $db->rollBack();
                }
                return Result::failure('Hồ sơ đã có chứng chỉ số (ISSUED/ACTIVE); không thể áp dụng kỷ luật khi chưa thu hồi.');
            }

            $cleanReason = trim($reason) !== '' ? trim($reason) : 'Đình chỉ thực tập do vi phạm quy chế.';
            $assessmentRepo->append(
                $registrationId,
                $actorId,
                'DISCIPLINE',
                null,
                [
                    'outcome' => 'failure',
                    'penalty_level' => (int)($reg['penalty_level'] ?? 0),
                    'decision_reference' => 'INTERNSHIP_SUSPENSION',
                    'remark' => $cleanReason,
                ],
                $actorId
            );

            $gradeRepo = new SqlGradeRepository($db);
            $grade = $gradeRepo->findByRegistrationIdForUpdate($registrationId);
            if (!$grade) {
                $grade = new GradeRecord(null, $registrationId, 'internship');
            }
            $grade->setDisciplinaryFailure($cleanReason);
            $grade->finalize();
            $gradeRepo->save($grade);

            if ($startedTx && $db->inTransaction() && !$db->commit()) {
                throw new \RuntimeException('Không thể xác nhận giao dịch điểm kỷ luật.');
            }

            return Result::success([
                'registration_id' => $registrationId,
                'message' => 'Đã ghi nhận điểm kỷ luật 0.0 thành công.',
            ]);
        } catch (\Throwable $e) {
            if ($startedTx && $db->inTransaction()) {
                $db->rollBack();
            }
            return Result::failure('Không thể ghi nhận kỷ luật thực tập: ' . $e->getMessage());
        }
    }
}
