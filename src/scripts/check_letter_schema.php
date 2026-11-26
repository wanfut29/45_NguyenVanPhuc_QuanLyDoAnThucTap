<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
echo "--- TABLE: introduction_letters ---\n";
print_r(fetchAll("DESC introduction_letters"));
