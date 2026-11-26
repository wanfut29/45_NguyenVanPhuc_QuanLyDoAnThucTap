<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

/**
 * RegistrationRepositoryInterface — Cổng giao tiếp kho lưu trữ cho thực thể Registration.
 *
 * Tuân thủ quy tắc Soft Cancellation: Tuyệt đối không khai báo phương thức delete/hardDelete.
 */
interface RegistrationRepositoryInterface
{
    /**
     * Tìm bản ghi đăng ký theo ID.
     */
    public function findById(int $id): ?Registration;

    /**
     * Lấy toàn bộ lịch sử đăng ký của sinh viên (mới nhất trước).
     *
     * @return Registration[]
     */
    public function findByStudentId(int $studentId): array;

    /**
     * Tìm bản ghi đề tài active (chờ duyệt hoặc đã duyệt) của sinh viên.
     */
    public function findActiveByStudentId(int $studentId, ?int $sectionId = null, bool $capstoneOnly = false): ?Registration;

    /**
     * Tìm bản ghi đề tài active của sinh viên với cơ chế Row Lock FOR UPDATE (chống race condition).
     */
    public function findActiveByStudentIdForUpdate(int $studentId, ?int $sectionId = null, bool $capstoneOnly = false): ?Registration;

    /**
     * Tìm tất cả các đăng ký active (capstone + đồ án học phần) của sinh viên.
     *
     * @return Registration[]
     */
    public function findAllActiveByStudentId(int $studentId): array;

    /**
     * Danh sách các đăng ký đã hoàn tất có thể dùng làm đề tài tiền thân (lineage).
     *
     * @return array<int, array<string, mixed>>
     */
    public function findCompletedLineageCandidates(int $studentId): array;

    /**
     * Lấy toàn bộ bản đăng ký gắn với một nhóm đồ án.
     *
     * @return Registration[]
     */
    public function findGroupMemberRegistrations(int $groupId): array;

    /**
     * Truy vết chuỗi kế thừa liên học kỳ (lineage) của một đăng ký.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLineageChain(int $registrationId): array;

    /**
     * Tìm danh sách các đơn đăng ký pending của sinh viên.
     *
     * @return Registration[]
     */
    public function findPendingByStudentId(int $studentId): array;

    /**
     * Tìm danh sách các đơn đăng ký pending trên một đề tài.
     *
     * @return Registration[]
     */
    public function findPendingByTopicId(int $topicId): array;

    /**
     * Tìm danh sách các đơn đăng ký pending gửi tới giảng viên.
     *
     * @return Registration[]
     */
    public function findPendingByLecturerId(int $lecturerId): array;

    /**
     * Lấy toàn bộ danh sách các đơn đăng ký pending trong hệ thống (cho Gale-Shapley).
     *
     * @return Registration[]
     */
    public function findAllPending(): array;

    /**
     * Đếm số lượng sinh viên đã được duyệt chính thức (approved) trên một đề tài.
     */
    public function countOccupiedSlotsByTopicId(int $topicId): int;

    /**
     * Đếm số lượng sinh viên đã được duyệt chính thức (approved) trên một đề tài với Row Lock FOR UPDATE.
     */
    public function countOccupiedSlotsByTopicIdForUpdate(int $topicId, bool $includePending = false): int;

    /**
     * Đếm số lượng sinh viên active (pending + approved) của giảng viên (cho kiểm tra quota).
     */
    public function countActiveStudentsByLecturerId(int $lecturerId): int;

    /**
     * Đếm số lượng sinh viên đã được duyệt chính thức (approved) của giảng viên (tuỳ chọn lọc theo phân hệ track).
     */
    public function countApprovedStudentsByLecturerId(int $lecturerId, ?string $track = null): int;

    /**
     * Đếm số lượng sinh viên đã được duyệt chính thức (approved) của giảng viên với Row Lock FOR UPDATE (tuỳ chọn lọc theo phân hệ track).
     */
    public function countApprovedStudentsByLecturerIdForUpdate(int $lecturerId, ?string $track = null, bool $includePending = false): int;

    /**
     * Lưu (tạo mới hoặc cập nhật) thực thể Registration.
     *
     * @return int ID của bản ghi
     */
    public function save(Registration $registration): int;

    /**
     * Triệt tiêu nguyện vọng: Tự động chuyển toàn bộ các đơn pending khác của sinh viên sang rejected.
     * Khi $scopeBySection = true: chỉ triệt tiêu trong cùng section_id (hoặc section_id IS NULL cho capstone).
     *
     * @return int Số lượng bản ghi bị từ chối
     */
    public function rejectOtherPendingRegistrations(
        int $studentId,
        int $excludeRegistrationId,
        string $reason,
        ?int $sectionId = null,
        bool $scopeBySection = false
    ): int;

    /**
     * Mở khóa nhóm đồ án học phần về trạng thái forming (topic_id = NULL) nếu nhóm chưa bị giải tán.
     */
    public function releaseProjectGroupIfNotDissolved(int $groupId): void;

    /**
     * Kiểm tra trạng thái điểm đã khóa chính thức (grading_status === 'finalized') hay chưa.
     */
    public function isGradingFinalized(int $id): bool;

    /**
     * Đóng/thu hồi các bản ghi liên quan (đổi/chuyển/hủy đề tài, bảo vệ, thực tập DN, đơn ứng tuyển, giấy giới thiệu) khi hủy hoặc chấm dứt hướng dẫn.
     */
    public function cancelDownstreamArtifacts(int $id, string $reason, ?int $excludeCancelRequestId = null): void;
}
