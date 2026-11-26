<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Academic\Infrastructure;

use SmartThesis\Modules\Academic\Domain\AcademicSettings;
use SmartThesis\Modules\Academic\Domain\AcademicSettingsRepositoryInterface;
use SmartThesis\Shared\Infrastructure\Database\DatabaseConnection;

/**
 * SqlAcademicSettingsRepository — Triển khai lưu trữ và truy xuất các tham số học vụ từ bảng `system_settings`.
 *
 * Chỉ lọc và lưu trữ các khóa thuộc nghiệp vụ Academic, hoàn toàn không can thiệp
 * vào các cấu hình của module khác (như API key, AI provider, bảo mật hệ thống).
 */
class SqlAcademicSettingsRepository implements AcademicSettingsRepositoryInterface
{
    private DatabaseConnection $db;

    public function __construct(?DatabaseConnection $db = null)
    {
        $this->db = $db ?? DatabaseConnection::getInstance();
    }

    public function getSettings(): AcademicSettings
    {
        $keys = [
            'thesis_min_gpa',
            'thesis_min_credits',
            'max_thesis_per_lecturer',
            'max_intern_per_lecturer',
            'registration_deadline',
            'deadline_thesis',
            'deadline_internship',
            'deadline_proposal',
            'deadline_final_code',
            'auto_assignment_executed',
        ];

        $inClause = "'" . implode("', '", $keys) . "'";
        $sql = "SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ({$inClause})";
        $rows = $this->db->fetchAll($sql);

        $data = [];
        foreach ($rows as $row) {
            $data[$row['setting_key']] = $row['setting_value'];
        }

        return new AcademicSettings(
            isset($data['thesis_min_gpa']) ? (float)$data['thesis_min_gpa'] : 2.0,
            isset($data['thesis_min_credits']) ? (int)$data['thesis_min_credits'] : 100,
            isset($data['max_thesis_per_lecturer']) ? (int)$data['max_thesis_per_lecturer'] : 5,
            isset($data['max_intern_per_lecturer']) ? (int)$data['max_intern_per_lecturer'] : 10,
            $data['registration_deadline'] ?? null,
            $data['deadline_thesis'] ?? null,
            $data['deadline_internship'] ?? null,
            $data['deadline_proposal'] ?? null,
            $data['deadline_final_code'] ?? null,
            isset($data['auto_assignment_executed']) && $data['auto_assignment_executed'] === '1'
        );
    }

    public function getSetting(string $key, ?string $default = null): ?string
    {
        $sql = "SELECT setting_value FROM system_settings WHERE setting_key = ?";
        $row = $this->db->fetchOne($sql, [$key]);
        if (!$row || $row['setting_value'] === null) {
            return $default;
        }

        return (string)$row['setting_value'];
    }

    public function setSetting(string $key, string $value): bool
    {
        $sql = "INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = ?";
        return $this->db->execute($sql, [$key, $value, $value]) >= 0;
    }

    public function setMultipleSettings(array $settings): bool
    {
        foreach ($settings as $key => $val) {
            $this->setSetting((string)$key, (string)$val);
        }
        return true;
    }
}
