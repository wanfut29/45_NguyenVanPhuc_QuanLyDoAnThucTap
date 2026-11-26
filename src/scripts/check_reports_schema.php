<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
echo "--- TABLE: weekly_reports ---\n";
print_r(fetchAll("DESC weekly_reports"));
echo "\n--- TABLE: enterprise_weekly_reports ---\n";
print_r(fetchAll("DESC enterprise_weekly_reports"));
