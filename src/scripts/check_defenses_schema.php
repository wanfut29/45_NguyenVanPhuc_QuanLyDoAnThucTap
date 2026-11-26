<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once __DIR__ . '/../config/db.php';
$res = fetchAll("DESCRIBE defenses");
foreach ($res as $r) echo "{$r['Field']} - {$r['Type']}\n";
