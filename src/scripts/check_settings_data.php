<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
echo "--- DATA: system_settings ---\n";
print_r(fetchAll("SELECT * FROM system_settings"));
