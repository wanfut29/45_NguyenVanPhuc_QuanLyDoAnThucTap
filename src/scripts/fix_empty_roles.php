<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
execute("UPDATE users SET role = 'secretary' WHERE role = '' OR role IS NULL");
echo "Updated empty roles to secretary.\n";
