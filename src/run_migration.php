<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not Found');
}

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/config/db.php';

try {
    $schemaFile = dirname(__DIR__) . '/database/schema.sql';
    if (!file_exists($schemaFile)) {
        // Fallback to local dump if database/schema.sql not found
        $schemaFile = __DIR__ . '/database/dumps/dashboard_5state_migration.sql';
    }

    if (!file_exists($schemaFile)) {
        die("Không tìm thấy file migration: {$schemaFile}");
    }

    $sql = file_get_contents($schemaFile);
    global $conn;
    $conn->exec($sql);

    echo "<div style='font-family: sans-serif; padding: 20px; background: #e8f5e9; border: 1px solid #4caf50; border-radius: 8px;'>";
    echo "<h3 style='color: #2e7d32;'>✅ Migration Hoàn tất! Cơ sở dữ liệu Smart-Thesis đã được cập nhật.</h3>";
    echo "<p><a href='login.php' style='color: #1976d2; font-weight: bold;'>Quay lại trang Đăng nhập</a> | <a href='student/dashboard.php' style='color: #1976d2;'>Vào Dashboard Sinh viên</a></p>";
    echo "</div>";
} catch (Exception $e) {
    echo "<div style='font-family: sans-serif; padding: 20px; background: #ffebee; border: 1px solid #f44336; border-radius: 8px;'>";
    echo "<h3 style='color: #c62828;'>❌ Lỗi khi chạy migration:</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
