<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
$stmt = $conn->query("SHOW TABLES");
while($r = $stmt->fetch(PDO::FETCH_NUM)) {
    echo "--- Table: $r[0] ---\n";
    $res = $conn->query("DESCRIBE `$r[0]`");
    while($row = $res->fetch(PDO::FETCH_ASSOC)) {
        echo " - " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
}
