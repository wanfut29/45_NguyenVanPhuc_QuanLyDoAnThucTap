<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
$res = $conn->query("SHOW VARIABLES LIKE 'character_set%'");
while($r = $res->fetch(PDO::FETCH_ASSOC)) {
    echo "{$r['Variable_name']}: {$r['Value']}\n";
}
