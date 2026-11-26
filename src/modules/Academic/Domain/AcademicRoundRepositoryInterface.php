<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

use DateTimeImmutable;

/**
 * AcademicRoundRepositoryInterface — Cổng lưu trữ và truy vấn các Đợt đăng ký làm đồ án/khóa luận.
 */
interface AcademicRoundRepositoryInterface
{
    /**
     * Lấy đợt đăng ký đang mở ('open') gần nhất.
     */
    public function findCurrentOpen(): ?AcademicRound;

    /**
     * Tìm đợt đăng ký theo ID.
     */
    public function findById(int $id): ?AcademicRound;

    /**
     * Lấy danh sách toàn bộ các đợt đăng ký (mới nhất xếp trước).
     *
     * @return AcademicRound[]
     */
    public function findAll(): array;

    /**
     * Lưu (tạo mới hoặc cập nhật) đợt đăng ký.
     * Trả về ID của bản ghi.
     */
    public function save(AcademicRound $round): int;

    /**
     * Đóng đợt đăng ký (chuyển status thành 'closed').
     */
    public function close(int $id): bool;

    /**
     * Mở đợt đăng ký (chuyển status thành 'open').
     */
    public function open(int $id): bool;

    /**
     * Cập nhật thời hạn kết thúc (end_date) của đợt đang mở gần nhất.
     */
    public function updateCurrentRoundEndDate(string $endDate): bool;

    /**
     * Xóa vật lý đợt đăng ký khi chưa phát sinh dữ liệu học thuật.
     */
    public function delete(int $id): bool;

    /** Count registrations created inside a round before allowing physical deletion. */
    public function countRegistrationsBetween(DateTimeImmutable $start, DateTimeImmutable $end): int;
}
