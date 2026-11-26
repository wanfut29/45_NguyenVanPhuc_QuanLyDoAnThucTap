<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS `internship_checkins` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `registration_id` int(11) NOT NULL,
        `enterprise_id` int(11) DEFAULT NULL,
        `checkin_time` datetime DEFAULT CURRENT_TIMESTAMP,
        `ip_address` varchar(45) DEFAULT NULL,
        `latitude` decimal(10,8) DEFAULT NULL,
        `longitude` decimal(11,8) DEFAULT NULL,
        `user_agent` varchar(255) DEFAULT NULL,
        `status` enum('valid','suspicious') DEFAULT 'valid',
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `registration_id` (`registration_id`),
        KEY `enterprise_id` (`enterprise_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

    $conn->exec($sql);
    echo "✅ Tạo bảng internship_checkins thành công!\n";
} catch (PDOException $e) {
    echo "❌ Lỗi: " . $e->getMessage() . "\n";
}
