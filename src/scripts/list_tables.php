<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
$res = $conn->query("SHOW TABLES");
while($r = $res->fetch(PDO::FETCH_NUM)) {
    echo $r[0] . "\n";
}
