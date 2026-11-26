<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
echo "--- TABLE: topics ---\n";
print_r(fetchAll("DESC topics"));
echo "\n--- TABLE: registrations ---\n";
print_r(fetchAll("DESC registrations"));
echo "\n--- TABLE: system_settings ---\n";
print_r(fetchAll("DESC system_settings"));
echo "\n--- TABLE: registration_rounds ---\n";
print_r(fetchAll("DESC registration_rounds"));
