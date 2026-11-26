<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
execute("INSERT INTO system_settings (setting_key, setting_value) VALUES 
    ('registration_deadline', '2026-05-30'), 
    ('deadline_thesis', '2026-08-15') 
    ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
echo "Seed settings done.\n";
