<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Submission\Application;

use SmartThesis\Modules\Submission\Domain\OutlineCheckStateRepositoryInterface;
use SmartThesis\Modules\Submission\Domain\RegistrationGatewayInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionRepositoryInterface;
use SmartThesis\Modules\Submission\Domain\SubmissionTransactionInterface;
use SmartThesis\Shared\Domain\Result;

/**
 * ClearOutlineIntegrity — Explicit faculty/admin human integrity attestation
 * for uploaded outlines remaining in 'pending' state when external AI scan is unavailable.
 *
 * Preserves non-fabrication invariants: plagiarism_score remains NULL and the
 * envelope is cryptographically bound to outline_content_hash (SHA-256).
 */
final class ClearOutlineIntegrity
{
    public function __construct(
        private SubmissionRepositoryInterface $submissionRepo,
        private SubmissionTransactionInterface $db,
        private readonly RegistrationGatewayInterface $registrationGateway
    ) {}

    public function execute(
        int $registrationId,
        int $actorId,
        string $note = '',
        bool $isAdminOrDean = false
    ): Result {
        if ($registrationId <= 0 || $actorId <= 0) {
            return Result::failure('Tham số ID không hợp lệ.');
        }
        if (!$this->submissionRepo instanceof OutlineCheckStateRepositoryInterface) {
            return Result::failure('Kho lưu trữ không hỗ trợ xác nhận liêm chính.');
        }

        $registration = $this->registrationGateway->getRegistrationById($registrationId);
        if (!$registration || !$registration->isApproved()) {
            return Result::failure('Không tìm thấy hồ sơ đăng ký hợp lệ ở trạng thái được duyệt.');
        }

        $isSupervisor = ($registration->getLecturerId() === $actorId);
        if (!$isSupervisor && !$isAdminOrDean) {
            return Result::failure('Bạn không có quyền xác nhận liêm chính cho hồ sơ này.');
        }

        $trimmedNote = trim($note);
        $started = false;

        try {
            $this->db->beginTransaction();
            $started = true;
            $this->db->lockRegistration($registrationId);

            $freshReg = $this->registrationGateway->getRegistrationById($registrationId);
            if (!$freshReg || !$freshReg->isApproved() || (!$isAdminOrDean && $freshReg->getLecturerId() !== $actorId)) {
                $this->db->rollBack();
                return Result::failure('Trạng thái đăng ký hoặc quyền xử lý đã thay đổi.');
            }

            $state = $this->submissionRepo->getOutlineIntegrityState($registrationId);
            if (!$state || ($state['outline_status'] ?? 'none') === 'none') {
                $this->db->rollBack();
                return Result::failure('Sinh viên chưa nộp tệp đề cương.');
            }
            if (($state['outline_status'] ?? '') === 'approved') {
                $this->db->rollBack();
                return Result::failure('Đề cương đã được phê duyệt trước đó.');
            }

            $hash = (string)($state['outline_content_hash'] ?? '');
            if (preg_match('/^[a-f0-9]{64}$/D', $hash) !== 1) {
                $this->db->rollBack();
                return Result::failure('Đề cương thiếu mã băm SHA-256 hợp lệ; yêu cầu nộp lại tệp PDF/DOCX.');
            }

            $plagStatus = (string)($state['plagiarism_status'] ?? 'pending');
            if ($plagStatus === 'failed') {
                if (!$isAdminOrDean) {
                    $this->db->rollBack();
                    return Result::failure(
                        'Đề cương bị gắn cờ trùng lặp cục bộ; cần Trưởng khoa hoặc Quản trị viên xác minh và ghi lý do.',
                        'DUPLICATE_REQUIRES_DEAN_OVERRIDE'
                    );
                }
                if ($trimmedNote === '') {
                    $this->db->rollBack();
                    return Result::failure(
                        'Bắt buộc nhập lý do xác minh khi mở khóa đề cương có cảnh báo trùng lặp.',
                        'NOTE_REQUIRED'
                    );
                }
            }

            $prevEnvelope = json_decode((string)($state['plagiarism_report'] ?? ''), true);
            $receipt = (is_array($prevEnvelope) && isset($prevEnvelope['receipt']) && is_array($prevEnvelope['receipt']))
                ? $prevEnvelope['receipt']
                : null;

            $message = 'Đã xác nhận liêm chính thủ công bởi Cán bộ/GVHD (không sử dụng điểm quét AI tự động).';
            if ($trimmedNote !== '') {
                $message .= ' Ghi chú: ' . $trimmedNote;
            }

            $payload = [
                'format'           => 'MANUAL_FACULTY_INTEGRITY_CLEARED',
                'cleared_by'       => $actorId,
                'cleared_role'     => $isAdminOrDean ? 'dean_or_admin' : 'supervisor',
                'cleared_at'       => date('c'),
                'content_hash'     => $hash,
                'note'             => $trimmedNote,
                'message'          => $message,
                'previous_receipt' => $receipt,
            ];

            $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $this->submissionRepo->markManualIntegrityCleared($registrationId, $json);
            $this->db->commit();
            $started = false;
        } catch (\Throwable $e) {
            if ($started) {
                $this->db->rollBack();
            }
            return Result::failure('Lỗi xác nhận liêm chính đề cương: ' . $e->getMessage());
        }

        if (class_exists('\AuditService')) {
            \AuditService::log('MANUAL_FACULTY_INTEGRITY_CLEARED', 'registrations', $registrationId, [
                'outline_status' => $state['outline_status'] ?? 'pending',
                'plagiarism_status' => $state['plagiarism_status'] ?? 'pending',
            ], [
                'outline_status'    => 'submitted',
                'plagiarism_status' => 'passed',
                'plagiarism_score'  => null,
                'actor_id'          => $actorId,
                'content_hash'      => $hash,
            ]);
        }

        if (class_exists('\NotificationService')) {
            \NotificationService::send(
                $registration->getStudentId(),
                'info',
                'Đề cương đã qua bước xác nhận liêm chính',
                'Giảng viên/Khoa đã xác nhận tính hợp lệ liêm chính cho đề cương của bạn và chuyển sang bước xét duyệt.',
                'student/my-registration.php'
            );
        }

        return Result::success([
            'registration_id'   => $registrationId,
            'outline_status'    => 'submitted',
            'plagiarism_status' => 'passed',
            'plagiarism_score'  => null,
            'message'           => 'Đã xác nhận liêm chính thủ công; đề cương sẵn sàng để phê duyệt.',
        ]);
    }
}
