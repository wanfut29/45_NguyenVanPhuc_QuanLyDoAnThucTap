<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Domain;

/**
 * AcademicSettingsRepositoryInterface — Cổng lưu trữ và truy xuất các tham số cấu hình học vụ.
 */
interface AcademicSettingsRepositoryInterface
{
    /**
     * Đọc toàn bộ các thiết lập học vụ thành đối tượng AcademicSettings.
     */
    public function getSettings(): AcademicSettings;

    /**
     * Lấy giá trị của một khóa cài đặt cụ thể.
     */
    public function getSetting(string $key, ?string $default = null): ?string;

    /**
     * Lưu hoặc cập nhật một khóa cấu hình học vụ vào kho lưu trữ (system_settings).
     */
    public function setSetting(string $key, string $value): bool;

    /**
     * Lưu hàng loạt cấu hình học vụ.
     *
     * @param array<string, string> $settings
     */
    public function setMultipleSettings(array $settings): bool;
}
